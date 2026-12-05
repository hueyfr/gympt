<?php
require_once "../config/connection.php";
require_once "../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

function respond($status, $data)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, ["error" => "Gunakan metode POST."]);
}

$userId = require_user_id();
$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input)) {
    respond(400, ["error" => "Format JSON tidak valid."]);
}

$scheduleId = $input["schedule_id"] ?? null;
$workoutDate = $input["workout_date"] ?? date("Y-m-d");
$notes = trim($input["notes"] ?? "");
$sets = $input["sets"] ?? null;

$dateObject = DateTimeImmutable::createFromFormat("!Y-m-d", $workoutDate);
if (!$dateObject || $dateObject->format("Y-m-d") !== $workoutDate) {
    respond(422, ["error" => "Tanggal workout tidak valid."]);
}
if ($workoutDate !== date("Y-m-d")) {
    respond(422, ["error" => "Workout hanya dapat dicatat untuk hari ini."]);
}

if ($scheduleId !== null) {
    $scheduleId = filter_var($scheduleId, FILTER_VALIDATE_INT);

    if ($scheduleId === false || $scheduleId < 1) {
        respond(422, ["error" => "schedule_id harus berupa ID jadwal yang valid."]);
    }
}

if (strlen($notes) > 1000) {
    respond(422, ["error" => "Catatan maksimal 1000 karakter."]);
}

if (!is_array($sets) || count($sets) < 1 || count($sets) > 100) {
    respond(422, ["error" => "Kirim antara 1 sampai 100 set latihan."]);
}

$validSets = [];
$exerciseIds = [];

foreach ($sets as $set) {
    if (!is_array($set)) {
        respond(422, ["error" => "Format set latihan tidak valid."]);
    }

    $exerciseId = filter_var($set["exercise_id"] ?? null, FILTER_VALIDATE_INT);
    $setNumber = filter_var($set["set_number"] ?? null, FILTER_VALIDATE_INT);
    $reps = filter_var($set["reps"] ?? null, FILTER_VALIDATE_INT);
    $repsLeft = isset($set["reps_left"]) ? filter_var($set["reps_left"], FILTER_VALIDATE_INT) : null;
    $repsRight = isset($set["reps_right"]) ? filter_var($set["reps_right"], FILTER_VALIDATE_INT) : null;
    $weight = $set["weight_kg"] ?? null;
    $additionalWeight = $set["additional_weight_kg"] ?? 0;
    $additionalLoadLabel = trim($set["additional_load_label"] ?? "");

    if (
        $exerciseId === false || $exerciseId < 1 ||
        $setNumber === false || $setNumber < 1 ||
        $reps === false || $reps < 1 || $reps > 1000 ||
        ($repsLeft !== null && ($repsLeft === false || $repsLeft < 1 || $repsLeft > 1000)) ||
        ($repsRight !== null && ($repsRight === false || $repsRight < 1 || $repsRight > 1000)) ||
        (($repsLeft === null) !== ($repsRight === null)) ||
        !is_numeric($weight) || $weight < 0 || $weight > 1000 ||
        !is_numeric($additionalWeight) || $additionalWeight < 0 || $additionalWeight > 200 ||
        strlen($additionalLoadLabel) > 100
    ) {
        respond(422, ["error" => "Periksa ID gerakan, nomor set, repetisi, dan beban."]);
    }

    $validSets[] = [
        "exercise_id" => $exerciseId,
        "set_number" => $setNumber,
        "reps" => $reps,
        "reps_left" => $repsLeft,
        "reps_right" => $repsRight,
        "weight_kg" => (float) $weight,
        "additional_weight_kg" => (float) $additionalWeight,
        "additional_load_label" => $additionalLoadLabel
    ];
    $exerciseIds[$exerciseId] = true;
}

