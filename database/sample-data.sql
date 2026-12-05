USE workout_tracker;

INSERT INTO workout_programs (id, name, start_date, tracking_end_date, goal)
VALUES (1, 'M6 Workout Program', '2026-09-06', '2026-10-03', 'Athletic physique + football performance')
ON DUPLICATE KEY UPDATE name = VALUES(name), start_date = VALUES(start_date),
    tracking_end_date = VALUES(tracking_end_date), goal = VALUES(goal);

DELETE FROM program_equipment WHERE program_id = 1;
INSERT INTO program_equipment (program_id, equipment_name) VALUES
    (1, 'bodyweight'), (1, '2kg dumbbells'), (1, 'backpack');

INSERT INTO progression_rules (program_id, rule_key, rule_text) VALUES
    (1, 'rep_progression', 'Naikkan repetisi hanya jika teknik tetap bersih.'),
    (1, 'load_progression', 'Tambah beban bertahap setelah batas repetisi atas tercapai dengan teknik baik.'),
    (1, 'skipped_session', 'Jangan mengganti sesi terlewat dengan volume dua kali lipat.'),
    (1, 'new_exercise', 'Tetapkan baseline sebelum mulai progresi.'),
    (1, 'pain', 'Hentikan atau modifikasi gerakan jika terasa nyeri.'),
    (1, 'respiratory_symptoms', 'Hentikan latihan dan utamakan pemulihan atau panduan medis saat ada gejala pernapasan.')
ON DUPLICATE KEY UPDATE rule_text = VALUES(rule_text);

DELETE FROM exercise_audits;
DELETE FROM exercise_baselines;
DELETE FROM schedule_exercises;

