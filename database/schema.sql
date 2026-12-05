CREATE DATABASE IF NOT EXISTS workout_tracker
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE workout_tracker;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    auth_version INT UNSIGNED NOT NULL DEFAULT 0,
    goal VARCHAR(255) NOT NULL DEFAULT 'Kebugaran dan konsistensi',
    schedule_template VARCHAR(30) NOT NULL DEFAULT 'custom',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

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
);

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_reset_tokens_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_reset_tokens_user_expiry (user_id, expires_at),
    INDEX idx_password_reset_tokens_expiry (expires_at)
);

CREATE TABLE IF NOT EXISTS workout_programs (
    id TINYINT UNSIGNED PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    tracking_end_date DATE NOT NULL,
    goal VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS program_equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id TINYINT UNSIGNED NOT NULL,
    equipment_name VARCHAR(100) NOT NULL,
    CONSTRAINT fk_program_equipment_program
        FOREIGN KEY (program_id) REFERENCES workout_programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_program_equipment (program_id, equipment_name)
);

CREATE TABLE IF NOT EXISTS progression_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id TINYINT UNSIGNED NOT NULL,
    rule_key VARCHAR(50) NOT NULL,
    rule_text VARCHAR(255) NOT NULL,
    CONSTRAINT fk_progression_rules_program
        FOREIGN KEY (program_id) REFERENCES workout_programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_program_rule (program_id, rule_key)
);

CREATE TABLE IF NOT EXISTS exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    body_region ENUM('upper', 'lower', 'core', 'full') NOT NULL DEFAULT 'upper',
    -- Underscore-delimited muscle groups: direct focus first, indirect muscles next.
    primary_area VARCHAR(50) NOT NULL DEFAULT 'untracked',
    key_points TEXT NOT NULL,
    load_type ENUM('bodyweight', 'external', 'machine') NOT NULL DEFAULT 'external',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS weekly_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    owner_key INT GENERATED ALWAYS AS (COALESCE(user_id, 0)) STORED,
    weekday TINYINT NOT NULL,
    title VARCHAR(100) NOT NULL,
    session_type ENUM('training', 'football', 'active_recovery', 'rest', 'full_body') NOT NULL DEFAULT 'training',
    is_alternative TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY unique_user_weekday_alternative (owner_key, weekday, is_alternative),
    CONSTRAINT fk_weekly_schedule_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS schedule_exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    exercise_id INT NOT NULL,
    target_sets TINYINT UNSIGNED NULL,
    target_reps VARCHAR(30) NULL,
    load_description VARCHAR(100) NULL,
    rest_seconds VARCHAR(30) NULL,
    sort_order SMALLINT NOT NULL DEFAULT 1,
    UNIQUE KEY unique_schedule_exercise (schedule_id, exercise_id),
    CONSTRAINT fk_schedule_exercises_schedule
        FOREIGN KEY (schedule_id) REFERENCES weekly_schedule(id) ON DELETE CASCADE,
    CONSTRAINT fk_schedule_exercises_exercise
        FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS exercise_variations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    previous_exercise_id INT NOT NULL,
    replacement_exercise_id INT NOT NULL,
    effective_from DATE NOT NULL,
    note VARCHAR(255) NOT NULL,
    CONSTRAINT fk_variation_previous
        FOREIGN KEY (previous_exercise_id) REFERENCES exercises(id) ON DELETE RESTRICT,
    CONSTRAINT fk_variation_replacement
        FOREIGN KEY (replacement_exercise_id) REFERENCES exercises(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_exercise_change (previous_exercise_id, replacement_exercise_id, effective_from)
);

CREATE TABLE IF NOT EXISTS exercise_baselines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    exercise_id INT NOT NULL,
    reps_by_set VARCHAR(100) NULL,
    additional_weight_kg DECIMAL(7,2) NULL,
    recorded_on DATE NULL,
    source_note VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exercise_baselines_exercise
        FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    CONSTRAINT fk_exercise_baselines_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_exercise_baselines_exercise (exercise_id),
    INDEX idx_exercise_baselines_date (user_id, exercise_id, recorded_on)
);

CREATE TABLE IF NOT EXISTS exercise_audits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    exercise_id INT NOT NULL,
    audited_on DATE NOT NULL,
    source_week VARCHAR(20) NOT NULL,
    result_text VARCHAR(100) NOT NULL,
    total_reps SMALLINT UNSIGNED NULL,
    load_description VARCHAR(100) NOT NULL,
    source_note VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exercise_audits_exercise
        FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    CONSTRAINT fk_exercise_audits_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_exercise_audits_exercise (exercise_id),
    UNIQUE KEY unique_user_exercise_audit (user_id, exercise_id, audited_on)
);

CREATE TABLE IF NOT EXISTS historical_session_audits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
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
    CONSTRAINT fk_historical_session_audits_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_historical_session_audits_exercise (exercise_id),
    UNIQUE KEY unique_user_historical_session (user_id, exercise_id, source_period, occurrence)
);

CREATE TABLE IF NOT EXISTS plan_days (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    owner_key INT GENERATED ALWAYS AS (COALESCE(user_id, 0)) STORED,
    plan_date DATE NOT NULL,
    schedule_id INT NULL,
    status ENUM('planned', 'completed', 'skipped', 'rest') NOT NULL DEFAULT 'planned',
    moved_from DATE NULL,
    skip_reason_type ENUM('illness', 'other') NULL,
    skip_reason TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_plan_date (owner_key, plan_date),
    CONSTRAINT fk_plan_days_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_plan_days_schedule
        FOREIGN KEY (schedule_id) REFERENCES weekly_schedule(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS workout_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    schedule_id INT NULL,
    workout_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_workout_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_workout_logs_schedule
        FOREIGN KEY (schedule_id) REFERENCES weekly_schedule(id) ON DELETE SET NULL,
    INDEX idx_workout_logs_date (user_id, workout_date)
);

CREATE TABLE IF NOT EXISTS workout_sets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_id INT NOT NULL,
    exercise_id INT NOT NULL,
    set_number TINYINT UNSIGNED NOT NULL,
    reps SMALLINT UNSIGNED NOT NULL,
    reps_left SMALLINT UNSIGNED NULL,
    reps_right SMALLINT UNSIGNED NULL,
    weight_kg DECIMAL(7,2) NOT NULL DEFAULT 0,
    additional_weight_kg DECIMAL(7,2) NOT NULL DEFAULT 0,
    additional_load_label VARCHAR(100) NULL,
    CONSTRAINT fk_workout_sets_log
        FOREIGN KEY (log_id) REFERENCES workout_logs(id) ON DELETE CASCADE,
    CONSTRAINT fk_workout_sets_exercise
        FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    INDEX idx_workout_sets_exercise (exercise_id)
);

-- weekday: ISO weekday number; Monday = 1, Sunday = 7.
-- Add one default row per day; Friday can have a second row with is_alternative = 1.
-- Example Friday alternatives: Football (default) and Full-Body (alternative).