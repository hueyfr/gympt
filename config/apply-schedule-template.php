<?php

function apply_schedule_template($connection, $userId, $templateKey, $template)
{
    foreach ($template["days"] as $weekday => $day) {
        $existingStatement = mysqli_prepare(
            $connection,
            "SELECT id FROM weekly_schedule WHERE user_id = ? AND weekday = ? AND is_alternative = 0"
        );
        mysqli_stmt_bind_param($existingStatement, "ii", $userId, $weekday);
        mysqli_stmt_execute($existingStatement);
        $existing = mysqli_stmt_get_result($existingStatement)->fetch_assoc();

        if ($existing) {
            $scheduleId = (int) $existing["id"];
            $updateSchedule = mysqli_prepare(
                $connection,
                "UPDATE weekly_schedule SET title = ?, session_type = ? WHERE id = ? AND user_id = ?"
            );
            mysqli_stmt_bind_param($updateSchedule, "ssii", $day["title"], $day["type"], $scheduleId, $userId);
            mysqli_stmt_execute($updateSchedule);
            $deleteExercises = mysqli_prepare($connection, "DELETE FROM schedule_exercises WHERE schedule_id = ?");
            mysqli_stmt_bind_param($deleteExercises, "i", $scheduleId);
            mysqli_stmt_execute($deleteExercises);
        } else {
            $insertSchedule = mysqli_prepare(
                $connection,
                "INSERT INTO weekly_schedule (user_id, weekday, title, session_type, is_alternative)
                 VALUES (?, ?, ?, ?, 0)"
            );
            mysqli_stmt_bind_param($insertSchedule, "iiss", $userId, $weekday, $day["title"], $day["type"]);
            mysqli_stmt_execute($insertSchedule);
            $scheduleId = (int) mysqli_stmt_insert_id($insertSchedule);
        }

        $sortOrder = 1;
        foreach ($day["exercises"] as $exercise) {
            $exerciseLookup = mysqli_prepare(
                $connection,
                "SELECT id FROM exercises WHERE name = ? AND is_active = 1"
            );
            mysqli_stmt_bind_param($exerciseLookup, "s", $exercise[0]);
            mysqli_stmt_execute($exerciseLookup);
            $exerciseRow = mysqli_stmt_get_result($exerciseLookup)->fetch_assoc();
            if (!$exerciseRow) {
                throw new RuntimeException("Gerakan template tidak tersedia: " . $exercise[0]);
            }

            $exerciseId = (int) $exerciseRow["id"];
            $targetSets = $exercise[1];
            $targetReps = $exercise[2];
            $loadDescription = $exercise[3];
            $restSeconds = $exercise[4];
            $insertScheduledExercise = mysqli_prepare(
                $connection,
                "INSERT INTO schedule_exercises
                    (schedule_id, exercise_id, target_sets, target_reps, load_description, rest_seconds, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $insertScheduledExercise,
                "iiisssi",
                $scheduleId,
                $exerciseId,
                $targetSets,
                $targetReps,
                $loadDescription,
                $restSeconds,
                $sortOrder
            );
            mysqli_stmt_execute($insertScheduledExercise);
            $sortOrder++;
        }
    }

    $deleteAlternatives = mysqli_prepare(
        $connection,
        "DELETE FROM weekly_schedule WHERE user_id = ? AND is_alternative = 1"
    );
    mysqli_stmt_bind_param($deleteAlternatives, "i", $userId);
    mysqli_stmt_execute($deleteAlternatives);

    $savePreference = mysqli_prepare($connection, "UPDATE users SET schedule_template = ? WHERE id = ?");
    mysqli_stmt_bind_param($savePreference, "si", $templateKey, $userId);
    mysqli_stmt_execute($savePreference);
}
