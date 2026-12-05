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
    $nextWeek = $weekStart->modify("+7 days");
    $muscleGroupLabels = [
        "delts" => "Delts",
        "triceps" => "Triceps",
        "biceps" => "Biceps",
        "lats" => "Lats",
        "quads" => "Quads",
        "glutes" => "Glutes",
        "hamstrings" => "Hamstrings",
        "chest" => "Chest",
        "abs" => "Abs"
    ];
    $muscleGroupTotals = [];
    foreach ($muscleGroupLabels as $key => $label) {
        $muscleGroupTotals[$key] = ["key" => $key, "label" => $label, "direct" => 0, "indirect" => 0];
    }

    $muscleGroupResult = runQuery(
        $koneksi,
        "SELECT activity.exercise_id, activity.primary_area, SUM(activity.volume) AS volume
         FROM (
            SELECT wl.workout_date, e.id AS exercise_id, e.primary_area, SUM(ws.reps) AS volume
            FROM workout_logs AS wl
            JOIN workout_sets AS ws ON ws.log_id = wl.id
            JOIN exercises AS e ON e.id = ws.exercise_id
            WHERE wl.workout_date >= ? AND wl.workout_date < ? AND wl.user_id = ?
            GROUP BY wl.workout_date, e.id, e.primary_area
            UNION ALL
            SELECT ea.audited_on AS workout_date, e.id AS exercise_id, e.primary_area,
                   ea.total_reps AS volume
            FROM exercise_audits AS ea
            JOIN exercises AS e ON e.id = ea.exercise_id
            WHERE ea.audited_on >= ? AND ea.audited_on < ? AND ea.user_id = ? AND ea.total_reps IS NOT NULL
                AND NOT EXISTS (
                    SELECT 1 FROM workout_logs AS wl
                    JOIN workout_sets AS ws ON ws.log_id = wl.id
                    WHERE wl.workout_date = ea.audited_on AND wl.user_id = ? AND ws.exercise_id = ea.exercise_id
                )
         ) AS activity
         WHERE activity.primary_area <> 'untracked'
         GROUP BY activity.exercise_id, activity.primary_area",
        "ssissii",
        [$weekStart->format("Y-m-d"), $nextWeek->format("Y-m-d"),
            $userId, $weekStart->format("Y-m-d"), $nextWeek->format("Y-m-d"),
            $userId, $userId]
    );
    while ($row = mysqli_fetch_assoc($muscleGroupResult)) {
        $areas = array_values(array_unique(explode("_", $row["primary_area"])));
        $directArea = array_shift($areas);
        $volume = (int) $row["volume"];
        if (isset($muscleGroupTotals[$directArea])) {
            $muscleGroupTotals[$directArea]["direct"] += $volume;
        }
        foreach ($areas as $area) {
            if (isset($muscleGroupTotals[$area])) {
                $muscleGroupTotals[$area]["indirect"] += $volume;
            }
        }
    }

    $firstProgramWeek = new DateTimeImmutable("2026-09-06");
    $weekCount = max(1, (int) floor($firstProgramWeek->diff($weekStart)->days / 7) + 1);
    $weeklyValues = ["upper" => array_fill(0, $weekCount, null), "lower" => array_fill(0, $weekCount, null)];
    $weeklyResult = runQuery(
        $koneksi,
        "SELECT history.week_start, history.body_region, SUM(history.volume) AS volume
         FROM (
            SELECT DATE_SUB(ea.audited_on, INTERVAL DAYOFWEEK(ea.audited_on) - 1 DAY) AS week_start,
                   e.body_region, SUM(ea.total_reps) AS volume
            FROM exercise_audits AS ea JOIN exercises AS e ON e.id = ea.exercise_id
            WHERE ea.audited_on >= ? AND ea.audited_on < ? AND ea.user_id = ? AND ea.total_reps IS NOT NULL
            GROUP BY week_start, e.body_region
            UNION ALL
            SELECT DATE_SUB(wl.workout_date, INTERVAL DAYOFWEEK(wl.workout_date) - 1 DAY) AS week_start,
                   e.body_region, SUM(ws.reps) AS volume
            FROM workout_logs AS wl JOIN workout_sets AS ws ON ws.log_id = wl.id
            JOIN exercises AS e ON e.id = ws.exercise_id
            WHERE wl.workout_date >= ? AND wl.workout_date < ? AND wl.user_id = ?
            GROUP BY week_start, e.body_region
         ) AS history
         GROUP BY history.week_start, history.body_region",
        "ssissi",
        [$firstProgramWeek->format("Y-m-d"), $nextWeek->format("Y-m-d"),
            $userId, $firstProgramWeek->format("Y-m-d"), $nextWeek->format("Y-m-d"), $userId]
    );
    while ($row = mysqli_fetch_assoc($weeklyResult)) {
        $date = new DateTimeImmutable($row["week_start"]);
        $index = (int) floor($firstProgramWeek->diff($date)->days / 7);
        if ($index >= 0 && $index < $weekCount && isset($weeklyValues[$row["body_region"]])) {
            if ($weeklyValues[$row["body_region"]][$index] === null) {
                $weeklyValues[$row["body_region"]][$index] = 0;
            }
            $weeklyValues[$row["body_region"]][$index] += (float) $row["volume"];
        }
    }
    $weeklyLabels = [];
    for ($index = 0; $index < $weekCount; $index++) {
        $weeklyLabels[] = "M6 W" . ($index + 1);
    }

    $exerciseResult = runQuery(
        $koneksi,
        "SELECT e.id, e.name, e.body_region, e.primary_area
         FROM exercises AS e
         WHERE e.is_active = 1 OR EXISTS (
             SELECT 1 FROM exercise_audits AS ea WHERE ea.exercise_id = e.id AND ea.user_id = ?
         ) OR EXISTS (
             SELECT 1 FROM historical_session_audits AS hsa WHERE hsa.exercise_id = e.id AND hsa.user_id = ?
         )
         ORDER BY e.body_region, e.name",
        "ii",
        [$userId, $userId]
    );
    $exercises = [];
    while ($exercise = mysqli_fetch_assoc($exerciseResult)) {
        $exercises[] = [
            "id" => (int) $exercise["id"],
            "name" => $exercise["name"],
            "category" => $exercise["body_region"],
            "primaryArea" => $exercise["primary_area"]
        ];
    }

    $exerciseId = filter_var($_GET["exercise_id"] ?? null, FILTER_VALIDATE_INT);
    $history = [];
    if ($exerciseId !== false && $exerciseId !== null && $exerciseId > 0) {
        $historyResult = runQuery(
            $koneksi,
            "SELECT history.session_id, history.session_date, history.total_reps,
                    history.load_kg, history.result_text, history.source_week,
                    history.load_description, history.history_type
             FROM (
                 SELECT wl.id AS session_id, wl.workout_date AS session_date,
                        SUM(ws.reps) AS total_reps,
                        MAX(ws.weight_kg + ws.additional_weight_kg) AS load_kg,
                        CONVERT(GROUP_CONCAT(ws.reps ORDER BY ws.set_number SEPARATOR '-')
                            USING utf8mb4) COLLATE utf8mb4_unicode_ci AS result_text,
                        CONVERT(NULL USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_week,
                        CONVERT(NULL USING utf8mb4) COLLATE utf8mb4_unicode_ci AS load_description,
                        CONVERT('workout' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS history_type
                 FROM workout_logs AS wl
                 JOIN workout_sets AS ws ON ws.log_id = wl.id
                 WHERE ws.exercise_id = ? AND wl.user_id = ?
                 GROUP BY wl.id, wl.workout_date
                 UNION ALL
                 SELECT -ea.id AS session_id, ea.audited_on AS session_date,
                        ea.total_reps AS total_reps,
                        NULL AS load_kg,
                        CONVERT(ea.result_text USING utf8mb4) COLLATE utf8mb4_unicode_ci AS result_text,
                        CONVERT(ea.source_week USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_week,
                        CONVERT(ea.load_description USING utf8mb4) COLLATE utf8mb4_unicode_ci AS load_description,
                        CONVERT('audit' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS history_type
                 FROM exercise_audits AS ea
                 WHERE ea.exercise_id = ? AND ea.user_id = ?
                   AND NOT EXISTS (
                       SELECT 1 FROM workout_logs AS wl
                       JOIN workout_sets AS ws ON ws.log_id = wl.id
                       WHERE wl.workout_date = ea.audited_on
                         AND wl.user_id = ? AND ws.exercise_id = ea.exercise_id
                   )
                 UNION ALL
                 SELECT -1000000000 - hsa.id AS session_id, NULL AS session_date,
                        hsa.total_reps, hsa.load_kg,
                        CONVERT(hsa.result_text USING utf8mb4) COLLATE utf8mb4_unicode_ci AS result_text,
                        CONVERT(hsa.source_period USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_week,
                        CONVERT(hsa.load_description USING utf8mb4) COLLATE utf8mb4_unicode_ci AS load_description,
                        CONVERT('legacy' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS history_type
                 FROM historical_session_audits AS hsa
                 WHERE hsa.exercise_id = ? AND hsa.user_id = ?
             ) AS history
             ORDER BY history.session_date IS NULL DESC,
                      history.session_date, history.source_week, history.session_id",
            "iiiiiii",
            [$exerciseId, $userId, $exerciseId, $userId, $userId, $exerciseId, $userId]
        );
        while ($row = mysqli_fetch_assoc($historyResult)) {
            $loadKg = null;
            if ($row["history_type"] === "workout") {
                $loadKg = (float) $row["load_kg"];
            } elseif ($row["history_type"] === "legacy") {
                $loadKg = $row["load_kg"] === null ? null : (float) $row["load_kg"];
            } elseif (preg_match('/^\+?\s*([0-9]+(?:\.[0-9]+)?)\s*kg(?:\b|$)/i', trim($row["load_description"] ?? ""), $loadMatch)) {
                $loadKg = (float) $loadMatch[1];
            }
            $history[] = [
                "sessionId" => (int) $row["session_id"],
                "date" => $row["session_date"],
                "totalReps" => $row["total_reps"] === null ? null : (int) $row["total_reps"],
                "loadKg" => $loadKg,
                "resultText" => $row["result_text"],
                "sourceWeek" => $row["source_week"],
                "loadDescription" => $row["load_description"],
                "historyType" => $row["history_type"]
            ];
        }
    }

    $totalResult = runQuery(
        $koneksi,
        "SELECT
            (SELECT COALESCE(SUM(ws.reps), 0) FROM workout_logs AS wl
             JOIN workout_sets AS ws ON ws.log_id = wl.id
             WHERE wl.workout_date >= ? AND wl.workout_date < ? AND wl.user_id = ?) +
            (SELECT COALESCE(SUM(ea.total_reps), 0) FROM exercise_audits AS ea
             WHERE ea.audited_on >= ? AND ea.audited_on < ? AND ea.user_id = ?) AS volume,
            (SELECT COUNT(DISTINCT wl.id) FROM workout_logs AS wl
             WHERE wl.workout_date >= ? AND wl.workout_date < ? AND wl.user_id = ?) AS workout_count",
        "ssississi",
        [$weekStart->format("Y-m-d"), $nextWeek->format("Y-m-d"),
            $userId, $weekStart->format("Y-m-d"), $nextWeek->format("Y-m-d"), $userId,
            $weekStart->format("Y-m-d"), $nextWeek->format("Y-m-d"), $userId]
    )->fetch_assoc();

    respond(200, [
        "weekStart" => $weekStart->format("Y-m-d"),
        "weeklyVolume" => (float) $totalResult["volume"],
        "workoutCount" => (int) $totalResult["workout_count"],
        "muscleGroups" => array_values($muscleGroupTotals),
        "weeklyLabels" => $weeklyLabels,
        "weeklyUpper" => $weeklyValues["upper"],
        "weeklyLower" => $weeklyValues["lower"],
        "exercises" => $exercises,
        "exerciseHistory" => $history
    ]);
} catch (Throwable $error) {
    respond(500, ["error" => "Statistik gagal dimuat. Periksa tabel database dan catatan latihan."]);
}