INSERT INTO exercises (name, body_region, primary_area, key_points, load_type, is_active) VALUES
    ('Pike Push-up', 'upper', 'delts_triceps_chest', 'Jaga pinggul tinggi, turunkan kepala di antara tangan dengan kontrol, lalu dorong lantai.', 'bodyweight', 1),
    ('Pull-up', 'upper', 'lats_biceps', 'Mulai dari dead hang yang terkontrol, tarik siku ke bawah, dan hindari mengayun.', 'bodyweight', 1),
    ('Diamond Push-up', 'upper', 'triceps_chest_delts', 'Jaga tubuh lurus, rapatkan tangan membentuk diamond, turunkan dada dengan kontrol.', 'bodyweight', 1),
    ('Backpack Lateral Raise', 'upper', 'delts', 'Angkat ransel ke samping dengan kontrol; hindari mengayun badan.', 'external', 1),
    ('Backpack Overhead Triceps Extension', 'upper', 'triceps', 'Jaga siku mengarah ke depan dan turunkan ransel di belakang kepala dengan stabil.', 'external', 1),
    ('Backpack Curl', 'upper', 'biceps', 'Jaga siku tetap dekat badan dan kendalikan fase turun.', 'external', 1),
    ('Hamstring to Hip Pry', 'lower', 'hamstrings', 'Lakukan mobilisasi dengan napas teratur dan rentang gerak yang nyaman.', 'bodyweight', 1),
    ('Reverse Nordic', 'lower', 'quads', 'Pertahankan garis badan dari lutut ke bahu dan condongkan tubuh secara perlahan.', 'bodyweight', 1),
    ('3-Way Ankle/Hip Mobility', 'lower', 'untracked', 'Jalankan tiap arah dengan perlahan dan tanpa memaksa rentang gerak.', 'bodyweight', 1),
    ('Long-Lever Glute Bridge March', 'lower', 'glutes_hamstrings', 'Pertahankan pinggul tetap tinggi dan stabil saat kaki bergantian.', 'bodyweight', 1),
    ('Hop to Lateral Bound', 'lower', 'untracked', 'Lakukan tolakan eksplosif dan mendarat seimbang dengan kontrol.', 'bodyweight', 1),
    ('Rotational Broad Jump', 'lower', 'untracked', 'Lompat jauh dengan rotasi terkontrol dan mendarat stabil.', 'bodyweight', 1),
    ('Lateral Bound to Deep Position', 'lower', 'untracked', 'Mendarat lembut satu kaki dan tahan posisi dalam sebelum kembali.', 'bodyweight', 1),
    ('Single-Leg Hamstring Catch', 'lower', 'hamstrings', 'Jaga keseimbangan dan tangkap pendaratan dengan lutut sedikit menekuk.', 'bodyweight', 1),
    ('Bulgarian Split Squat', 'lower', 'quads_glutes', 'Jaga lutut depan searah jari kaki dan turun dengan kontrol.', 'bodyweight', 1),
    ('Sliding Leg Curl', 'lower', 'hamstrings', 'Jaga pinggul terangkat dan luruskan kaki perlahan sebelum menarik kembali.', 'bodyweight', 1),
    ('Single-Leg Calf Raise', 'lower', 'untracked', 'Gunakan rentang gerak penuh dan berhenti sejenak di posisi atas.', 'bodyweight', 1),
    ('Side Plank Adductor Hold/March Iso', 'lower', 'untracked', 'Jaga tubuh dalam garis lurus dan pertahankan kontraksi sesuai durasi.', 'bodyweight', 1),
    ('Hip CAR', 'lower', 'untracked', 'Gerakkan pinggul perlahan dalam lingkaran terkontrol tanpa memutar punggung.', 'bodyweight', 1),
    ('Leaning Backpack Lateral Raise', 'upper', 'delts', 'Pegang penopang, miringkan tubuh, lalu angkat ransel ke samping tanpa momentum.', 'external', 1),
    ('Bent-over Backpack Row', 'upper', 'lats_biceps_delts', 'Tekuk pinggul dengan punggung netral dan tarik ransel ke arah pinggang.', 'external', 1),
    ('Chin-up', 'upper', 'lats_biceps', 'Gunakan genggaman supinasi, tarik dada ke atas, dan turunkan dengan kontrol.', 'bodyweight', 1),
    ('Decline Push-up', 'upper', 'chest_delts_triceps', 'Jaga tubuh lurus dengan kaki lebih tinggi dan turunkan dada dengan kontrol.', 'bodyweight', 1),
    ('Backpack Skull Crusher', 'upper', 'triceps', 'Variasi lama Upper 2; digantikan JM Press mulai M6 W5.', 'external', 0),
    ('JM Press', 'upper', 'triceps', 'Baseline baru; tentukan beban awal yang nyaman dan hentikan bila siku terasa sakit.', 'external', 1),
    ('Long-Lever Glute Bridge', 'lower', 'hamstrings_glutes', 'Tekan tumit ke lantai, kunci pinggul tanpa melengkungkan pinggang, lalu turunkan secara terkontrol. Tambahkan ransel hanya jika posisi tetap stabil.', 'bodyweight', 1),
    ('Reverse Crunch', 'core', 'abs', 'Mulai telentang dengan lutut ditekuk. Gulung panggul ke arah dada tanpa mengayun kaki, lalu turunkan perlahan.', 'bodyweight', 1),
    ('Backpack Squat', 'lower', 'quads_glutes', 'Kenakan ransel dengan aman. Turun dengan lutut mengikuti arah jari kaki dan punggung tetap netral; berdiri dengan mendorong lantai.', 'external', 1),
    ('Romanian Deadlift', 'lower', 'hamstrings_glutes_erector_spinae', 'Pegang dumbbell di depan paha, dorong pinggul ke belakang dengan lutut sedikit menekuk dan punggung netral, lalu berdiri dengan mengencangkan glutes.', 'external', 1),
    ('Backpack Pullover', 'upper', 'lats', 'Berbaring stabil, pegang ransel dengan kedua tangan, turunkan melewati kepala dalam rentang nyaman, lalu tarik kembali dengan kontrol.', 'external', 1),
    ('DB Hammer Curl', 'upper', 'biceps', 'Pegang dumbbell dengan telapak saling berhadapan. Tekuk siku tanpa mengayun tubuh dan turunkan perlahan.', 'external', 1),
    ('Backpack Crunch', 'core', 'abs', 'Posisikan ransel dengan aman di depan dada, kerutkan tulang rusuk ke arah panggul, lalu kembali perlahan tanpa menarik leher.', 'external', 1)
ON DUPLICATE KEY UPDATE
    body_region = VALUES(body_region),
    primary_area = VALUES(primary_area),
    key_points = VALUES(key_points),
    load_type = VALUES(load_type),
    is_active = VALUES(is_active);

