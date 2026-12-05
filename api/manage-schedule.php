<?php
require_once "../config/connection.php";
require_once "../config/auth.php";
require_once "../config/apply-schedule-template.php";
$gymSplitTemplates = require "../config/schedule-templates.php";

header("Content-Type: application/json; charset=utf-8");

function respond($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function runScheduleQuery($connection, $sql, $types = "", $values = [])
{
    $statement = mysqli_prepare($connection, $sql);
    if ($types !== "") {
        mysqli_stmt_bind_param($statement, $types, ...$values);
    }
    mysqli_stmt_execute($statement);
    return $statement;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, ["error" => "Gunakan metode POST."]);
}

$input = json_decode(file_get_contents("php://input"), true);
if (!is_array($input)) {
    respond(400, ["error" => "Data permintaan tidak valid."]);
}

$scheduleId = filter_var($input["schedule_id"] ?? null, FILTER_VALIDATE_INT);
$userId = require_user_id();
$action = $input["action"] ?? "";
if ($action !== "apply_template" && ($scheduleId === false || $scheduleId < 1)) {
    respond(422, ["error" => "Jadwal tidak valid."]);
}

try {
    mysqli_begin_transaction($koneksi);

    if ($action === "apply_template") {
        $templateKey = $input["template"] ?? "";
        if (!is_string($templateKey) || !isset($gymSplitTemplates[$templateKey])) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Template gym split tidak valid."]);
        }

        $template = $gymSplitTemplates[$templateKey];
        if ($templateKey === "huey_special_personal") {
            $account = runScheduleQuery($koneksi, "SELECT username FROM users WHERE id = ?", "i", [$userId]);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($account))["username"] !== "huey") {
                mysqli_rollback($koneksi);
                respond(403, ["error" => "Template pribadi ini hanya tersedia untuk akun Huey."]);
            }
            runScheduleQuery(
                $koneksi,
                "UPDATE users SET schedule_template = ? WHERE id = ?",
                "si",
                [$templateKey, $userId]
            );
        } else {
            apply_schedule_template($koneksi, $userId, $templateKey, $template);
        }

        mysqli_commit($koneksi);
        $message = $templateKey === "huey_special_personal"
            ? "Versi pribadi Huey dipilih. Jadwal dan gerakan Anda tidak diubah."
            : $template["name"] . " diterapkan ke jadwal mingguan.";
        respond(200, ["message" => $message]);
    }

    $schedule = runScheduleQuery(
        $koneksi,
        "SELECT id, weekday FROM weekly_schedule WHERE id = ? AND user_id = ?",
        "ii",
        [$scheduleId, $userId]
    );
    $scheduleRow = mysqli_fetch_assoc(mysqli_stmt_get_result($schedule));
    if (!$scheduleRow) {
        mysqli_rollback($koneksi);
        respond(404, ["error" => "Jadwal tidak ditemukan."]);
    }

    if ($action === "rename") {
        $title = trim($input["title"] ?? "");
        if ($title === "" || mb_strlen($title) > 100) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Nama sesi wajib diisi (maksimal 100 karakter)."]);
        }
        runScheduleQuery(
            $koneksi,
            "UPDATE weekly_schedule SET title = ? WHERE id = ? AND user_id = ?",
            "sii",
            [$title, $scheduleId, $userId]
        );
        mysqli_commit($koneksi);
        respond(200, ["message" => "Nama sesi diperbarui."]);
    }

    if ($action === "category") {
        $sessionType = $input["session_type"] ?? "";
        $isAlternativeValue = $input["is_alternative"] ?? null;
        $allowedTypes = ["training", "football", "active_recovery", "rest", "full_body"];
        if (!in_array($sessionType, $allowedTypes, true) ||
            !in_array($isAlternativeValue, [true, false, 0, 1, "0", "1"], true)) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Kategori sesi tidak valid."]);
        }
        $isAlternative = filter_var($isAlternativeValue, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        $conflict = runScheduleQuery(
            $koneksi,
            "SELECT id FROM weekly_schedule
             WHERE weekday = ? AND is_alternative = ? AND id <> ? AND user_id = ?",
            "iiii",
            [(int) $scheduleRow["weekday"], $isAlternative, $scheduleId, $userId]
        );
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($conflict))) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Slot utama atau alternatif pada hari ini sudah digunakan."]);
        }
        runScheduleQuery(
            $koneksi,
            "UPDATE weekly_schedule SET session_type = ?, is_alternative = ? WHERE id = ? AND user_id = ?",
            "siii",
            [$sessionType, $isAlternative, $scheduleId, $userId]
        );
        mysqli_commit($koneksi);
        respond(200, ["message" => "Kategori sesi diperbarui."]);
    }

    if ($action === "add_exercise") {
        $name = trim($input["name"] ?? "");
        $bodyRegion = $input["body_region"] ?? "";
        $primaryArea = strtolower(trim($input["primary_area"] ?? ""));
        $primaryArea = preg_replace("/[^a-z0-9_-]+/", "_", $primaryArea);
        $primaryArea = trim($primaryArea, "_");
        $keyPoints = trim($input["key_points"] ?? "");
        $allowedRegions = ["upper", "lower", "core", "full"];
        $allowedMuscleGroups = ["delts", "triceps", "biceps", "lats", "quads", "glutes", "hamstrings", "chest", "abs"];
        $areaParts = $primaryArea === "" ? ["untracked"] : explode("_", $primaryArea);
        $validArea = $areaParts === ["untracked"] ||
            (count($areaParts) > 0 &&
                count($areaParts) === count(array_unique($areaParts)) &&
                count(array_diff($areaParts, $allowedMuscleGroups)) === 0);
        if ($name === "" || mb_strlen($name) > 100 ||
            !in_array($bodyRegion, $allowedRegions, true) || mb_strlen($primaryArea) > 50 || !$validArea) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Area gerakan harus berisi muscle group yang didukung, dengan otot utama pertama; gunakan untracked bila tidak sesuai."]);
        }
        if ($primaryArea === "") {
            $primaryArea = "untracked";
        }

        $existingExercise = runScheduleQuery(
            $koneksi,
            "SELECT id, body_region FROM exercises WHERE name = ?",
            "s",
            [$name]
        );
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($existingExercise));
        if ($existing && $existing["body_region"] !== $bodyRegion) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Gerakan dengan nama itu sudah ada dalam kategori lain."]);
        }
        if ($existing) {
            $exerciseId = (int) $existing["id"];
        } else {
            $createdExercise = runScheduleQuery(
                $koneksi,
                "INSERT INTO exercises (name, body_region, primary_area, key_points, load_type, is_active)
                 VALUES (?, ?, ?, ?, 'bodyweight', 1)",
                "ssss",
                [$name, $bodyRegion, $primaryArea, $keyPoints]
            );
            $exerciseId = (int) mysqli_stmt_insert_id($createdExercise);
        }

        $duplicate = runScheduleQuery(
            $koneksi,
            "SELECT id FROM schedule_exercises WHERE schedule_id = ? AND exercise_id = ?",
            "ii",
            [$scheduleId, $exerciseId]
        );
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($duplicate))) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Gerakan ini sudah ada di sesi tersebut."]);
        }

        $order = runScheduleQuery(
            $koneksi,
            "SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order
             FROM schedule_exercises WHERE schedule_id = ?",
            "i",
            [$scheduleId]
        );
        $sortOrder = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($order))["next_order"];
        runScheduleQuery(
            $koneksi,
            "INSERT INTO schedule_exercises (schedule_id, exercise_id, sort_order) VALUES (?, ?, ?)",
            "iii",
            [$scheduleId, $exerciseId, $sortOrder]
        );
        mysqli_commit($koneksi);
        respond(201, ["message" => "Gerakan ditambahkan tanpa baseline."]);
    }

    if ($action === "reorder_exercises") {
        $exerciseIds = $input["exercise_ids"] ?? null;
        if (!is_array($exerciseIds) || !$exerciseIds || array_values($exerciseIds) !== $exerciseIds) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Urutan gerakan tidak valid."]);
        }
        foreach ($exerciseIds as $index => $exerciseId) {
            $validatedId = filter_var($exerciseId, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                mysqli_rollback($koneksi);
                respond(422, ["error" => "Urutan gerakan tidak valid."]);
            }
            $exerciseIds[$index] = (int) $validatedId;
        }
        if (count($exerciseIds) !== count(array_unique($exerciseIds, SORT_NUMERIC))) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Urutan gerakan tidak valid."]);
        }

        $currentOrder = runScheduleQuery(
            $koneksi,
            "SELECT exercise_id FROM schedule_exercises WHERE schedule_id = ? ORDER BY sort_order, id FOR UPDATE",
            "i",
            [$scheduleId]
        );
        $currentExerciseIds = [];
        $currentOrderResult = mysqli_stmt_get_result($currentOrder);
        while ($exercise = mysqli_fetch_assoc($currentOrderResult)) {
            $currentExerciseIds[] = (int) $exercise["exercise_id"];
        }
        if (count($exerciseIds) !== count($currentExerciseIds) ||
            count(array_diff($exerciseIds, $currentExerciseIds)) > 0 ||
            count(array_diff($currentExerciseIds, $exerciseIds)) > 0) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Daftar gerakan berubah. Muat ulang jadwal sebelum mengatur urutannya."]);
        }

        foreach ($exerciseIds as $position => $exerciseId) {
            runScheduleQuery(
                $koneksi,
                "UPDATE schedule_exercises SET sort_order = ? WHERE schedule_id = ? AND exercise_id = ?",
                "iii",
                [$position + 1, $scheduleId, $exerciseId]
            );
        }
        mysqli_commit($koneksi);
        respond(200, ["message" => "Urutan gerakan diperbarui."]);
    }

    if ($action === "remove_exercise") {
        $exerciseId = filter_var($input["exercise_id"] ?? null, FILTER_VALIDATE_INT);
        if ($exerciseId === false || $exerciseId < 1) {
            mysqli_rollback($koneksi);
            respond(422, ["error" => "Gerakan tidak valid."]);
        }
        $removed = runScheduleQuery(
            $koneksi,
            "DELETE FROM schedule_exercises WHERE schedule_id = ? AND exercise_id = ?",
            "ii",
            [$scheduleId, $exerciseId]
        );
        if (mysqli_stmt_affected_rows($removed) < 1) {
            mysqli_rollback($koneksi);
            respond(404, ["error" => "Gerakan tidak ditemukan pada sesi tersebut."]);
        }
        mysqli_commit($koneksi);
        respond(200, ["message" => "Gerakan dihapus dari sesi."]);
    }

    mysqli_rollback($koneksi);
    respond(422, ["error" => "Aksi jadwal tidak valid."]);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    respond(500, ["error" => "Perubahan jadwal gagal disimpan."]);
}