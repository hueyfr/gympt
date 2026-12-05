USE workout_tracker;

-- Jalankan satu kali setelah skema tracker lama dan seluruh upgrade historis selesai.
-- Akun pertama yang mendaftar akan mengambil data lama; akun berikutnya mendapat salinan jadwal.
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    goal VARCHAR(255) NOT NULL DEFAULT 'Kebugaran dan konsistensi',
    schedule_template VARCHAR(30) NOT NULL DEFAULT 'custom',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS remember_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    selector CHAR(32) NOT NULL UNIQUE,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_remember_tokens_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_remember_tokens_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE weekly_schedule
    ADD COLUMN user_id INT NULL AFTER id,
    ADD COLUMN owner_key INT GENERATED ALWAYS AS (COALESCE(user_id, 0)) STORED,
    DROP INDEX unique_weekday_alternative,
    ADD UNIQUE KEY unique_user_weekday_alternative (owner_key, weekday, is_alternative),
    ADD CONSTRAINT fk_weekly_schedule_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE plan_days
    ADD COLUMN id INT NOT NULL AUTO_INCREMENT UNIQUE FIRST,
    ADD COLUMN user_id INT NULL AFTER id,
    ADD COLUMN owner_key INT GENERATED ALWAYS AS (COALESCE(user_id, 0)) STORED,
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (id),
    ADD UNIQUE KEY unique_user_plan_date (owner_key, plan_date),
    ADD CONSTRAINT fk_plan_days_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE workout_logs
    ADD COLUMN user_id INT NULL AFTER id,
    DROP INDEX idx_workout_logs_date,
    ADD INDEX idx_workout_logs_date (user_id, workout_date),
    ADD CONSTRAINT fk_workout_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE exercise_baselines
    ADD COLUMN user_id INT NULL AFTER id,
    DROP INDEX idx_exercise_baselines_date,
    ADD INDEX idx_exercise_baselines_exercise (exercise_id),
    ADD INDEX idx_exercise_baselines_date (user_id, exercise_id, recorded_on),
    ADD CONSTRAINT fk_exercise_baselines_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE exercise_audits
    ADD COLUMN user_id INT NULL AFTER id,
    DROP INDEX unique_exercise_audit,
    ADD INDEX idx_exercise_audits_exercise (exercise_id),
    ADD UNIQUE KEY unique_user_exercise_audit (user_id, exercise_id, audited_on),
    ADD CONSTRAINT fk_exercise_audits_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE historical_session_audits
    ADD COLUMN user_id INT NULL AFTER id,
    DROP INDEX unique_historical_session,
    ADD INDEX idx_historical_session_audits_exercise (exercise_id),
    ADD UNIQUE KEY unique_user_historical_session (user_id, exercise_id, source_period, occurrence),
    ADD CONSTRAINT fk_historical_session_audits_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
