USE workout_tracker;

-- Jalankan setelah upgrade-huey-special.sql.
-- Perbarui slot Sliding Leg Curl hanya pada sesi Full-Body alternatif akun Huey.
UPDATE schedule_exercises AS existing
JOIN weekly_schedule AS ws ON ws.id = existing.schedule_id
JOIN users AS u ON u.id = ws.user_id
JOIN exercises AS replacement ON replacement.id = existing.exercise_id
JOIN schedule_exercises AS old_slot ON old_slot.schedule_id = ws.id
JOIN exercises AS old_exercise
    ON old_exercise.id = old_slot.exercise_id AND old_exercise.name = 'Sliding Leg Curl'
SET existing.target_sets = 3,
    existing.target_reps = '10-15',
    existing.load_description = '4kg dumbbell',
    existing.rest_seconds = '120',
    existing.sort_order = 2
WHERE u.username = 'huey'
    AND ws.weekday = 5
    AND ws.is_alternative = 1
    AND ws.session_type = 'full_body'
    AND replacement.name = 'Romanian Deadlift';

DELETE old_slot
FROM schedule_exercises AS old_slot
JOIN weekly_schedule AS ws ON ws.id = old_slot.schedule_id
JOIN users AS u ON u.id = ws.user_id
JOIN exercises AS old_exercise
    ON old_exercise.id = old_slot.exercise_id AND old_exercise.name = 'Sliding Leg Curl'
JOIN exercises AS replacement ON replacement.name = 'Romanian Deadlift'
JOIN schedule_exercises AS existing
    ON existing.schedule_id = ws.id AND existing.exercise_id = replacement.id
WHERE u.username = 'huey'
    AND ws.weekday = 5
    AND ws.is_alternative = 1
    AND ws.session_type = 'full_body';

UPDATE schedule_exercises AS slot
JOIN weekly_schedule AS ws ON ws.id = slot.schedule_id
JOIN users AS u ON u.id = ws.user_id
JOIN exercises AS old_exercise
    ON old_exercise.id = slot.exercise_id AND old_exercise.name = 'Sliding Leg Curl'
JOIN exercises AS replacement ON replacement.name = 'Romanian Deadlift'
SET slot.exercise_id = replacement.id,
    slot.target_sets = 3,
    slot.target_reps = '10-15',
    slot.load_description = '4kg dumbbell',
    slot.rest_seconds = '120',
    slot.sort_order = 2
WHERE u.username = 'huey'
    AND ws.weekday = 5
    AND ws.is_alternative = 1
    AND ws.session_type = 'full_body';

UPDATE schedule_exercises AS slot
JOIN weekly_schedule AS ws ON ws.id = slot.schedule_id
JOIN users AS u ON u.id = ws.user_id
JOIN exercises AS exercise ON exercise.id = slot.exercise_id
SET slot.target_sets = 3,
    slot.target_reps = '10-15',
    slot.load_description = '4kg dumbbell',
    slot.rest_seconds = '120',
    slot.sort_order = 2
WHERE u.username = 'huey'
    AND ws.weekday = 5
    AND ws.is_alternative = 1
    AND ws.session_type = 'full_body'
    AND exercise.name = 'Romanian Deadlift';
