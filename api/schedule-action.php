<?php
require_once "../config/connection.php";
require_once "../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

function respond($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function queryRows($connection, $sql, $types = "", $values = [])
{
    $statement = mysqli_prepare($connection, $sql);
    if ($types !== "") {
        mysqli_stmt_bind_param($statement, $types, ...$values);
    }
    mysqli_stmt_execute($statement);
    return mysqli_stmt_get_result($statement);
}

function savePlanDay($connection, $userId, $date, $scheduleId, $status, $movedFrom = null, $skipReasonType = null, $skipReason = null)
{
    $statement = mysqli_prepare(
        $connection,
        "INSERT INTO plan_days (user_id, plan_date, schedule_id, status, moved_from, skip_reason_type, skip_reason)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE schedule_id = VALUES(schedule_id),
            status = VALUES(status), moved_from = VALUES(moved_from),
            skip_reason_type = VALUES(skip_reason_type), skip_reason = VALUES(skip_reason)"
    );
    mysqli_stmt_bind_param($statement, "isissss", $userId, $date, $scheduleId, $status, $movedFrom, $skipReasonType, $skipReason);
    mysqli_stmt_execute($statement);
}

function applyFridayAlternative($connection, $userId, $date)
{
    $selectedDate = new DateTimeImmutable($date);
    $daysSinceSunday = (int) $selectedDate->format("N") % 7;
    $friday = $selectedDate->modify("-$daysSinceSunday days")->modify("+5 days");
    $alternative = queryRows(
        $connection,
        "SELECT id FROM weekly_schedule WHERE weekday = 5 AND is_alternative = 1 AND user_id = ? LIMIT 1",
        "i",
        [$userId]
    )->fetch_assoc();

    if (!$alternative) {
        return false;
    }

    savePlanDay($connection, $userId, $friday->format("Y-m-d"), (int) $alternative["id"], "planned");
    return true;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, ["error" => "Gunakan metode POST."]);
}

$userId = require_user_id();
$input = json_decode(file_get_contents("php://input"), true);
$action = $input["action"] ?? "";
$date = $input["date"] ?? date("Y-m-d");
$footballAvailable = filter_var($input["football_available"] ?? true, FILTER_VALIDATE_BOOLEAN);

if (!is_string($action) || !is_string($date) ||
    !in_array($action, ["skip", "rest", "shift", "complete", "toggle_friday_alternative", "reorder_upcoming_sessions"], true) ||
    !preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
    respond(422, ["error" => "Aksi atau tanggal tidak valid."]);
}

$skipReasonType = null;
$skipReason = null;
if ($action === "skip") {
    $skipReasonType = $input["skip_reason_type"] ?? "";
    $skipReasonInput = $input["skip_reason"] ?? "";
    if (!is_string($skipReasonType) || !is_string($skipReasonInput)) {
        respond(422, ["error" => "Pilih alasan skip yang valid."]);
    }
    $skipReason = trim($skipReasonInput);
    if (!in_array($skipReasonType, ["illness", "other"], true) ||
        ($skipReasonType === "other" && $skipReason === "") ||
        mb_strlen($skipReason) > 500 ||
        ($skipReasonType === "illness" && $skipReason !== "")) {
        respond(422, ["error" => "Pilih alasan skip yang valid. Alasan Lainnya wajib diisi (maksimal 500 karakter)."]);
    }
    if ($skipReasonType === "illness") {
        $skipReason = "Sakit";
    }
}