-- Remove obsolete starter entries not used in the supplied program, while retaining the documented replaced variation.
DELETE ea FROM exercise_audits ea
JOIN exercises e ON e.id = ea.exercise_id
WHERE e.name NOT IN (
    'Pike Push-up', 'Pull-up', 'Diamond Push-up', 'Backpack Lateral Raise',
    'Backpack Overhead Triceps Extension', 'Backpack Curl', 'Hamstring to Hip Pry',
    'Reverse Nordic', '3-Way Ankle/Hip Mobility', 'Long-Lever Glute Bridge March',
    'Hop to Lateral Bound', 'Rotational Broad Jump', 'Lateral Bound to Deep Position',
    'Single-Leg Hamstring Catch', 'Bulgarian Split Squat',
    'Sliding Leg Curl', 'Single-Leg Calf Raise', 'Side Plank Adductor Hold/March Iso', 'Hip CAR',
    'Leaning Backpack Lateral Raise', 'Bent-over Backpack Row', 'Chin-up', 'Decline Push-up',
    'JM Press', 'Backpack Skull Crusher', 'Long-Lever Glute Bridge', 'Reverse Crunch',
    'Backpack Squat', 'Romanian Deadlift', 'Backpack Pullover', 'DB Hammer Curl', 'Backpack Crunch'
);
DELETE e FROM exercises e
LEFT JOIN workout_sets ws ON ws.exercise_id = e.id
WHERE e.name NOT IN (
    'Pike Push-up', 'Pull-up', 'Diamond Push-up', 'Backpack Lateral Raise',
    'Backpack Overhead Triceps Extension', 'Backpack Curl', 'Hamstring to Hip Pry',
    'Reverse Nordic', '3-Way Ankle/Hip Mobility', 'Long-Lever Glute Bridge March',
    'Hop to Lateral Bound', 'Rotational Broad Jump', 'Lateral Bound to Deep Position',
    'Single-Leg Hamstring Catch', 'Bulgarian Split Squat',
    'Sliding Leg Curl', 'Single-Leg Calf Raise', 'Side Plank Adductor Hold/March Iso', 'Hip CAR',
    'Leaning Backpack Lateral Raise', 'Bent-over Backpack Row', 'Chin-up', 'Decline Push-up',
    'JM Press', 'Backpack Skull Crusher', 'Long-Lever Glute Bridge', 'Reverse Crunch',
    'Backpack Squat', 'Romanian Deadlift', 'Backpack Pullover', 'DB Hammer Curl', 'Backpack Crunch'
) AND ws.id IS NULL;
UPDATE exercises SET is_active = 0 WHERE name = 'Backpack Skull Crusher';

INSERT INTO weekly_schedule (weekday, title, session_type, is_alternative) VALUES
    (7, 'Day 1 - Upper 1', 'training', 0),
    (1, 'Day 2 - Lower', 'training', 0),
    (2, 'Active Recovery', 'active_recovery', 0),
    (3, 'Day 3 - Upper 2', 'training', 0),
    (4, 'Full Rest', 'rest', 0),
    (5, 'Football Priority', 'football', 0),
    (5, 'Full-Body (alternatif)', 'full_body', 1),
    (6, 'Full Rest', 'rest', 0)
ON DUPLICATE KEY UPDATE title = VALUES(title), session_type = VALUES(session_type);

