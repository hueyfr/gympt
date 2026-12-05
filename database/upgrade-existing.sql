USE workout_tracker;

CREATE TABLE workout_programs (
    id TINYINT UNSIGNED PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    tracking_end_date DATE NOT NULL,
    goal VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE program_equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id TINYINT UNSIGNED NOT NULL,
    equipment_name VARCHAR(100) NOT NULL,
    CONSTRAINT fk_program_equipment_program
        FOREIGN KEY (program_id) REFERENCES workout_programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_program_equipment (program_id, equipment_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE progression_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id TINYINT UNSIGNED NOT NULL,
    rule_key VARCHAR(50) NOT NULL,
    rule_text VARCHAR(255) NOT NULL,
    CONSTRAINT fk_progression_rules_program
        FOREIGN KEY (program_id) REFERENCES workout_programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_program_rule (program_id, rule_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migrasi dari schema awal proyek. Jalankan satu kali, jangan jalankan pada database baru.
-- Gerakan lama tanpa workout history dan tidak ada di program M6 dihapus.
DELETE e FROM exercises AS e
LEFT JOIN workout_sets AS ws ON ws.exercise_id = e.id
WHERE e.name NOT IN ('Diamond Push-up', 'Backpack Skull Crusher', 'JM Press')
  AND ws.id IS NULL;

ALTER TABLE exercises
    ADD COLUMN body_region ENUM('upper', 'lower', 'core', 'full') NOT NULL DEFAULT 'upper',
    ADD COLUMN key_points TEXT NULL,
    ADD COLUMN load_type ENUM('bodyweight', 'external', 'machine') NOT NULL DEFAULT 'external',
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1,
    ADD UNIQUE KEY unique_exercise_name (name);

ALTER TABLE weekly_schedule
    ADD COLUMN session_type ENUM('training', 'football', 'active_recovery', 'rest', 'full_body')
        NOT NULL DEFAULT 'training',
    ADD COLUMN is_alternative TINYINT(1) NOT NULL DEFAULT 0,
    ADD UNIQUE KEY unique_weekday_alternative (weekday, is_alternative);

ALTER TABLE schedule_exercises
    ADD COLUMN target_sets TINYINT UNSIGNED NULL,
    ADD COLUMN target_reps VARCHAR(30) NULL,
    ADD COLUMN load_description VARCHAR(100) NULL,
    ADD COLUMN rest_seconds VARCHAR(30) NULL,
    ADD UNIQUE KEY unique_schedule_exercise (schedule_id, exercise_id);

CREATE TABLE plan_days (
    plan_date DATE PRIMARY KEY,
    schedule_id INT NULL,
    status ENUM('planned', 'completed', 'skipped', 'rest') NOT NULL DEFAULT 'planned',
    moved_from DATE NULL,
    skip_reason_type ENUM('illness', 'other') NULL,
    skip_reason TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_plan_days_schedule
        FOREIGN KEY (schedule_id) REFERENCES weekly_schedule(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exercise_variations (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exercise_baselines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exercise_id INT NOT NULL,
    reps_by_set VARCHAR(100) NULL,
    additional_weight_kg DECIMAL(7,2) NULL,
    recorded_on DATE NULL,
    source_note VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exercise_baselines_exercise
        FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    INDEX idx_exercise_baselines_date (exercise_id, recorded_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exercise_audits (
    id INT AUTO_INCREMENT PRIMARY KEY,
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
    UNIQUE KEY unique_exercise_audit (exercise_id, audited_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE workout_sets
    MODIFY COLUMN set_number TINYINT UNSIGNED NOT NULL,
    MODIFY COLUMN reps SMALLINT UNSIGNED NOT NULL,
    ADD COLUMN reps_left SMALLINT UNSIGNED NULL,
    ADD COLUMN reps_right SMALLINT UNSIGNED NULL,
    ADD COLUMN additional_weight_kg DECIMAL(7,2) NOT NULL DEFAULT 0,
    ADD COLUMN additional_load_label VARCHAR(100) NULL;

ALTER TABLE workout_logs
    ADD INDEX idx_workout_logs_date (workout_date);
