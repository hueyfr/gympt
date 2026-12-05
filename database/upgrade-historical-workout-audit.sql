USE workout_tracker;

-- Reconcile only verified M6 statuses and exercise results from the supplied audit.
INSERT INTO plan_days (plan_date, schedule_id, status) VALUES
    ('2026-09-06', (SELECT id FROM weekly_schedule WHERE weekday = 7 AND is_alternative = 0), 'completed'),
    ('2026-09-07', (SELECT id FROM weekly_schedule WHERE weekday = 1 AND is_alternative = 0), 'completed'),
    ('2026-09-13', (SELECT id FROM weekly_schedule WHERE weekday = 7 AND is_alternative = 0), 'skipped'),
    ('2026-09-14', (SELECT id FROM weekly_schedule WHERE weekday = 7 AND is_alternative = 0), 'completed'),
    ('2026-09-15', (SELECT id FROM weekly_schedule WHERE weekday = 1 AND is_alternative = 0), 'completed'),
    ('2026-09-16', (SELECT id FROM weekly_schedule WHERE weekday = 2 AND is_alternative = 0), 'rest'),
    ('2026-09-17', (SELECT id FROM weekly_schedule WHERE weekday = 3 AND is_alternative = 0), 'completed'),
    ('2026-09-18', (SELECT id FROM weekly_schedule WHERE weekday = 5 AND is_alternative = 0), 'rest'),
    ('2026-09-19', (SELECT id FROM weekly_schedule WHERE weekday = 6 AND is_alternative = 0), 'rest'),
    ('2026-09-20', (SELECT id FROM weekly_schedule WHERE weekday = 7 AND is_alternative = 0), 'completed'),
    ('2026-09-21', (SELECT id FROM weekly_schedule WHERE weekday = 1 AND is_alternative = 0), 'skipped'),
    ('2026-09-22', (SELECT id FROM weekly_schedule WHERE weekday = 2 AND is_alternative = 0), 'rest'),
    ('2026-09-23', (SELECT id FROM weekly_schedule WHERE weekday = 2 AND is_alternative = 0), 'rest'),
    ('2026-09-24', (SELECT id FROM weekly_schedule WHERE weekday = 3 AND is_alternative = 0), 'completed'),
    ('2026-09-25', (SELECT id FROM weekly_schedule WHERE weekday = 5 AND is_alternative = 0), 'rest'),
    ('2026-09-26', (SELECT id FROM weekly_schedule WHERE weekday = 6 AND is_alternative = 0), 'rest'),
    ('2026-09-27', (SELECT id FROM weekly_schedule WHERE weekday = 7 AND is_alternative = 0), 'completed'),
    ('2026-09-28', (SELECT id FROM weekly_schedule WHERE weekday = 1 AND is_alternative = 0), 'skipped'),
    ('2026-09-29', (SELECT id FROM weekly_schedule WHERE weekday = 2 AND is_alternative = 0), 'rest'),
    ('2026-09-30', (SELECT id FROM weekly_schedule WHERE weekday = 3 AND is_alternative = 0), 'completed'),
    ('2026-10-01', (SELECT id FROM weekly_schedule WHERE weekday = 4 AND is_alternative = 0), 'rest'),
    ('2026-10-02', (SELECT id FROM weekly_schedule WHERE weekday = 5 AND is_alternative = 0), 'completed'),
    ('2026-10-03', (SELECT id FROM weekly_schedule WHERE weekday = 6 AND is_alternative = 0), 'rest')
ON DUPLICATE KEY UPDATE schedule_id = VALUES(schedule_id), status = VALUES(status);

INSERT INTO exercise_audits (
    exercise_id, audited_on, source_week, result_text, total_reps,
    load_description, source_note
)
SELECT e.id, audit.audited_on, audit.source_week, audit.result_text,
       audit.total_reps, audit.load_description,
       'Imported from user-supplied historical workout audit.'