INSERT INTO schedule_exercises (schedule_id, exercise_id, target_sets, target_reps, load_description, rest_seconds, sort_order)
SELECT ws.id, e.id, item.target_sets, item.target_reps, item.load_description, item.rest_seconds, item.sort_order
FROM (
    SELECT 'Day 1 - Upper 1' AS session_title, 'Pike Push-up' AS exercise_name, 3 AS target_sets, '8-12' AS target_reps, 'bodyweight' AS load_description, '120-180' AS rest_seconds, 1 AS sort_order
    UNION ALL SELECT 'Day 1 - Upper 1', 'Pull-up', 4, '4-6', 'bodyweight', '180', 2
    UNION ALL SELECT 'Day 1 - Upper 1', 'Diamond Push-up', 3, '8-12', 'bodyweight', '120', 3
    UNION ALL SELECT 'Day 1 - Upper 1', 'Backpack Lateral Raise', 3, '12-20 per side', '4kg backpack', '60-90', 4
    UNION ALL SELECT 'Day 1 - Upper 1', 'Backpack Overhead Triceps Extension', 3, '10-15', '4kg backpack', '75-90', 5
    UNION ALL SELECT 'Day 1 - Upper 1', 'Backpack Curl', 3, '10-15', '4kg backpack', '75-90', 6
    UNION ALL SELECT 'Day 2 - Lower', 'Hamstring to Hip Pry', 1, '5-8 per side', 'bodyweight', '30', 1
    UNION ALL SELECT 'Day 2 - Lower', 'Reverse Nordic', 1, '8-10', 'bodyweight', '30-45', 2
    UNION ALL SELECT 'Day 2 - Lower', '3-Way Ankle/Hip Mobility', 1, '5-8 per direction', 'bodyweight', '30', 3
    UNION ALL SELECT 'Day 2 - Lower', 'Long-Lever Glute Bridge March', 1, '8 per side', 'bodyweight', '45', 4
    UNION ALL SELECT 'Day 2 - Lower', 'Lateral Bound to Deep Position', 2, '4-5 per side', 'bodyweight', '120', 5
    UNION ALL SELECT 'Day 2 - Lower', 'Single-Leg Hamstring Catch', 2, '4-5 per side', 'bodyweight', '120', 6
    UNION ALL SELECT 'Day 2 - Lower', 'Bulgarian Split Squat', 3, '8-12 per side', 'bodyweight', '120-180', 7
    UNION ALL SELECT 'Day 2 - Lower', 'Sliding Leg Curl', 3, '8-15', 'bodyweight', '90-120', 8
    UNION ALL SELECT 'Day 2 - Lower', 'Single-Leg Calf Raise', 3, '12-20 per side', 'bodyweight', '90-120', 9
    UNION ALL SELECT 'Day 2 - Lower', 'Side Plank Adductor Hold/March Iso', 2, '15-25 sec per side', 'bodyweight', '60-90', 10
    UNION ALL SELECT 'Day 2 - Lower', 'Hip CAR', 2, '3 per side', 'bodyweight', '60-90', 11
    UNION ALL SELECT 'Day 3 - Upper 2', 'Leaning Backpack Lateral Raise', 3, '12-20 per side', '4kg backpack', NULL, 1
    UNION ALL SELECT 'Day 3 - Upper 2', 'Bent-over Backpack Row', 3, '10-15 per side', '4kg + 1 Campus pack', NULL, 2
    UNION ALL SELECT 'Day 3 - Upper 2', 'Chin-up', 3, '4-6', 'bodyweight', NULL, 3
    UNION ALL SELECT 'Day 3 - Upper 2', 'Decline Push-up', 3, '8-15', 'bodyweight', NULL, 4
    UNION ALL SELECT 'Day 3 - Upper 2', 'Backpack Curl', 3, '10-15 per side', '4kg backpack', NULL, 5
    UNION ALL SELECT 'Day 3 - Upper 2', 'JM Press', 2, '10-15', 'TBD', NULL, 6
) AS item
JOIN weekly_schedule ws ON ws.title = item.session_title AND ws.is_alternative = 0
JOIN exercises e ON e.name = item.exercise_name
ON DUPLICATE KEY UPDATE
    target_sets = VALUES(target_sets), target_reps = VALUES(target_reps),
    load_description = VALUES(load_description), rest_seconds = VALUES(rest_seconds),
    sort_order = VALUES(sort_order);

ALTER TABLE exercises MODIFY COLUMN key_points TEXT NOT NULL;

DELETE FROM exercise_baselines WHERE exercise_id = (SELECT id FROM exercises WHERE name = 'Diamond Push-up');
INSERT INTO exercise_baselines (exercise_id, reps_by_set, additional_weight_kg, recorded_on, source_note)
SELECT id, '12-12-12', NULL, '2026-09-20', 'M6 W3 Sun audit; bodyweight, no additional load recorded.'
FROM exercises WHERE name = 'Diamond Push-up';

INSERT INTO exercise_variations (previous_exercise_id, replacement_exercise_id, effective_from, note)
SELECT old.id, replacement.id, '2026-10-04', 'JM Press menggantikan Backpack Skull Crusher pada slot terakhir Upper 2 mulai M6 W5.'
FROM exercises old JOIN exercises replacement ON replacement.name = 'JM Press'
WHERE old.name = 'Backpack Skull Crusher'
ON DUPLICATE KEY UPDATE note = VALUES(note);

