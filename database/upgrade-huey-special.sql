USE workout_tracker;

-- Jalankan setelah upgrade-multi-user.sql dan upgrade-schedule-templates.sql.
-- Hanya menambah entri katalog; jadwal dan riwayat akun yang sudah ada tidak disentuh.
INSERT INTO exercises (name, body_region, primary_area, key_points, load_type, is_active) VALUES
    ('Long-Lever Glute Bridge', 'lower', 'hamstrings_glutes',
     'Tekan tumit ke lantai, kunci pinggul tanpa melengkungkan pinggang, lalu turunkan secara terkontrol. Tambahkan ransel hanya jika posisi tetap stabil.',
     'bodyweight', 1),
    ('Reverse Crunch', 'core', 'abs',
     'Mulai telentang dengan lutut ditekuk. Gulung panggul ke arah dada tanpa mengayun kaki, lalu turunkan perlahan.',
     'bodyweight', 1),
    ('Backpack Squat', 'lower', 'quads_glutes',
     'Kenakan ransel dengan aman. Turun dengan lutut mengikuti arah jari kaki dan punggung tetap netral; berdiri dengan mendorong lantai.',
     'external', 1),
    ('Romanian Deadlift', 'lower', 'hamstrings_glutes_erector_spinae',
     'Pegang dumbbell di depan paha, dorong pinggul ke belakang dengan lutut sedikit menekuk dan punggung netral, lalu berdiri dengan mengencangkan glutes.',
     'external', 1),
    ('Backpack Pullover', 'upper', 'lats',
     'Berbaring stabil, pegang ransel dengan kedua tangan, turunkan melewati kepala dalam rentang nyaman, lalu tarik kembali dengan kontrol.',
     'external', 1),
    ('DB Hammer Curl', 'upper', 'biceps',
     'Pegang dumbbell dengan telapak saling berhadapan. Tekuk siku tanpa mengayun tubuh dan turunkan perlahan.',
     'external', 1),
    ('Backpack Crunch', 'core', 'abs',
     'Posisikan ransel dengan aman di depan dada, kerutkan tulang rusuk ke arah panggul, lalu kembali perlahan tanpa menarik leher.',
     'external', 1)
ON DUPLICATE KEY UPDATE
    body_region = VALUES(body_region),
    primary_area = VALUES(primary_area),
    key_points = VALUES(key_points),
    load_type = VALUES(load_type),
    is_active = VALUES(is_active);
