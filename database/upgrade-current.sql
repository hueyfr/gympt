USE workout_tracker;

-- Gunakan pada database tracker yang sudah dimigrasikan sebelumnya.
CREATE TABLE IF NOT EXISTS workout_programs (
    id TINYINT UNSIGNED PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    tracking_end_date DATE NOT NULL,
    goal VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS program_equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id TINYINT UNSIGNED NOT NULL,
    equipment_name VARCHAR(100) NOT NULL,
    CONSTRAINT fk_program_equipment_program
        FOREIGN KEY (program_id) REFERENCES workout_programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_program_equipment (program_id, equipment_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS progression_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id TINYINT UNSIGNED NOT NULL,
    rule_key VARCHAR(50) NOT NULL,
    rule_text VARCHAR(255) NOT NULL,
    CONSTRAINT fk_progression_rules_program
        FOREIGN KEY (program_id) REFERENCES workout_programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_program_rule (program_id, rule_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
