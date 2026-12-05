USE workout_tracker;

-- Jalankan satu kali untuk menyimpan kategori dan area utama gerakan.
ALTER TABLE exercises
    ADD COLUMN primary_area VARCHAR(50) NOT NULL DEFAULT 'untracked';

INSERT INTO exercises (name, body_region, primary_area, key_points, load_type, is_active) VALUES
    ('Hop to Lateral Bound', 'lower', 'legs_power', 'Lakukan tolakan eksplosif dan mendarat seimbang dengan kontrol.', 'bodyweight', 1),
    ('Rotational Broad Jump', 'lower', 'legs_power', 'Lompat jauh dengan rotasi terkontrol dan mendarat stabil.', 'bodyweight', 1)
ON DUPLICATE KEY UPDATE
    body_region = VALUES(body_region),
    primary_area = VALUES(primary_area),
    key_points = VALUES(key_points),
    load_type = VALUES(load_type);

UPDATE exercises
SET body_region = CASE
        WHEN name IN (
            'Pike Push-up', 'Pull-up', 'Diamond Push-up', 'Backpack Lateral Raise',
            'Backpack Overhead Triceps Extension', 'Backpack Curl',
            'Leaning Backpack Lateral Raise', 'Bent-over Backpack Row', 'Chin-up',
            'Decline Push-up', 'Backpack Skull Crusher', 'JM Press'
        ) THEN 'upper'
        ELSE 'lower'
    END,
    primary_area = CASE name
        WHEN 'Pike Push-up' THEN 'delts_triceps_chest'
        WHEN 'Pull-up' THEN 'lats_biceps'
        WHEN 'Diamond Push-up' THEN 'triceps_chest_delts'
        WHEN 'Backpack Lateral Raise' THEN 'delts'
        WHEN 'Backpack Overhead Triceps Extension' THEN 'triceps'
        WHEN 'Backpack Curl' THEN 'biceps'
        WHEN 'Leaning Backpack Lateral Raise' THEN 'delts'
        WHEN 'Bent-over Backpack Row' THEN 'lats_biceps_delts'
        WHEN 'Chin-up' THEN 'lats_biceps'
        WHEN 'Decline Push-up' THEN 'chest_delts_triceps'
        WHEN 'Backpack Skull Crusher' THEN 'triceps'
        WHEN 'JM Press' THEN 'triceps'
        WHEN 'Hamstring to Hip Pry' THEN 'hamstrings'
        WHEN 'Reverse Nordic' THEN 'quads'
        WHEN '3-Way Ankle/Hip Mobility' THEN 'untracked'
        WHEN 'Long-Lever Glute Bridge March' THEN 'glutes_hamstrings'
        WHEN 'Hop to Lateral Bound' THEN 'untracked'
        WHEN 'Rotational Broad Jump' THEN 'untracked'
        WHEN 'Lateral Bound to Deep Position' THEN 'untracked'
        WHEN 'Single-Leg Hamstring Catch' THEN 'hamstrings'
        WHEN 'Bulgarian Split Squat' THEN 'quads_glutes'
        WHEN 'Sliding Leg Curl' THEN 'hamstrings'
        WHEN 'Single-Leg Calf Raise' THEN 'untracked'
        WHEN 'Side Plank Adductor Hold/March Iso' THEN 'untracked'
        WHEN 'Hip CAR' THEN 'untracked'
    END
WHERE name IN (
    'Pike Push-up', 'Pull-up', 'Diamond Push-up', 'Backpack Lateral Raise',
    'Backpack Overhead Triceps Extension', 'Backpack Curl',
    'Leaning Backpack Lateral Raise', 'Bent-over Backpack Row', 'Chin-up',
    'Decline Push-up', 'Backpack Skull Crusher', 'JM Press',
    'Hamstring to Hip Pry', 'Reverse Nordic', '3-Way Ankle/Hip Mobility',
    'Long-Lever Glute Bridge March', 'Hop to Lateral Bound', 'Rotational Broad Jump',
    'Lateral Bound to Deep Position', 'Single-Leg Hamstring Catch',
    'Bulgarian Split Squat', 'Sliding Leg Curl', 'Single-Leg Calf Raise',
    'Side Plank Adductor Hold/March Iso', 'Hip CAR'
);