try {
    $selectedDate = new DateTimeImmutable($date);
    $today = new DateTimeImmutable("today");
    if ($action !== "toggle_friday_alternative" && $selectedDate->format("Y-m-d") !== $today->format("Y-m-d")) {
        respond(422, ["error" => "Aksi workout hanya dapat dilakukan untuk hari ini."]);
    }

    mysqli_begin_transaction($koneksi);

    if ($action === "reorder_upcoming_sessions") {
        $scheduleIds = $input["schedule_ids"] ?? null;
        if (!is_array($scheduleIds) || array_values($scheduleIds) !== $scheduleIds || count($scheduleIds) !== 7) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Jadwal harus berisi sesi Minggu sampai Sabtu."]);
        }
        foreach ($scheduleIds as $index => $scheduleId) {
            if ($scheduleId === null) {
                continue;
            }
            $validatedId = filter_var($scheduleId, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                mysqli_rollback($koneksi);
                respond(422, ["error" => "Urutan sesi tidak valid."]);
            }
            $scheduleIds[$index] = (int) $validatedId;
        }

        $daysSinceSunday = (int) $today->format("N") % 7;
        $weekStart = $today->modify("-$daysSinceSunday days");
        $slots = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $cursor = $weekStart->modify("+$offset days");
            $slotDate = $cursor->format("Y-m-d");
            $isoWeekday = (int) $cursor->format("N");
            queryRows(
                $koneksi,
                "SELECT id FROM plan_days WHERE user_id = ? AND plan_date = ? FOR UPDATE",
                "is",
                [$userId, $slotDate]
            )->fetch_assoc();
            $day = queryRows(
                $koneksi,
                "SELECT pd.plan_date, pd.schedule_id, pd.status,
                        template.id AS template_id,
                        override_schedule.id AS owned_override_id,
                        COALESCE(override_schedule.session_type, template.session_type) AS session_type
                 FROM (SELECT ? AS plan_date, ? AS plan_weekday) AS requested
                 LEFT JOIN plan_days AS pd ON pd.plan_date = requested.plan_date AND pd.user_id = ?
                 LEFT JOIN weekly_schedule AS template
                    ON template.weekday = requested.plan_weekday AND template.is_alternative = 0 AND template.user_id = ?
                 LEFT JOIN weekly_schedule AS override_schedule
                    ON override_schedule.id = pd.schedule_id AND override_schedule.user_id = ?
                 LIMIT 1",
                "siiii",
                [$slotDate, $isoWeekday, $userId, $userId, $userId]
            )->fetch_assoc();

            if ($day["plan_date"] !== null && $day["schedule_id"] !== null &&
                $day["owned_override_id"] === null) {
                mysqli_rollback($koneksi);
                respond(409, ["error" => "Salah satu sesi tidak lagi tersedia pada jadwal Anda."]);
            }

            $workoutRecord = queryRows(
                $koneksi,
                "SELECT id FROM workout_logs WHERE user_id = ? AND workout_date = ?
                 UNION ALL
                 SELECT id FROM exercise_audits WHERE user_id = ? AND audited_on = ? LIMIT 1",
                "isis",
                [$userId, $slotDate, $userId, $slotDate]
            )->fetch_assoc();
            $scheduleId = $day["plan_date"] !== null
                ? ($day["schedule_id"] === null ? null : (int) $day["schedule_id"])
                : ($day["template_id"] === null ? null : (int) $day["template_id"]);
            $status = $day["plan_date"] !== null ? $day["status"] : "planned";
            $slots[] = [
                "date" => $slotDate,
                "schedule_id" => $scheduleId,
                "status" => $status,
                "session_type" => $day["session_type"] ?? "rest",
                "editable" => $slotDate >= $today->format("Y-m-d") &&
                    !in_array($status, ["completed", "skipped"], true) &&
                    !$workoutRecord
            ];
        }

        $currentEditableIds = [];
        $submittedEditableIds = [];
        foreach ($slots as $index => $slot) {
            if (!$slot["editable"]) {
                if ($scheduleIds[$index] !== $slot["schedule_id"]) {
                    mysqli_rollback($koneksi);
                    respond(409, ["error" => "Sesi yang sudah berlalu atau tercatat tidak dapat dipindahkan."]);
                }
                continue;
            }
            $currentEditableIds[] = $slot["schedule_id"];
            $submittedEditableIds[] = $scheduleIds[$index];
        }

        $sortIds = static function (&$ids) {
            usort($ids, static function ($left, $right) {
                return ($left ?? 0) <=> ($right ?? 0);
            });
        };
        $sortIds($currentEditableIds);
        $sortIds($submittedEditableIds);
        if ($currentEditableIds !== $submittedEditableIds) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Daftar sesi berubah. Muat ulang jadwal sebelum mengatur ulang sesi."]);
        }

        $ownedSchedules = queryRows(
            $koneksi,
            "SELECT id, session_type FROM weekly_schedule WHERE user_id = ?",
            "i",
            [$userId]
        );
        $sessionTypes = [];
        while ($schedule = mysqli_fetch_assoc($ownedSchedules)) {
            $sessionTypes[(int) $schedule["id"]] = $schedule["session_type"];
        }
        foreach ($submittedEditableIds as $scheduleId) {
            if ($scheduleId !== null && !isset($sessionTypes[$scheduleId])) {
                mysqli_rollback($koneksi);
                respond(422, ["error" => "Sesi tidak valid untuk jadwal Anda."]);
            }
        }

        foreach ($slots as $index => $slot) {
            if (!$slot["editable"] || $slot["schedule_id"] === $scheduleIds[$index]) {
                continue;
            }
            $sessionType = $scheduleIds[$index] === null ? "rest" : $sessionTypes[$scheduleIds[$index]];
            $planStatus = in_array($sessionType, ["rest", "active_recovery"], true) ? "rest" : "planned";
            savePlanDay($koneksi, $userId, $slot["date"], $scheduleIds[$index], $planStatus);
        }
        mysqli_commit($koneksi);
        respond(200, ["message" => "Jadwal pekan ini diperbarui dan habit tracker disinkronkan."]);
    }

    if ($action === "toggle_friday_alternative") {
        $account = queryRows(
            $koneksi,
            "SELECT username FROM users WHERE id = ?",
            "i",
            [$userId]
        )->fetch_assoc();
        if (!$account || $account["username"] !== "huey") {
            mysqli_rollback($koneksi);
            respond(403, ["error" => "Pergantian sesi ini hanya tersedia untuk versi pribadi Huey."]);
        }

        $daysSinceSunday = (int) $today->format("N") % 7;
        $currentWeekFriday = $today->modify("-$daysSinceSunday days")->modify("+5 days");
        if ((int) $selectedDate->format("N") !== 5 ||
            $selectedDate->format("Y-m-d") !== $currentWeekFriday->format("Y-m-d") ||
            $selectedDate < $today) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Pergantian hanya tersedia untuk sesi Jumat pekan ini."]);
        }

        $sessions = queryRows(
            $koneksi,
            "SELECT id, session_type FROM weekly_schedule
             WHERE user_id = ? AND weekday = 5 AND
                ((is_alternative = 0 AND session_type = 'football') OR
                 (is_alternative = 1 AND session_type = 'full_body'))",
            "i",
            [$userId]
        );
        $footballScheduleId = null;
        $alternativeScheduleId = null;
        while ($session = mysqli_fetch_assoc($sessions)) {
            if ($session["session_type"] === "football") {
                $footballScheduleId = (int) $session["id"];
            } else {
                $alternativeScheduleId = (int) $session["id"];
            }
        }
        if ($footballScheduleId === null || $alternativeScheduleId === null) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Jadwal Football Priority atau Full-Body alternatif tidak tersedia."]);
        }

        $plan = queryRows(
            $koneksi,
            "SELECT schedule_id, status FROM plan_days WHERE user_id = ? AND plan_date = ? FOR UPDATE",
            "is",
            [$userId, $date]
        )->fetch_assoc();
        if ($plan && ($plan["status"] !== "planned" ||
            !in_array((int) $plan["schedule_id"], [$footballScheduleId, $alternativeScheduleId], true))) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Sesi ini sudah memiliki catatan dan tidak dapat ditukar."]);
        }
        $loggedWorkout = queryRows(
            $koneksi,
            "SELECT id FROM workout_logs WHERE user_id = ? AND workout_date = ? LIMIT 1",
            "is",
            [$userId, $date]
        )->fetch_assoc();
        $loggedAudit = queryRows(
            $koneksi,
            "SELECT id FROM exercise_audits WHERE user_id = ? AND audited_on = ? LIMIT 1",
            "is",
            [$userId, $date]
        )->fetch_assoc();
        if ($loggedWorkout || $loggedAudit) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Sesi dengan audit latihan tidak dapat ditukar."]);
        }

        $currentScheduleId = $plan ? (int) $plan["schedule_id"] : $footballScheduleId;
        $targetScheduleId = $currentScheduleId === $footballScheduleId
            ? $alternativeScheduleId
            : $footballScheduleId;
        savePlanDay($koneksi, $userId, $date, $targetScheduleId, "planned");
        mysqli_commit($koneksi);
        respond(200, [
            "message" => $targetScheduleId === $alternativeScheduleId
                ? "Sesi Jumat diganti dengan Day 4 - Full Body."
                : "Sesi Jumat dikembalikan ke Football Priority."
        ]);
    }

    if ($action === "rest") {
        savePlanDay($koneksi, $userId, $date, null, "rest");
        mysqli_commit($koneksi);
        respond(200, ["message" => "Hari ditandai sebagai recovery."]);
    }

    if ($action === "complete") {
        $scheduleId = filter_var($input["schedule_id"] ?? null, FILTER_VALIDATE_INT);
        if ($scheduleId === false || $scheduleId < 1) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "ID sesi tidak valid."]);
        }
        if (!queryRows(
            $koneksi,
            "SELECT id FROM weekly_schedule WHERE id = ? AND user_id = ?",
            "ii",
            [$scheduleId, $userId]
        )->fetch_assoc()) {
            mysqli_rollback($koneksi);
            respond(404, ["error" => "Jadwal tidak ditemukan."]);
        }
        $notes = trim($input["notes"] ?? "");
        $log = mysqli_prepare(
            $koneksi,
            "INSERT INTO workout_logs (user_id, schedule_id, workout_date, notes) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($log, "iiss", $userId, $scheduleId, $date, $notes);
        mysqli_stmt_execute($log);
        savePlanDay($koneksi, $userId, $date, $scheduleId, "completed");
        mysqli_commit($koneksi);
        respond(201, ["message" => "Sesi ditandai selesai."]);
    }

    if ($action === "skip") {
        $plan = queryRows(
            $koneksi,
            "SELECT pd.plan_date, pd.schedule_id, pd.status,
                    COALESCE(ws.title, template.title) AS title,
                    COALESCE(ws.session_type, template.session_type) AS session_type
             FROM (SELECT ? AS plan_date, DAYOFWEEK(?) AS day_number) AS requested
                LEFT JOIN plan_days AS pd ON pd.plan_date = requested.plan_date AND pd.user_id = ?
                LEFT JOIN weekly_schedule AS ws ON ws.id = pd.schedule_id AND ws.user_id = ?
             LEFT JOIN weekly_schedule AS template
                ON template.weekday = IF(requested.day_number = 1, 7, requested.day_number - 1)
                   AND template.is_alternative = 0 AND template.user_id = ?",
            "ssiii",
            [$date, $date, $userId, $userId, $userId]
        )->fetch_assoc();

        $scheduleId = $plan["schedule_id"] ?? null;
        if ($scheduleId === null && !$plan["plan_date"]) {
            $isoWeekday = (int) $selectedDate->format("N");
            $defaultPlan = queryRows(
                $koneksi,
                "SELECT id FROM weekly_schedule WHERE weekday = ? AND is_alternative = 0 AND user_id = ? LIMIT 1",
                "ii",
                [$isoWeekday, $userId]
            )->fetch_assoc();
            $scheduleId = $defaultPlan["id"] ?? null;
        }

        savePlanDay($koneksi, $userId, $date, null, "skipped", null, $skipReasonType, $skipReason);
        $shouldMove = !empty($input["move"]);
        if (!$shouldMove || !$scheduleId) {
            mysqli_commit($koneksi);
            respond(200, ["message" => "Sesi ditandai skip."]);
        }

        $queue = [["source" => $date, "schedule_id" => (int) $scheduleId]];
        if (!$footballAvailable && (int) $selectedDate->format("N") !== 5) {
            if (!applyFridayAlternative($koneksi, $userId, $date)) {
                mysqli_rollback($koneksi);
                respond(422, ["error" => "Tambahkan jadwal Full-Body alternatif untuk Jumat terlebih dahulu."]);
            }
        }
        $weekEnd = $selectedDate->modify("saturday this week");
        for ($cursor = $selectedDate->modify("+1 day"); $cursor <= $weekEnd; $cursor = $cursor->modify("+1 day")) {
            $cursorDate = $cursor->format("Y-m-d");
            $cursorIso = (int) $cursor->format("N");
            $override = queryRows(
                $koneksi,
                "SELECT pd.schedule_id, pd.status, ws.session_type
                 FROM plan_days AS pd LEFT JOIN weekly_schedule AS ws ON ws.id = pd.schedule_id AND ws.user_id = ?
                 WHERE pd.plan_date = ? AND pd.user_id = ?",
                "isi",
                [$userId, $cursorDate, $userId]
            )->fetch_assoc();

            if ($override) {
                if ($override["status"] === "planned" && $override["schedule_id"] !== null &&
                    !($cursorIso === 5 && in_array($override["session_type"], ["football", "full_body"], true))) {
                    $queue[] = ["source" => $cursorDate, "schedule_id" => (int) $override["schedule_id"]];
                }
                continue;
            }

            $default = queryRows(
                $koneksi,
                "SELECT id, session_type FROM weekly_schedule WHERE weekday = ? AND is_alternative = 0 AND user_id = ? LIMIT 1",
                "ii",
                [$cursorIso, $userId]
            )->fetch_assoc();
            if ($default && !in_array($default["session_type"], ["rest", "active_recovery"], true)) {
                if ($cursorIso === 5 && in_array($default["session_type"], ["football", "full_body"], true)) {
                    continue;
                }
                $queue[] = ["source" => $cursorDate, "schedule_id" => (int) $default["id"]];
            }
        }

        foreach ($queue as $item) {
            if ($item["source"] !== $date) {
                savePlanDay($koneksi, $userId, $item["source"], null, "rest");
            }
        }

        foreach ($queue as $item) {
            $target = new DateTimeImmutable($item["source"]);
            do {
                $target = $target->modify("+1 day");
                $targetIso = (int) $target->format("N");
                $isFootballDate = false;

                if ($targetIso === 5) {
                    $football = queryRows(
                        $koneksi,
                        "SELECT session_type FROM weekly_schedule
                         WHERE weekday = 5 AND is_alternative = 0 AND user_id = ? LIMIT 1",
                        "i",
                        [$userId]
                    )->fetch_assoc();
                    $isFootballDate = ($football["session_type"] ?? "") === "football";
                }
            } while ($isFootballDate);

            savePlanDay(
                $koneksi,
                $userId,
                $target->format("Y-m-d"),
                $item["schedule_id"],
                "planned",
                $item["source"]
            );
        }

        mysqli_commit($koneksi);
        respond(200, ["message" => "Sesi dilewati dan sesi tersisa digeser."]);
    }

    $weekEnd = $selectedDate->modify("saturday this week");
    $pending = [];
    for ($cursor = $selectedDate; $cursor <= $weekEnd; $cursor = $cursor->modify("+1 day")) {
        $cursorDate = $cursor->format("Y-m-d");
        $isoWeekday = (int) $cursor->format("N");
        $row = queryRows(
            $koneksi,
            "SELECT pd.plan_date, pd.schedule_id, pd.status, ws.session_type
             FROM (SELECT ? AS plan_date) AS requested
             LEFT JOIN plan_days AS pd ON pd.plan_date = requested.plan_date AND pd.user_id = ?
             LEFT JOIN weekly_schedule AS ws ON ws.id = pd.schedule_id AND ws.user_id = ?",
            "sii",
            [$cursorDate, $userId, $userId]
        )->fetch_assoc();

        if ($row && $row["plan_date"] !== null) {
            if ($row["status"] !== "planned" || $row["schedule_id"] === null) {
                continue;
            }
            $scheduleId = (int) $row["schedule_id"];
            $sessionType = $row["session_type"];
        } else {
            $template = queryRows(
                $koneksi,
                "SELECT id, session_type FROM weekly_schedule WHERE weekday = ? AND is_alternative = 0 AND user_id = ? LIMIT 1",
                "ii",
                [$isoWeekday, $userId]
            )->fetch_assoc();
            $scheduleId = isset($template["id"]) ? (int) $template["id"] : null;
            $sessionType = $template["session_type"] ?? "rest";
        }

        if (!$scheduleId || in_array($sessionType, ["rest", "active_recovery"], true)) {
            continue;
        }

        if ($isoWeekday === 5 && in_array($sessionType, ["football", "full_body"], true)) {
            continue;
        }

        $pending[] = ["source" => $cursorDate, "schedule_id" => $scheduleId];
    }

    if (!$footballAvailable && (int) $selectedDate->format("N") !== 5) {
        if (!applyFridayAlternative($koneksi, $userId, $date)) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Tambahkan jadwal Full-Body alternatif untuk Jumat terlebih dahulu."]);
        }
    }

    foreach ($pending as $item) {
        savePlanDay($koneksi, $userId, $item["source"], null, "rest");
    }

    foreach ($pending as $item) {
        $target = new DateTimeImmutable($item["source"]);
        do {
            $target = $target->modify("+1 day");
            $targetIso = (int) $target->format("N");
            $isFootballDate = false;
            if ($targetIso === 5) {
                $football = queryRows(
                    $koneksi,
                    "SELECT session_type FROM weekly_schedule
                     WHERE weekday = 5 AND is_alternative = 0 AND user_id = ? LIMIT 1",
                    "i",
                    [$userId]
                )->fetch_assoc();
                $isFootballDate = ($football["session_type"] ?? "") === "football";
            }
        } while ($isFootballDate);

        savePlanDay(
            $koneksi,
            $userId,
            $target->format("Y-m-d"),
            $item["schedule_id"],
            "planned",
            $item["source"]
        );
    }

    mysqli_commit($koneksi);
    respond(200, ["message" => "Sesi yang belum dilakukan digeser ke hari berikutnya."]);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    respond(500, ["error" => "Jadwal gagal diperbarui."]);
}