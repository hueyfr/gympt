USE workout_tracker;

INSERT INTO exercises (name, body_region, primary_area, key_points, load_type, is_active) VALUES
    ('Weighted Push-up', 'upper', 'untracked', 'Historical exercise record.', 'external', 0),
    ('Weighted Squat', 'lower', 'untracked', 'Historical exercise record.', 'external', 0),
    ('Weighted Bulgarian Split Squat', 'lower', 'untracked', 'Historical exercise record.', 'external', 0),
    ('Dead Hang', 'upper', 'untracked', 'Historical exercise record.', 'bodyweight', 0),
    ('Hindu Push-up', 'upper', 'untracked', 'Historical exercise record.', 'bodyweight', 0),
    ('Pike Hold', 'upper', 'untracked', 'Historical exercise record.', 'bodyweight', 0),
    ('Pike', 'upper', 'untracked', 'Historical exercise record.', 'bodyweight', 0),
    ('Half-Moon Push-up', 'upper', 'untracked', 'Historical exercise record.', 'bodyweight', 0),
    ('Clap Push-up', 'upper', 'untracked', 'Historical exercise record.', 'bodyweight', 0),
    ('Switch Lunge', 'lower', 'untracked', 'Historical exercise record.', 'bodyweight', 0),
    ('Jump Squat', 'lower', 'untracked', 'Historical exercise record.', 'bodyweight', 0)
ON DUPLICATE KEY UPDATE name = VALUES(name);

CREATE TABLE IF NOT EXISTS historical_session_audits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exercise_id INT NOT NULL,
    source_period VARCHAR(30) NOT NULL,
    occurrence VARCHAR(50) NOT NULL,
    result_text VARCHAR(100) NOT NULL,
    total_reps SMALLINT UNSIGNED NULL,
    load_kg DECIMAL(7,2) NULL,
    load_description VARCHAR(100) NOT NULL DEFAULT 'not recorded',
    source_note VARCHAR(255) NOT NULL,
    CONSTRAINT fk_historical_session_audits_exercise
        FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    UNIQUE KEY unique_historical_session (exercise_id, source_period, occurrence)
);

INSERT INTO historical_session_audits (
    exercise_id, source_period, occurrence, result_text, total_reps,
    load_kg, load_description, source_note
)
SELECT e.id, history.source_period, history.occurrence, history.result_text,
       history.total_reps, history.load_kg, history.load_description,
       'Imported from the user-provided historical workout audit; date/week details remain unknown where stated.'
FROM (
    SELECT 'Weighted Push-up' AS exercise_name, 'M3 W1' AS source_period, 'session' AS occurrence, '5 x 14' AS result_text, 70 AS total_reps, 4.00 AS load_kg, '4kg' AS load_description
    UNION ALL SELECT 'Weighted Push-up', 'M3 W3', 'session', '14-14-14-14-15', 71, 4.00, '4kg'
    UNION ALL SELECT 'Pull-up', 'Earlier (period unknown)', 'corrected-form pattern', '7-7-4-4-3', 25, NULL, 'not recorded'
    UNION ALL SELECT 'Pike Push-up', 'M3 (week unknown)', 'session', '45 seconds', NULL, NULL, 'not recorded'
    UNION ALL SELECT 'Chin-up', 'M3 W2', 'session', '4 x 4', 16, NULL, 'not recorded'
    UNION ALL SELECT 'Weighted Squat', 'M3 W2', 'session', '25 x 4 sets', 100, NULL, 'not recorded'
    UNION ALL SELECT 'Bulgarian Split Squat', 'M3 W2', 'session', '14 per side x 4 sets', 112, NULL, 'not recorded'
    UNION ALL SELECT 'Dead Hang', 'M3 (week unknown)', 'session', '40s-25s', NULL, NULL, 'not recorded'
    UNION ALL SELECT 'Chin-up', 'M4 W1/W2', 'known record', '4-4-4-4-4', 20, NULL, 'not recorded'
    UNION ALL SELECT 'Weighted Squat', 'M4 W1/W2', 'known record', '28-28-28', 84, 4.00, '+4kg'
    UNION ALL SELECT 'Bulgarian Split Squat', 'M4 W1/W2', 'known record', '12/12-12/12', 48, 4.00, '+4kg'
    UNION ALL SELECT 'Dead Hang', 'M4 W1/W2', 'known record', '2 sets', NULL, NULL, 'not recorded'
    UNION ALL SELECT 'Weighted Push-up', 'M4 W4', 'Monday', '12-12-12', 36, NULL, 'not recorded'
    UNION ALL SELECT 'Hindu Push-up', 'M4 W4', 'Monday', '8-8', 16, NULL, 'not recorded'
    UNION ALL SELECT 'Pike Hold', 'M4 W4', 'Monday', '30s', NULL, NULL, 'not recorded'
    UNION ALL SELECT 'Pull-up', 'M5 W1', 'Sunday', '4-4-4-4-4', 20, NULL, 'not recorded'
    UNION ALL SELECT 'Weighted Squat', 'M5 W1', 'Sunday', '28-28-28', 84, NULL, 'load not recorded'
    UNION ALL SELECT 'Weighted Bulgarian Split Squat', 'M5 W1', 'Sunday', '12/12 x 3', 72, NULL, 'load not recorded'
    UNION ALL SELECT 'Half-Moon Push-up', 'M5 W1', 'Monday', '18-18-17-16', 68, NULL, 'not recorded'
    UNION ALL SELECT 'Hindu Push-up', 'M5 W1', 'Monday', '10 x 3', 30, NULL, 'not recorded'
    UNION ALL SELECT 'Pike', 'M5 W1', 'Monday', '30s x 2', NULL, NULL, 'not recorded'
    UNION ALL SELECT 'Clap Push-up', 'M5 W1', 'Thursday', '8 x 5', 40, NULL, 'no added load'
    UNION ALL SELECT 'Switch Lunge', 'M5 W1', 'Thursday', '6/side x 4', 48, NULL, 'no added load'
    UNION ALL SELECT 'Jump Squat', 'M5 W1', 'Thursday', '8 x 4', 32, NULL, 'no added load'
    UNION ALL SELECT 'Pull-up', 'M5 W4', 'Sunday', '4-4-4-4-4', 20, NULL, 'not recorded'
    UNION ALL SELECT 'Weighted Squat', 'M5 W4', 'Sunday', '28-28-28', 84, NULL, 'load not recorded'
    UNION ALL SELECT 'Bulgarian Split Squat', 'M5 W4', 'Sunday', '12/12 x 3', 72, NULL, 'load not recorded'
    UNION ALL SELECT 'Dead Hang', 'M5 W4', 'Sunday', '30s-30s', NULL, NULL, 'not recorded'
) AS history
JOIN exercises AS e ON e.name = history.exercise_name
ON DUPLICATE KEY UPDATE
    result_text = VALUES(result_text),
    total_reps = VALUES(total_reps),
    load_kg = VALUES(load_kg),
    load_description = VALUES(load_description),
    source_note = VALUES(source_note);
