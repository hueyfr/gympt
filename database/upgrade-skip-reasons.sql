USE workout_tracker;

ALTER TABLE plan_days
    ADD COLUMN skip_reason_type ENUM('illness', 'other') NULL,
    ADD COLUMN skip_reason TEXT NULL;