FROM (
    SELECT 'Pike Push-up' AS exercise_name, DATE('2026-09-06') AS audited_on, 'M6 W1' AS source_week, '10-10-10' AS result_text, 30 AS total_reps, 'not recorded' AS load_description
    UNION ALL SELECT 'Pull-up', DATE('2026-09-06'), 'M6 W1', '5-5-5-5', 20, 'not recorded'
    UNION ALL SELECT 'Diamond Push-up', DATE('2026-09-06'), 'M6 W1', '10-10-10', 30, 'not recorded'
    UNION ALL SELECT 'Leaning Backpack Lateral Raise', DATE('2026-09-06'), 'M6 W1', '10/10 x 3', 60, '4kg'
    UNION ALL SELECT 'Backpack Overhead Triceps Extension', DATE('2026-09-06'), 'M6 W1', '12-12-12', 36, '4kg + 1 pack Campus notebook books'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-06'), 'M6 W1', '10/10-10/10-8/10', 58, '4kg'
    UNION ALL SELECT 'Hamstring to Hip Pry', DATE('2026-09-07'), 'M6 W1', '5/5', 10, 'not recorded'
    UNION ALL SELECT 'Reverse Nordic', DATE('2026-09-07'), 'M6 W1', '10', 10, 'not recorded'
    UNION ALL SELECT '3-Way Ankle/Hip Mobility', DATE('2026-09-07'), 'M6 W1', '5/5', 10, 'not recorded'
    UNION ALL SELECT 'Long-Lever Glute Bridge March', DATE('2026-09-07'), 'M6 W1', '8/8', 16, 'not recorded'
    UNION ALL SELECT 'Lateral Bound to Deep Position', DATE('2026-09-07'), 'M6 W1', '5/5 x 2', 20, 'not recorded'
    UNION ALL SELECT 'Single-Leg Hamstring Catch', DATE('2026-09-07'), 'M6 W1', '5/5; set 2 regressed to 2-leg', NULL, 'not recorded'
    UNION ALL SELECT 'Bulgarian Split Squat', DATE('2026-09-07'), 'M6 W1', '12/12 x 3', 72, 'bodyweight'
    UNION ALL SELECT 'Sliding Leg Curl', DATE('2026-09-07'), 'M6 W1', '8-8-8', 24, 'not recorded'
    UNION ALL SELECT 'Single-Leg Calf Raise', DATE('2026-09-07'), 'M6 W1', '15/15 x 3', 90, 'not recorded'
    UNION ALL SELECT 'Side Plank Adductor Hold/March Iso', DATE('2026-09-07'), 'M6 W1', '20s/20s x 2', NULL, 'not recorded'
    UNION ALL SELECT 'Hip CAR', DATE('2026-09-07'), 'M6 W1', '3/3 x 2', 12, 'not recorded'
    UNION ALL SELECT 'Pike Push-up', DATE('2026-09-14'), 'M6 W2', '11-10-10', 31, 'not recorded'
    UNION ALL SELECT 'Pull-up', DATE('2026-09-14'), 'M6 W2', '5-5-5-4', 19, 'not recorded'
    UNION ALL SELECT 'Diamond Push-up', DATE('2026-09-14'), 'M6 W2', '11-11-11', 33, 'not recorded'
    UNION ALL SELECT 'Backpack Lateral Raise', DATE('2026-09-14'), 'M6 W2', '12/12 x 3', 72, '4kg'
    UNION ALL SELECT 'Backpack Overhead Triceps Extension', DATE('2026-09-14'), 'M6 W2', '12-12-12', 36, '4kg'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-14'), 'M6 W2', '10/10 x 3', 60, '4kg'
    UNION ALL SELECT 'Hamstring to Hip Pry', DATE('2026-09-15'), 'M6 W2', '5/5', 10, 'not recorded'
    UNION ALL SELECT 'Reverse Nordic', DATE('2026-09-15'), 'M6 W2', '10', 10, 'not recorded'
    UNION ALL SELECT '3-Way Ankle/Hip Mobility', DATE('2026-09-15'), 'M6 W2', '5/5', 10, 'not recorded'
    UNION ALL SELECT 'Long-Lever Glute Bridge March', DATE('2026-09-15'), 'M6 W2', '8/8', 16, 'not recorded'
    UNION ALL SELECT 'Lateral Bound to Deep Position', DATE('2026-09-15'), 'M6 W2', '5/5 x 2', 20, 'not recorded'
    UNION ALL SELECT 'Single-Leg Hamstring Catch', DATE('2026-09-15'), 'M6 W2', '5-5; performed as 2-leg', 10, 'not recorded'
    UNION ALL SELECT 'Bulgarian Split Squat', DATE('2026-09-15'), 'M6 W2', '12/12 x 3', 72, 'bodyweight'
    UNION ALL SELECT 'Sliding Leg Curl', DATE('2026-09-15'), 'M6 W2', '8-8-8', 24, 'not recorded'
    UNION ALL SELECT 'Single-Leg Calf Raise', DATE('2026-09-15'), 'M6 W2', '16/16-15/15-15/15', 92, 'not recorded'
    UNION ALL SELECT 'Side Plank Adductor Hold/March Iso', DATE('2026-09-15'), 'M6 W2', '20s/20s x 2', NULL, 'not recorded'
    UNION ALL SELECT 'Hip CAR', DATE('2026-09-15'), 'M6 W2', '3/3 x 2', 12, 'not recorded'
    UNION ALL SELECT 'Leaning Backpack Lateral Raise', DATE('2026-09-17'), 'M6 W2', '12/12-12/12-13/13', 74, '4kg'
    UNION ALL SELECT 'Bent-over Backpack Row', DATE('2026-09-17'), 'M6 W2', '16/15-15/16-15/15-15/15', 122, 'not recorded'
    UNION ALL SELECT 'Chin-up', DATE('2026-09-17'), 'M6 W2', '5-5-5', 15, 'not recorded'
    UNION ALL SELECT 'Decline Push-up', DATE('2026-09-17'), 'M6 W2', '12-12-13', 37, 'not recorded'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-17'), 'M6 W2', '11/11-10/10-10/10', 62, '4kg'
    UNION ALL SELECT 'Backpack Skull Crusher', DATE('2026-09-17'), 'M6 W2', '9/9-8/8-10; final set two-hand', 44, '4kg'
    UNION ALL SELECT 'Pike Push-up', DATE('2026-09-20'), 'M6 W3', '11-11-10', 32, 'not recorded'
    UNION ALL SELECT 'Pull-up', DATE('2026-09-20'), 'M6 W3', '5-5-5-5', 20, 'not recorded'
    UNION ALL SELECT 'Diamond Push-up', DATE('2026-09-20'), 'M6 W3', '12-12-12', 36, 'not recorded'
    UNION ALL SELECT 'Backpack Lateral Raise', DATE('2026-09-20'), 'M6 W3', '13/13 x 3', 78, '4kg'
    UNION ALL SELECT 'Backpack Overhead Triceps Extension', DATE('2026-09-20'), 'M6 W3', '13-12-12', 37, '4kg'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-20'), 'M6 W3', '11/11-10/10-10', 51, '4kg'
    UNION ALL SELECT 'Leaning Backpack Lateral Raise', DATE('2026-09-24'), 'M6 W3', '13/13 x 3', 78, '4kg'
    UNION ALL SELECT 'Bent-over Backpack Row', DATE('2026-09-24'), 'M6 W3', '13/13 x 3', 78, '5.7kg (4kg + 1.7kg Campus 50-sheet x 10 books)'
    UNION ALL SELECT 'Chin-up', DATE('2026-09-24'), 'M6 W3', '5-5-5', 15, 'not recorded'
    UNION ALL SELECT 'Decline Push-up', DATE('2026-09-24'), 'M6 W3', '13-13-13', 39, 'not recorded'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-24'), 'M6 W3', '11/11 x 3', 66, '4kg'
    UNION ALL SELECT 'Diamond Push-up', DATE('2026-09-24'), 'M6 W3', '12-12-12', 36, 'not recorded'
    UNION ALL SELECT 'Leaning Backpack Lateral Raise', DATE('2026-09-30'), 'M6 W4', '13/13 x 3', 78, '4kg'
    UNION ALL SELECT 'Bent-over Backpack Row', DATE('2026-09-30'), 'M6 W4', '13/13 x 3', 78, '5.7kg (4kg + 1.7kg Campus 50-sheet x 10 books)'
    UNION ALL SELECT 'Chin-up', DATE('2026-09-30'), 'M6 W4', '5-5-5', 15, 'not recorded'
    UNION ALL SELECT 'Decline Push-up', DATE('2026-09-30'), 'M6 W4', '13-13-13', 39, 'not recorded'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-30'), 'M6 W4', '11/11 x 3', 66, '4kg'
    UNION ALL SELECT 'Diamond Push-up', DATE('2026-09-30'), 'M6 W4', '12-12-12', 36, 'not recorded'
) AS audit
JOIN exercises AS e ON e.name = audit.exercise_name
ON DUPLICATE KEY UPDATE
    source_week = VALUES(source_week),
    result_text = VALUES(result_text),
    total_reps = VALUES(total_reps),
    load_description = VALUES(load_description),
    source_note = VALUES(source_note);