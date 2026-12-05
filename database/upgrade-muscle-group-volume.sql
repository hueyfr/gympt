USE workout_tracker;

-- primary_area lists the direct muscle first, followed by indirect muscles.
-- "untracked" keeps mobility, power, and out-of-scope exercises out of these totals.
UPDATE exercises
SET primary_area = CASE name
    WHEN 'Pike Push-up' THEN 'delts_triceps_chest'
    WHEN 'Pull-up' THEN 'lats_biceps'
    WHEN 'Diamond Push-up' THEN 'triceps_chest_delts'
    WHEN 'Backpack Lateral Raise' THEN 'delts'
    WHEN 'Backpack Overhead Triceps Extension' THEN 'triceps'
    WHEN 'Backpack Curl' THEN 'biceps'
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
    WHEN 'Single-Leg Calf Raise' THEN 'calves'
    WHEN 'Side Plank Adductor Hold/March Iso' THEN 'untracked'
    WHEN 'Hip CAR' THEN 'hips'
    WHEN 'Leaning Backpack Lateral Raise' THEN 'delts'
    WHEN 'Bent-over Backpack Row' THEN 'lats_biceps_delts'
    WHEN 'Chin-up' THEN 'lats_biceps'
    WHEN 'Decline Push-up' THEN 'chest_delts_triceps'
    WHEN 'Backpack Skull Crusher' THEN 'triceps'
    WHEN 'JM Press' THEN 'triceps'
    ELSE primary_area
END
WHERE name IN (
    'Pike Push-up', 'Pull-up', 'Diamond Push-up', 'Backpack Lateral Raise',
    'Backpack Overhead Triceps Extension', 'Backpack Curl', 'Hamstring to Hip Pry',
    'Reverse Nordic', '3-Way Ankle/Hip Mobility', 'Long-Lever Glute Bridge March',
    'Hop to Lateral Bound', 'Rotational Broad Jump', 'Lateral Bound to Deep Position',
    'Single-Leg Hamstring Catch', 'Bulgarian Split Squat', 'Sliding Leg Curl',
    'Single-Leg Calf Raise', 'Side Plank Adductor Hold/March Iso', 'Hip CAR',
    'Leaning Backpack Lateral Raise', 'Bent-over Backpack Row', 'Chin-up',
    'Decline Push-up', 'Backpack Skull Crusher', 'JM Press'
);