try {
    if ($scheduleId !== null) {
        $checkSchedule = mysqli_prepare(
            $koneksi,
            "SELECT id FROM weekly_schedule WHERE id = ? AND user_id = ?"
        );
        mysqli_stmt_bind_param($checkSchedule, "ii", $scheduleId, $userId);
        mysqli_stmt_execute($checkSchedule);

        if (!mysqli_stmt_get_result($checkSchedule)->fetch_assoc()) {
            respond(422, ["error" => "Jadwal tidak ditemukan."]);
        }
    }

    $checkExercise = mysqli_prepare(
        $koneksi,
        "SELECT id FROM exercises WHERE id = ? AND is_active = 1"
    );

    foreach ($validSets as $set) {
        mysqli_stmt_bind_param($checkExercise, "i", $set["exercise_id"]);
        mysqli_stmt_execute($checkExercise);

        if (!mysqli_stmt_get_result($checkExercise)->fetch_assoc()) {
            respond(422, ["error" => "Ada gerakan yang tidak ditemukan."]);
        }
    }

    mysqli_begin_transaction($koneksi);

    $plannedStatus = "planned";
    $lockDay = mysqli_prepare(
        $koneksi,
        "INSERT INTO plan_days (user_id, plan_date, schedule_id, status)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE plan_date = VALUES(plan_date)"
    );
    mysqli_stmt_bind_param($lockDay, "isis", $userId, $workoutDate, $scheduleId, $plannedStatus);
    mysqli_stmt_execute($lockDay);

    $checkExistingLog = mysqli_prepare(
        $koneksi,
        "SELECT 1
         FROM workout_logs AS wl
         JOIN workout_sets AS ws ON ws.log_id = wl.id
         WHERE wl.workout_date = ? AND wl.user_id = ? AND ws.exercise_id = ?
         UNION ALL
         SELECT 1 FROM exercise_audits
         WHERE audited_on = ? AND user_id = ? AND exercise_id = ?
         LIMIT 1"
    );
    foreach (array_keys($exerciseIds) as $exerciseId) {
        mysqli_stmt_bind_param($checkExistingLog, "siisii", $workoutDate, $userId, $exerciseId, $workoutDate, $userId, $exerciseId);
        mysqli_stmt_execute($checkExistingLog);
        if (mysqli_stmt_get_result($checkExistingLog)->fetch_assoc()) {
            mysqli_rollback($koneksi);
            respond(409, ["error" => "Gerakan ini sudah selesai dicatat hari ini."]);
        }
    }

    $insertLog = mysqli_prepare(
        $koneksi,
        "INSERT INTO workout_logs (user_id, schedule_id, workout_date, notes)
         VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $insertLog,
        "iiss",
        $userId,
        $scheduleId,
        $workoutDate,
        $notes
    );
    mysqli_stmt_execute($insertLog);

    $logId = mysqli_insert_id($koneksi);

    $insertSet = mysqli_prepare(
        $koneksi,
        "INSERT INTO workout_sets
            (log_id, exercise_id, set_number, reps, reps_left, reps_right,
             weight_kg, additional_weight_kg, additional_load_label)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    foreach ($validSets as $set) {
        mysqli_stmt_bind_param(
            $insertSet,
            "iiiiiidds",
            $logId,
            $set["exercise_id"],
            $set["set_number"],
            $set["reps"],
            $set["reps_left"],
            $set["reps_right"],
            $set["weight_kg"],
            $set["additional_weight_kg"],
            $set["additional_load_label"]
        );
        mysqli_stmt_execute($insertSet);
    }

    $sessionComplete = true;
    if ($scheduleId !== null) {
        $remainingExercises = mysqli_prepare(
            $koneksi,
            "SELECT COUNT(*) AS remaining
             FROM schedule_exercises AS se
             WHERE se.schedule_id = ? AND NOT EXISTS (
                SELECT 1 FROM workout_logs AS wl
                JOIN workout_sets AS ws ON ws.log_id = wl.id
                WHERE wl.schedule_id = ? AND wl.workout_date = ?
                    AND wl.user_id = ? AND ws.exercise_id = se.exercise_id
             )"
        );
        mysqli_stmt_bind_param($remainingExercises, "iisi", $scheduleId, $scheduleId, $workoutDate, $userId);
        mysqli_stmt_execute($remainingExercises);
        $remaining = mysqli_stmt_get_result($remainingExercises)->fetch_assoc();
        $sessionComplete = (int) $remaining["remaining"] === 0;
    }
    $completionStatus = $sessionComplete ? "completed" : "planned";
    $markCompleted = mysqli_prepare(
        $koneksi,
        "INSERT INTO plan_days (user_id, plan_date, schedule_id, status)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = IF(status = 'completed', 'completed', VALUES(status)),
            schedule_id = COALESCE(VALUES(schedule_id), schedule_id)"
    );
    mysqli_stmt_bind_param($markCompleted, "isis", $userId, $workoutDate, $scheduleId, $completionStatus);
    mysqli_stmt_execute($markCompleted);

    mysqli_commit($koneksi);

    respond(201, [
        "message" => "Catatan gerakan berhasil disimpan.",
        "log_id" => $logId,
        "sessionComplete" => $sessionComplete
    ]);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    respond(500, ["error" => "Terjadi kesalahan saat menyimpan workout."]);
}