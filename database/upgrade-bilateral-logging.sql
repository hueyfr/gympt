USE workout_tracker;

-- Jalankan satu kali untuk menambah pencatatan repetisi kiri/kanan dan label beban.
ALTER TABLE workout_sets
    ADD COLUMN reps_left SMALLINT UNSIGNED NULL,
    ADD COLUMN reps_right SMALLINT UNSIGNED NULL,
    ADD COLUMN additional_load_label VARCHAR(100) NULL;