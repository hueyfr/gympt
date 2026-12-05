USE workout_tracker;

-- Gunakan hanya jika upgrade-multi-user.sql sudah dijalankan sebelum pemilih gym split tersedia.
ALTER TABLE users
    ADD COLUMN schedule_template VARCHAR(30) NOT NULL DEFAULT 'custom' AFTER goal;
