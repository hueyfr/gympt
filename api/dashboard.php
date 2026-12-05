<?php
require_once "../config/connection.php";
require_once "../config/auth.php";
$gymSplitTemplates = require "../config/schedule-templates.php";

header("Content-Type: application/json; charset=utf-8");

function respond($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function runQuery($connection, $sql, $types = "", $values = [])
{
    $statement = mysqli_prepare($connection, $sql);

    if ($types !== "") {
        mysqli_stmt_bind_param($statement, $types, ...$values);
    }

    mysqli_stmt_execute($statement);
    return mysqli_stmt_get_result($statement);
}

try {
    $userId = require_user_id();
    $today = new DateTimeImmutable("today");
    $daysSinceSunday = (int) $today->format("N") % 7;
    $weekStart = $today->modify("-$daysSinceSunday days");
    $week = [];
    $weekdayNames = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];

    $month = $_GET["month"] ?? $today->format("Y-m");
    if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])$/", $month)) {
        respond(400, ["error" => "Format bulan harus YYYY-MM."]);
    }

    $templatesResult = runQuery(
        $koneksi,
        "SELECT id, weekday, title, session_type, is_alternative
         FROM weekly_schedule WHERE user_id = ? ORDER BY weekday, is_alternative",
        "i",
        [$userId]
    );
    $templates = [];
    while ($template = mysqli_fetch_assoc($templatesResult)) {
        $templates[] = $template;
    }

    $scheduledExercisesResult = runQuery(
        $koneksi,
        "SELECT se.schedule_id, e.id AS exercise_id, e.name, e.body_region,
                e.primary_area, e.key_points, se.target_sets, se.target_reps,
                se.load_description, se.rest_seconds
         FROM schedule_exercises AS se
         JOIN weekly_schedule AS owner_schedule ON owner_schedule.id = se.schedule_id
         JOIN exercises AS e ON e.id = se.exercise_id
         WHERE owner_schedule.user_id = ?
         ORDER BY se.schedule_id, se.sort_order, se.id",
        "i",
        [$userId]
    );
    $scheduledExercises = [];
    while ($exercise = mysqli_fetch_assoc($scheduledExercisesResult)) {
        $scheduledExercises[(int) $exercise["schedule_id"]][] = [
            "id" => (int) $exercise["exercise_id"],
            "name" => $exercise["name"],
            "bodyRegion" => $exercise["body_region"],
            "primaryArea" => $exercise["primary_area"],
            "keyPoints" => $exercise["key_points"],
            "targetSets" => $exercise["target_sets"] === null ? null : (int) $exercise["target_sets"],
            "targetReps" => $exercise["target_reps"],
            "loadDescription" => $exercise["load_description"],
            "restSeconds" => $exercise["rest_seconds"]
        ];
    }
    foreach ($templates as &$template) {
        $template["exercises"] = $scheduledExercises[(int) $template["id"]] ?? [];
    }
    unset($template);

    $program = runQuery(
        $koneksi,
        "SELECT name, start_date, tracking_end_date, goal FROM workout_programs WHERE id = 1"
    )->fetch_assoc();
    $scheduleTemplate = "custom";
    $username = "";
    if ($program) {
        $userStatement = mysqli_prepare($koneksi, "SELECT username, goal, schedule_template FROM users WHERE id = ?");
        mysqli_stmt_bind_param($userStatement, "i", $userId);
        mysqli_stmt_execute($userStatement);
        $user = mysqli_stmt_get_result($userStatement)->fetch_assoc();
        $program["goal"] = $user["goal"];
        $scheduleTemplate = $user["schedule_template"];
        $username = $user["username"];
    }
    if ($username === "huey") {
        $gymSplitTemplates["huey_special_personal"]["days"] = [];
        foreach ($templates as $template) {
            $gymSplitTemplates["huey_special_personal"]["days"][] = [
                "weekday" => (int) $template["weekday"],
                "title" => $template["title"],
                "type" => $template["session_type"]
            ];
        }
    } else {
        unset($gymSplitTemplates["huey_special_personal"]);
    }
    $fridayAlternativeId = null;
    $canSwapFridaySession = $username === "huey";
    if ($canSwapFridaySession) {
        $fridayAlternative = runQuery(
            $koneksi,
            "SELECT id FROM weekly_schedule
             WHERE weekday = 5 AND is_alternative = 1 AND session_type = 'full_body' AND user_id = ?
             LIMIT 1",
            "i",
            [$userId]
        )->fetch_assoc();
        $fridayAlternativeId = $fridayAlternative ? (int) $fridayAlternative["id"] : null;
        $canSwapFridaySession = $fridayAlternativeId !== null;
    }
    $equipmentResult = runQuery($koneksi, "SELECT equipment_name FROM program_equipment WHERE program_id = 1 ORDER BY id");
    $equipment = [];
    while ($item = mysqli_fetch_assoc($equipmentResult)) {
        $equipment[] = $item["equipment_name"];
    }
    $rulesResult = runQuery($koneksi, "SELECT rule_key, rule_text FROM progression_rules WHERE program_id = 1 ORDER BY id");
    $rules = [];
    while ($item = mysqli_fetch_assoc($rulesResult)) {
        $rules[] = ["key" => $item["rule_key"], "text" => $item["rule_text"]];
    }

    for ($offset = 0; $offset < 7; $offset++) {
        $date = $weekStart->modify("+$offset days");
        $dateString = $date->format("Y-m-d");
        $isoWeekday = (int) $date->format("N");

        $dayResult = runQuery(
            $koneksi,
                "SELECT pd.plan_date, pd.schedule_id AS override_schedule_id, pd.status,
                        pd.moved_from, pd.skip_reason_type, pd.skip_reason, template.id AS template_id,
                    COALESCE(override_schedule.title, template.title) AS title,
                    COALESCE(override_schedule.session_type, template.session_type) AS session_type
                 FROM (SELECT ? AS slot_date, ? AS slot_weekday) AS requested_day
                 LEFT JOIN plan_days AS pd ON pd.plan_date = requested_day.slot_date AND pd.user_id = ?
                 LEFT JOIN weekly_schedule AS template
                ON template.weekday = requested_day.slot_weekday AND template.is_alternative = 0 AND template.user_id = ?
                 LEFT JOIN weekly_schedule AS override_schedule ON override_schedule.id = pd.schedule_id AND override_schedule.user_id = ?
                 LIMIT 1",
            "siiii",
            [$dateString, $isoWeekday, $userId, $userId, $userId]
        );
        $day = mysqli_fetch_assoc($dayResult);

        if ($day && $day["plan_date"] !== null) {
            $scheduleId = $day["override_schedule_id"];
            $status = $day["status"];
            $movedFrom = $day["moved_from"];
        } else {
            $scheduleId = $day["template_id"] ?? null;
            $sessionType = $day["session_type"] ?? "rest";
            if (in_array($sessionType, ["rest", "active_recovery"], true)) {
                $status = "rest";
            } else {
                $status = $dateString < $today->format("Y-m-d") ? "unrecorded" : "planned";
            }
            $movedFrom = null;
        }

        if ($status === "planned" || $status === "rest" || $status === "unrecorded") {
            $logged = runQuery(
                $koneksi,
                "SELECT id FROM workout_logs WHERE workout_date = ? AND user_id = ? LIMIT 1",
                "si",
                [$dateString, $userId]
            )->fetch_assoc();
            if ($logged) {
                if (!$scheduleId) {
                    $status = "completed";
                } else {
                    $remainingExercises = runQuery(
                        $koneksi,
                        "SELECT COUNT(*) AS remaining
                         FROM schedule_exercises AS se
                         WHERE se.schedule_id = ? AND NOT EXISTS (
                            SELECT 1 FROM workout_logs AS wl
                            JOIN workout_sets AS ws ON ws.log_id = wl.id
                            WHERE wl.schedule_id = ? AND wl.workout_date = ? AND wl.user_id = ?
                                AND ws.exercise_id = se.exercise_id
                         )",
                        "iisi",
                        [(int) $scheduleId, (int) $scheduleId, $dateString, $userId]
                    )->fetch_assoc();
                    $status = (int) $remainingExercises["remaining"] === 0
                        ? "completed"
                        : "planned";
                }
            }
        }

        $slot = [
            "date" => $dateString,
            "weekday" => $weekdayNames[$offset],
            "isToday" => $dateString === $today->format("Y-m-d"),
            "accessible" => $dateString <= $today->format("Y-m-d"),
            "scheduleId" => $scheduleId ? (int) $scheduleId : null,
            "canToggleFridaySession" => $canSwapFridaySession && $isoWeekday === 5 &&
                $dateString >= $today->format("Y-m-d") && $status === "planned" &&
                in_array($day["session_type"] ?? "", ["football", "full_body"], true),
            "alternativeScheduleId" => $canSwapFridaySession && $isoWeekday === 5
                ? $fridayAlternativeId
                : null,
            "title" => $day["title"] ?? "Hari pemulihan",
            "sessionType" => $day["session_type"] ?? "rest",
            "status" => $status,
            "movedFrom" => $movedFrom,
            "skipReasonType" => $day["skip_reason_type"] ?? null,
            "skipReason" => $day["skip_reason"] ?? null,
            "exercises" => []
        ];

        if ($scheduleId && $status !== "rest") {
            $exerciseResult = runQuery(
                $koneksi,
                "SELECT e.id, e.name, e.body_region, e.primary_area, e.key_points, e.load_type,
                    se.target_sets, se.target_reps, se.load_description,
                    se.rest_seconds, se.sort_order,
                    (EXISTS (
                        SELECT 1 FROM workout_logs AS logged_workout
                        JOIN workout_sets AS logged_set ON logged_set.log_id = logged_workout.id
                        WHERE logged_workout.workout_date = ? AND logged_workout.user_id = ? AND logged_set.exercise_id = e.id
                    ) OR EXISTS (
                        SELECT 1 FROM exercise_audits AS logged_audit
                        WHERE logged_audit.audited_on = ? AND logged_audit.user_id = ? AND logged_audit.exercise_id = e.id
                    )) AS is_logged,
                    COALESCE((SELECT CONCAT(
                        GROUP_CONCAT(IF(ws2.reps_left IS NULL, ws2.reps,
                            CONCAT(ws2.reps_left, '/', ws2.reps_right))
                            ORDER BY ws2.set_number SEPARATOR '-'),
                        ' reps; ', MAX(ws2.weight_kg), ' kg beban',
                        IF(MAX(ws2.additional_weight_kg) > 0,
                            CONCAT(' + ', MAX(ws2.additional_weight_kg), ' kg tambahan'), ''),
                        IF(MAX(NULLIF(ws2.additional_load_label, '')) IS NOT NULL,
                            CONCAT(' + ', MAX(NULLIF(ws2.additional_load_label, ''))), '')
                    )
                         FROM workout_sets AS ws2
                         JOIN workout_logs AS wl2 ON wl2.id = ws2.log_id
                         WHERE ws2.exercise_id = e.id AND wl2.user_id = ?
                         GROUP BY wl2.id
                         ORDER BY MAX(wl2.workout_date) DESC, MAX(ws2.id) DESC LIMIT 1),
                                                COALESCE((SELECT CONCAT(ea.result_text, ' reps; ', ea.load_description)
                                                 FROM exercise_audits AS ea
                                                 WHERE ea.exercise_id = e.id AND ea.user_id = ?
                                                 ORDER BY ea.audited_on DESC, ea.id DESC LIMIT 1),
                                                (SELECT CONCAT('Baseline ', eb.reps_by_set, ' reps per set',
                            IF(eb.additional_weight_kg IS NULL, '', CONCAT('; tambahan ', eb.additional_weight_kg, ' kg')))
                         FROM exercise_baselines AS eb
                         WHERE eb.exercise_id = e.id AND eb.user_id = ?
                                                 ORDER BY eb.recorded_on DESC, eb.id DESC LIMIT 1))) AS last_audit,
                                                COALESCE((SELECT wl2.workout_date
                         FROM workout_sets AS ws2
                         JOIN workout_logs AS wl2 ON wl2.id = ws2.log_id
                         WHERE ws2.exercise_id = e.id AND wl2.user_id = ?
                         ORDER BY wl2.workout_date DESC, ws2.id DESC LIMIT 1),
                                                 (SELECT ea.audited_on FROM exercise_audits AS ea
                                                    WHERE ea.exercise_id = e.id AND ea.user_id = ?
                                                    ORDER BY ea.audited_on DESC, ea.id DESC LIMIT 1),
                                                 (SELECT eb.recorded_on FROM exercise_baselines AS eb
                                                    WHERE eb.exercise_id = e.id AND eb.user_id = ?
                                                    ORDER BY eb.recorded_on DESC, eb.id DESC LIMIT 1)) AS audit_date,
                                                (SELECT ev.note
                                                 FROM exercise_variations AS ev
                                                 WHERE ev.replacement_exercise_id = e.id
                                                     AND ev.effective_from <= ?
                                                 ORDER BY ev.effective_from DESC LIMIT 1) AS variation_note
                 FROM schedule_exercises AS se
                 JOIN exercises AS e ON e.id = se.exercise_id
                 WHERE se.schedule_id = ? ORDER BY se.sort_order, se.id",
                "sisi" . "iiiiii" . "si",
                [$dateString, $userId, $dateString, $userId, $userId, $userId, $userId,
                    $userId, $userId, $userId, $dateString, (int) $scheduleId]
            );

            while ($exercise = mysqli_fetch_assoc($exerciseResult)) {
                $slot["exercises"][] = [
                    "id" => (int) $exercise["id"],
                    "name" => $exercise["name"],
                    "bodyRegion" => $exercise["body_region"],
                    "primaryArea" => $exercise["primary_area"],
                    "isLogged" => (bool) $exercise["is_logged"],
                    "keyPoints" => $exercise["key_points"],
                    "loadType" => $exercise["load_type"],
                    "targetSets" => $exercise["target_sets"] === null ? null : (int) $exercise["target_sets"],
                    "targetReps" => $exercise["target_reps"],
                    "loadDescription" => $exercise["load_description"],
                    "restSeconds" => $exercise["rest_seconds"],
                    "lastAudit" => $exercise["last_audit"],
                    "auditDate" => $exercise["audit_date"],
                    "variationNote" => $exercise["variation_note"]
                ];
            }
        }

        $week[] = $slot;
    }

    $monthStart = new DateTimeImmutable($month . "-01");
    $monthEnd = $monthStart->modify("first day of next month");
    $habitResult = runQuery(
        $koneksi,
        "SELECT dates.workout_date AS habit_date,
                CASE
                    WHEN dates.workout_date < '2026-09-06' THEN 'unrecorded'
                    WHEN pd.status IS NOT NULL THEN pd.status
                    WHEN wl.id IS NOT NULL THEN 'completed'
                    WHEN dates.workout_date <= '2026-10-03' THEN 'unrecorded'
                    WHEN ws.session_type IN ('rest', 'active_recovery') THEN 'rest'
                    WHEN dates.workout_date < CURDATE() THEN 'unrecorded'
                    ELSE 'planned'
                END AS status,
                pd.skip_reason_type,
                pd.skip_reason
         FROM (
             SELECT DATE(?) + INTERVAL seq DAY AS workout_date
             FROM (
                 SELECT 0 AS seq UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7
                 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11
                 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
                 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19
                 UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23
                 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27
                 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
             ) AS numbers
         ) AS dates
         LEFT JOIN weekly_schedule AS ws ON ws.weekday = DAYOFWEEK(dates.workout_date) - 1
             AND ws.is_alternative = 0 AND ws.user_id = ?
         LEFT JOIN plan_days AS pd ON pd.plan_date = dates.workout_date AND pd.user_id = ?
         LEFT JOIN workout_logs AS wl ON wl.workout_date = dates.workout_date AND wl.user_id = ?
         WHERE dates.workout_date >= ? AND dates.workout_date < ?",
        "siiiss",
        [$monthStart->format("Y-m-d"), $userId, $userId, $userId,
            $monthStart->format("Y-m-d"), $monthEnd->format("Y-m-d")]
    );

    $habit = [];
    $skipReasons = [];
    while ($entry = mysqli_fetch_assoc($habitResult)) {
        $habit[$entry["habit_date"]] = $entry["status"];
        if ($entry["skip_reason_type"] !== null) {
            $skipReasons[$entry["habit_date"]] = [
                "type" => $entry["skip_reason_type"],
                "reason" => $entry["skip_reason"]
            ];
        }
    }

    $volumeResult = runQuery(
        $koneksi,
        "SELECT COALESCE(SUM(activity.total_reps), 0) AS volume FROM (
            SELECT SUM(ws.reps) AS total_reps
            FROM workout_logs AS wl JOIN workout_sets AS ws ON ws.log_id = wl.id
            WHERE wl.workout_date >= ? AND wl.workout_date < ? AND wl.user_id = ?
            UNION ALL
            SELECT SUM(ea.total_reps) AS total_reps
            FROM exercise_audits AS ea
            WHERE ea.audited_on >= ? AND ea.audited_on < ? AND ea.user_id = ? AND ea.total_reps IS NOT NULL
         ) AS activity",
        "ssissi",
        [$weekStart->format("Y-m-d"), $weekStart->modify("+7 days")->format("Y-m-d"),
            $userId, $weekStart->format("Y-m-d"), $weekStart->modify("+7 days")->format("Y-m-d"), $userId]
    )->fetch_assoc();

    respond(200, [
        "today" => $today->format("Y-m-d"),
        "weekStart" => $weekStart->format("Y-m-d"),
        "weekEnd" => $weekStart->modify("+6 days")->format("Y-m-d"),
        "weeklyVolume" => (float) $volumeResult["volume"],
        "week" => $week,
        "templates" => $templates,
        "scheduleTemplate" => $scheduleTemplate,
        "gymSplitTemplates" => array_map(static function ($template) {
            $template["days"] = array_map(static function ($day) {
                return [
                    "weekday" => $day["weekday"] ?? null,
                    "title" => $day["title"],
                    "type" => $day["type"]
                ];
            }, $template["days"]);
            return $template;
        }, $gymSplitTemplates),
        "habit" => $habit,
        "skipReasons" => $skipReasons,
        "program" => $program,
        "equipment" => $equipment,
        "progressionRules" => $rules
    ]);
} catch (Throwable $error) {
    respond(500, ["error" => "Data tracker gagal dimuat. Pastikan database/schema.sql sudah diimpor."]);
}