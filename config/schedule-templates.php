<?php

return [
    "full_body" => [
        "name" => "Full Body Split",
        "frequency" => "2-3 kali per minggu",
        "muscle_frequency" => "Setiap otot 2-3 kali per minggu",
        "experience" => "Pemula",
        "description" => "Latihan seluruh tubuh di setiap sesi, dengan jeda pemulihan di antaranya.",
        "days" => [
            1 => ["title" => "Full Body A", "type" => "training", "exercises" => [
                ["Pike Push-up", 3, "8-12", "bodyweight", "120-180"],
                ["Bent-over Backpack Row", 3, "8-12", "backpack", "120"],
                ["Bulgarian Split Squat", 3, "8-12 per side", "bodyweight", "120-180"],
                ["Sliding Leg Curl", 3, "8-15", "bodyweight", "90-120"]
            ]],
            2 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            3 => ["title" => "Full Body B", "type" => "training", "exercises" => [
                ["Decline Push-up", 3, "8-12", "bodyweight", "120"],
                ["Chin-up", 3, "4-8", "bodyweight", "180"],
                ["Reverse Nordic", 3, "8-10", "bodyweight", "90"],
                ["Long-Lever Glute Bridge March", 3, "8 per side", "bodyweight", "60"]
            ]],
            4 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            5 => ["title" => "Full Body C", "type" => "training", "exercises" => [
                ["Diamond Push-up", 3, "8-12", "bodyweight", "120"],
                ["Pull-up", 3, "4-8", "bodyweight", "180"],
                ["Lateral Bound to Deep Position", 2, "4-5 per side", "bodyweight", "120"],
                ["Backpack Curl", 2, "10-15", "backpack", "75-90"]
            ]],
            6 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            7 => ["title" => "Full Rest", "type" => "rest", "exercises" => []]
        ]
    ],
    "upper_lower" => [
        "name" => "Upper / Lower Split",
        "frequency" => "4 kali per minggu",
        "muscle_frequency" => "Setiap kelompok otot 2 kali per minggu",
        "experience" => "Pemula - Menengah",
        "description" => "Sesi tubuh atas dan bawah bergantian, masing-masing dua kali seminggu.",
        "days" => [
            1 => ["title" => "Upper A", "type" => "training", "exercises" => [
                ["Pike Push-up", 3, "8-12", "bodyweight", "120-180"],
                ["Pull-up", 3, "4-8", "bodyweight", "180"],
                ["Diamond Push-up", 3, "8-12", "bodyweight", "120"],
                ["Backpack Curl", 2, "10-15", "backpack", "75-90"]
            ]],
            2 => ["title" => "Lower A", "type" => "training", "exercises" => [
                ["Bulgarian Split Squat", 3, "8-12 per side", "bodyweight", "120-180"],
                ["Sliding Leg Curl", 3, "8-15", "bodyweight", "90-120"],
                ["Single-Leg Calf Raise", 3, "12-20 per side", "bodyweight", "90-120"]
            ]],
            3 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            4 => ["title" => "Upper B", "type" => "training", "exercises" => [
                ["Decline Push-up", 3, "8-12", "bodyweight", "120"],
                ["Bent-over Backpack Row", 3, "8-12", "backpack", "120"],
                ["Backpack Lateral Raise", 3, "12-20 per side", "backpack", "60-90"],
                ["Backpack Overhead Triceps Extension", 2, "10-15", "backpack", "75-90"]
            ]],
            5 => ["title" => "Lower B", "type" => "training", "exercises" => [
                ["Reverse Nordic", 3, "8-10", "bodyweight", "90"],
                ["Long-Lever Glute Bridge March", 3, "8 per side", "bodyweight", "60"],
                ["Single-Leg Hamstring Catch", 2, "4-5 per side", "bodyweight", "120"]
            ]],
            6 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            7 => ["title" => "Full Rest", "type" => "rest", "exercises" => []]
        ]
    ],
    "ppl" => [
        "name" => "Push / Pull / Legs (PPL)",
        "frequency" => "3 atau 6 kali per minggu",
        "muscle_frequency" => "Setiap kelompok otot 1-2 kali per minggu",
        "experience" => "Menengah - Mahir",
        "description" => "Template ini memakai versi 6 hari: Push, Pull, Legs, lalu diulang. Pastikan pemulihan dan intensitas sesuai kemampuan.",
        "days" => [
            1 => ["title" => "Push A", "type" => "training", "exercises" => [
                ["Pike Push-up", 3, "8-12", "bodyweight", "120-180"],
                ["Diamond Push-up", 3, "8-12", "bodyweight", "120"],
                ["Backpack Overhead Triceps Extension", 3, "10-15", "backpack", "75-90"]
            ]],
            2 => ["title" => "Pull A", "type" => "training", "exercises" => [
                ["Pull-up", 4, "4-8", "bodyweight", "180"],
                ["Bent-over Backpack Row", 3, "8-12", "backpack", "120"],
                ["Backpack Curl", 3, "10-15", "backpack", "75-90"]
            ]],
            3 => ["title" => "Legs A", "type" => "training", "exercises" => [
                ["Bulgarian Split Squat", 3, "8-12 per side", "bodyweight", "120-180"],
                ["Sliding Leg Curl", 3, "8-15", "bodyweight", "90-120"],
                ["Single-Leg Calf Raise", 3, "12-20 per side", "bodyweight", "90-120"]
            ]],
            4 => ["title" => "Push B", "type" => "training", "exercises" => [
                ["Decline Push-up", 3, "8-12", "bodyweight", "120"],
                ["Backpack Lateral Raise", 3, "12-20 per side", "backpack", "60-90"],
                ["JM Press", 3, "8-12", "backpack", "90"]
            ]],
            5 => ["title" => "Pull B", "type" => "training", "exercises" => [
                ["Chin-up", 3, "4-8", "bodyweight", "180"],
                ["Leaning Backpack Lateral Raise", 3, "12-20 per side", "backpack", "60-90"],
                ["Backpack Curl", 3, "10-15", "backpack", "75-90"]
            ]],
            6 => ["title" => "Legs B", "type" => "training", "exercises" => [
                ["Reverse Nordic", 3, "8-10", "bodyweight", "90"],
                ["Long-Lever Glute Bridge March", 3, "8 per side", "bodyweight", "60"],
                ["Lateral Bound to Deep Position", 2, "4-5 per side", "bodyweight", "120"]
            ]],
            7 => ["title" => "Full Rest", "type" => "rest", "exercises" => []]
        ]
    ],
    "bro" => [
        "name" => "Bro Split (Body Part Split)",
        "frequency" => "5 kali per minggu",
        "muscle_frequency" => "Setiap kelompok otot 1 kali per minggu",
        "experience" => "Mahir / Bodybuilder",
        "description" => "Satu fokus bagian tubuh per hari. Gunakan volume dan beban yang sesuai pengalaman.",
        "days" => [
            1 => ["title" => "Chest", "type" => "training", "exercises" => [
                ["Diamond Push-up", 4, "8-12", "bodyweight", "120"],
                ["Decline Push-up", 4, "8-12", "bodyweight", "120"]
            ]],
            2 => ["title" => "Back", "type" => "training", "exercises" => [
                ["Pull-up", 4, "4-8", "bodyweight", "180"],
                ["Bent-over Backpack Row", 4, "8-12", "backpack", "120"]
            ]],
            3 => ["title" => "Shoulders", "type" => "training", "exercises" => [
                ["Pike Push-up", 3, "8-12", "bodyweight", "120-180"],
                ["Backpack Lateral Raise", 3, "12-20 per side", "backpack", "60-90"],
                ["Leaning Backpack Lateral Raise", 3, "12-20 per side", "backpack", "60-90"]
            ]],
            4 => ["title" => "Legs", "type" => "training", "exercises" => [
                ["Bulgarian Split Squat", 4, "8-12 per side", "bodyweight", "120-180"],
                ["Sliding Leg Curl", 4, "8-15", "bodyweight", "90-120"],
                ["Single-Leg Calf Raise", 3, "12-20 per side", "bodyweight", "90-120"]
            ]],
            5 => ["title" => "Arms", "type" => "training", "exercises" => [
                ["Backpack Curl", 3, "10-15", "backpack", "75-90"],
                ["Backpack Overhead Triceps Extension", 3, "10-15", "backpack", "75-90"],
                ["JM Press", 3, "8-12", "backpack", "90"]
            ]],
            6 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            7 => ["title" => "Full Rest", "type" => "rest", "exercises" => []]
        ]
    ],
    "huey_special_default" => [
        "name" => "The Huey Special (default)",
        "frequency" => "4 kali per minggu",
        "muscle_frequency" => "100% bodybuilding (athletic physique) · 0% football-oriented",
        "experience" => "Tipis-tipis",
        "description" => "Mirip seperti Upper/Lower Split, namun terdapat 1 sesi Full-Body.",
        "days" => [
            1 => ["title" => "Day 2 - Lower Body", "type" => "training", "exercises" => [
                ["Bulgarian Split Squat", 3, "8-12 per side", "bodyweight / backpack", "150"],
                ["Long-Lever Glute Bridge", 3, "10-15", "bodyweight / backpack", "90"],
                ["Reverse Nordic", 3, "8-12", "bodyweight", "90"],
                ["Single-Leg Calf Raise", 4, "12-20 per side", "bodyweight / backpack", "75"],
                ["Reverse Crunch", 3, "10-15", "bodyweight", "75"]
            ]],
            2 => ["title" => "Active Recovery", "type" => "active_recovery", "exercises" => []],
            3 => ["title" => "Day 3 - Upper Body", "type" => "training", "exercises" => [
                ["Leaning Backpack Lateral Raise", 3, "12-20 per side", "4kg backpack", "60-90"],
                ["Bent-over Backpack Row", 3, "10-15 per side", "4kg + 1 Campus pack", "90"],
                ["Chin-up", 3, "4-6", "bodyweight", "180"],
                ["Decline Push-up", 3, "8-15", "bodyweight", "120"],
                ["Backpack Curl", 3, "10-15 per side", "4kg backpack", "75-90"],
                ["JM Press", 2, "10-15", "TBD", "90"]
            ]],
            4 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            5 => ["title" => "Day 4 - Full Body", "type" => "training", "exercises" => [
                ["Backpack Squat", 4, "10-15", "backpack", "150"],
                ["Romanian Deadlift", 3, "10-15", "4kg dumbbell", "120"],
                ["Backpack Pullover", 3, "10-15", "backpack", "105"],
                ["DB Hammer Curl", 3, "10-15", "dumbbell", "90"],
                ["Backpack Overhead Triceps Extension", 3, "10-15", "backpack", "90"],
                ["Backpack Crunch", 3, "10-15", "backpack", "75"]
            ]],
            6 => ["title" => "Full Rest", "type" => "rest", "exercises" => []],
            7 => ["title" => "Day 1 - Upper Body", "type" => "training", "exercises" => [
                ["Pike Push-up", 3, "8-12", "bodyweight", "120-180"],
                ["Pull-up", 4, "4-6", "bodyweight", "180"],
                ["Diamond Push-up", 3, "8-12", "bodyweight", "120"],
                ["Backpack Lateral Raise", 3, "12-20 per side", "4kg backpack", "60-90"],
                ["Backpack Overhead Triceps Extension", 3, "10-15", "4kg backpack", "75-90"],
                ["Backpack Curl", 3, "10-15", "4kg backpack", "75-90"]
            ]]
        ]
    ],
    "huey_special_personal" => [
        "name" => "The Huey Special (hugo)",
        "frequency" => "4 sesi per minggu termasuk football",
        "muscle_frequency" => "Calisthenics + latihan football",
        "experience" => "Versi pribadi Huey",
        "description" => "Versi Huey yang sudah ada. Memilihnya hanya menyimpan preferensi; jadwal dan gerakan aktif tidak diubah.",
        "days" => []
    ]
];
