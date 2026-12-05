<?php
require_once "../config/connection.php";
require_once "../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

$userId = require_user_id();
$weekday = (int) date("N");

$sql = "
    SELECT ws.title, e.name AS exercise_name
    FROM weekly_schedule AS ws
    LEFT JOIN schedule_exercises AS se ON se.schedule_id = ws.id
    LEFT JOIN exercises AS e ON e.id = se.exercise_id
    WHERE ws.weekday = ? AND ws.user_id = ?
    ORDER BY se.sort_order
";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "ii", $weekday, $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$workout = [
    "title" => null,
    "exercises" => []
];

while ($row = mysqli_fetch_assoc($result)) {
    $workout["title"] = $row["title"];

    if ($row["exercise_name"] !== null) {
        $workout["exercises"][] = $row["exercise_name"];
    }
}

echo json_encode($workout);