INSERT INTO exercise_audits (exercise_id, audited_on, source_week, result_text, total_reps, load_description, source_note)
SELECT e.id, audit.audit_date, audit.source_week, audit.result_text, audit.total_reps, audit.load_description, 'Imported from user-supplied M6 program JSON.'
FROM (
    SELECT 'Pike Push-up' AS exercise_name, DATE('2026-09-20') AS audit_date, 'M6 W3' AS source_week, '11-11-10' AS result_text, 32 AS total_reps, 'bodyweight' AS load_description
    UNION ALL SELECT 'Pull-up', DATE('2026-09-20'), 'M6 W3', '5-5-5-5', 20, 'bodyweight'
    UNION ALL SELECT 'Diamond Push-up', DATE('2026-09-20'), 'M6 W3', '12-12-12', 36, 'bodyweight'
    UNION ALL SELECT 'Backpack Lateral Raise', DATE('2026-09-20'), 'M6 W3', '13-13-13 per side', 78, '4kg backpack'
    UNION ALL SELECT 'Backpack Overhead Triceps Extension', DATE('2026-09-20'), 'M6 W3', '13-12-12', 37, '4kg backpack'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-20'), 'M6 W3', '11/11-10/10-10', NULL, '4kg backpack'
    UNION ALL SELECT 'Bulgarian Split Squat', DATE('2026-09-15'), 'M6 W2', '12/12-12/12-12/12', 72, 'bodyweight'
    UNION ALL SELECT 'Sliding Leg Curl', DATE('2026-09-15'), 'M6 W2', '8-8-8', 24, 'bodyweight'
    UNION ALL SELECT 'Single-Leg Calf Raise', DATE('2026-09-15'), 'M6 W2', '16/16-15/15-15/15', 92, 'bodyweight'
    UNION ALL SELECT 'Leaning Backpack Lateral Raise', DATE('2026-09-30'), 'M6 W4', '13/13-13/13-13/13', 78, '4kg backpack'
    UNION ALL SELECT 'Bent-over Backpack Row', DATE('2026-09-30'), 'M6 W4', '13/13-13/13-13/13', 78, '5.7kg (4kg + 1.7kg Campus pack)'
    UNION ALL SELECT 'Chin-up', DATE('2026-09-30'), 'M6 W4', '5-5-5', 15, 'bodyweight'
    UNION ALL SELECT 'Decline Push-up', DATE('2026-09-30'), 'M6 W4', '13-13-13', 39, 'bodyweight'
    UNION ALL SELECT 'Backpack Curl', DATE('2026-09-30'), 'M6 W4', '11/11-11/11-11/11', 66, '4kg backpack'
) AS audit
JOIN exercises e ON e.name = audit.exercise_name
ON DUPLICATE KEY UPDATE
    source_week = VALUES(source_week), result_text = VALUES(result_text),
    total_reps = VALUES(total_reps), load_description = VALUES(load_description),
    source_note = VALUES(source_note);

INSERT INTO plan_days (plan_date, schedule_id, status)
VALUES
    ('2026-09-15', (SELECT id FROM weekly_schedule WHERE weekday = 1 AND is_alternative = 0), 'completed'),
    ('2026-09-20', (SELECT id FROM weekly_schedule WHERE weekday = 7 AND is_alternative = 0), 'completed'),
    ('2026-09-21', (SELECT id FROM weekly_schedule WHERE weekday = 1 AND is_alternative = 0), 'skipped'),
    ('2026-09-22', (SELECT id FROM weekly_schedule WHERE weekday = 2 AND is_alternative = 0), 'rest'),
    ('2026-09-23', (SELECT id FROM weekly_schedule WHERE weekday = 3 AND is_alternative = 0), 'rest'),
    ('2026-09-24', (SELECT id FROM weekly_schedule WHERE weekday = 4 AND is_alternative = 0), 'completed'),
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

INSERT INTO plan_days (plan_date, schedule_id, status)
VALUES ('2026-09-15', (SELECT id FROM weekly_schedule WHERE weekday = 1 AND is_alternative = 0), 'completed')
ON DUPLICATE KEY UPDATE schedule_id = VALUES(schedule_id), status = VALUES(status);
