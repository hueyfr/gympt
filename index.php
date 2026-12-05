<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5ef">
    <title>Weekform | Workout Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=password-visibility-v1">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>
    <script src="assets/js/app.js?v=password-visibility-v1" defer></script>
</head>
<body>
    <section class="auth-screen" id="auth-screen" hidden>
        <div class="auth-card">
            <a class="brand" href="#" aria-label="GymPT"><span>GymPT<span class="brand-period">.</span></span></a>
            <p class="eyebrow">RUANG LATIHAN PRIBADI</p>
            <h1 id="auth-heading">Selamat datang<span class="heading-dot">.</span></h1>
            <p class="auth-description">Masuk untuk melihat jadwal dan riwayat latihan milikmu.</p>
            <form id="login-form" class="auth-form">
                <label class="input-label">Nama pengguna<input name="username" required autocomplete="username" maxlength="50"></label>
                <label class="input-label">Kata sandi<span class="password-input-wrap"><input name="password" type="password" required autocomplete="current-password"><button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg></button></span></label>
                <label class="remember-row"><input name="remember" type="checkbox" value="1"><span>Remember Me</span></label>
                <button class="button button-dark" type="submit">Masuk <span aria-hidden="true">→</span></button>
            </form>
            <button class="auth-toggle" id="forgot-toggle" type="button">Lupa kata sandi?</button>
            <form id="register-form" class="auth-form" hidden>
                <label class="input-label">Nama tampilan<input name="display_name" required minlength="2" maxlength="100" autocomplete="name"></label>
                <label class="input-label">Nama pengguna<input name="username" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+" autocomplete="username"></label>
                <label class="input-label">Tujuan latihan<input name="goal" required maxlength="255" value="Kebugaran dan konsistensi"></label>
                <label class="input-label">Kata sandi<span class="password-input-wrap"><input name="password" type="password" required minlength="10" autocomplete="new-password"><button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg></button></span></label>
                <button class="button button-dark" type="submit">Buat akun <span aria-hidden="true">→</span></button>
            </form>
            <form id="forgot-form" class="auth-form" hidden>
                <label class="input-label">Nama pengguna<input name="username" required autocomplete="username" maxlength="50"></label>
                <label class="input-label">Token reset dari admin<input name="token" type="text" required minlength="64" maxlength="64" pattern="[a-f0-9]{64}" autocomplete="one-time-code" spellcheck="false"></label>
                <label class="input-label">Kata sandi baru<span class="password-input-wrap"><input name="password" type="password" required minlength="10" maxlength="4096" autocomplete="new-password"><button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg></button></span></label>
                <p class="auth-reset-help">Minta token reset kepada admin. Token berlaku 30 menit dan hanya dapat digunakan sekali.</p>
                <button class="button button-dark" type="submit">Simpan kata sandi baru <span aria-hidden="true">→</span></button>
            </form>
            <p class="form-feedback" id="auth-message" role="status"></p>
            <button class="auth-toggle" id="auth-toggle" type="button">Belum punya akun? Daftar</button>
            <button class="auth-toggle" id="reset-back" type="button" hidden>Kembali ke masuk</button>
        </div>
    </section>
    <section class="onboarding-screen" id="onboarding-screen" hidden aria-labelledby="onboarding-heading">
        <div class="onboarding-content">
            <a class="brand" href="#" aria-label="GymPT"><span>GymPT<span class="brand-period">.</span></span></a>
            <p class="eyebrow">MULAI DENGAN RENCANA YANG COCOK</p>
            <h1 id="onboarding-heading">Bagaimana pekan Anda akan berjalan?</h1>
            <p class="onboarding-intro">Pilih pola latihan yang paling sesuai. Jadwal bisa Anda sesuaikan lagi kapan saja.</p>
            <form id="onboarding-form">
                <fieldset class="onboarding-options" id="onboarding-options">
                    <legend class="visually-hidden">Pilih template latihan</legend>
                </fieldset>
                <p class="form-feedback" id="onboarding-message" role="status"></p>
                <button class="button button-dark onboarding-submit" type="submit" disabled>Mulai dengan template ini <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
    <div class="app-shell" hidden>
        <header class="topbar">
            <a class="brand" href="#pekan" aria-label="Weekform, ke pekan ini">
                <span>GymPT<span class="brand-period">.</span></span>
            </a>
            <div class="account-controls"><span id="account-name"></span><button class="account-logout" id="logout-button" type="button">Keluar</button></div>
            <div class="topbar-date" id="today-label">Workout tracker</div>
            <button class="today-button" id="go-today" type="button">Hari ini <span aria-hidden="true">↗</span></button>
        </header>

        <nav class="main-nav" aria-label="Navigasi utama" role="tablist">
            <button class="nav-tab is-active" type="button" role="tab" aria-selected="true" aria-controls="view-week" data-view="week">Pekan ini</button>
            <button class="nav-tab" type="button" role="tab" aria-selected="false" aria-controls="view-schedule" data-view="schedule">Jadwal</button>
            <button class="nav-tab" type="button" role="tab" aria-selected="false" aria-controls="view-stats" data-view="stats">Statistik</button>
            <button class="nav-tab" type="button" role="tab" aria-selected="false" aria-controls="view-habit" data-view="habit">Habit</button>
        </nav>

        <main>
            <section class="view is-visible" id="view-week" role="tabpanel" aria-labelledby="week-heading">
                <div class="page-heading">
                    <div><p class="eyebrow" id="week-range">RENCANA MINGGUAN</p><h1 id="week-heading">Pekan ini<span class="heading-dot">.</span></h1><p class="goal-line" id="program-goal">Athletic physique</p></div>
                    <div class="week-total"><span class="metric-label">TOTAL VOLUME</span><strong id="weekly-volume">—</strong><span>total repetisi</span></div>
                </div>
                <div class="week-layout">
                    <section class="week-panel" aria-label="Jadwal workout pekan ini">
                        <div class="section-title"><div><span class="eyebrow">RENCANA</span><h2>Jadwal sesi</h2></div><span class="live-note"><i></i> Pekan berjalan</span></div>
                        <div class="week-grid" id="weekly-grid" aria-live="polite"><p class="loading-copy">Memuat jadwal...</p></div>
                    </section>
                    <aside class="session-panel" id="session-detail" aria-live="polite">
                        <div class="empty-session"><span class="empty-mark">01—07</span><h2>Pilih hari</h2><p>Pilih sesi pada pekan ini untuk melihat gerakan, target, dan catatan latihan.</p></div>
                    </aside>
                </div>
            </section>

            <section class="view" id="view-schedule" role="tabpanel" aria-labelledby="schedule-heading" hidden>
                <div class="page-heading"><div><p class="eyebrow">POLA & PENYESUAIAN</p><h1 id="schedule-heading">Jadwal<span class="heading-dot">.</span></h1></div></div>
                <div class="schedule-layout">
                    <section class="content-panel">
                        <div class="section-title"><div><span class="eyebrow">DEFAULT PEKANAN</span><h2>Ritme latihan</h2></div></div>
                        <form id="schedule-template-form" class="schedule-template-form">
                            <label class="input-label" for="schedule-template-select">Pilih template</label>
                            <div class="schedule-template-controls">
                                <select id="schedule-template-select" name="template" required></select>
                                <button class="button button-dark" type="submit">Gunakan template</button>
                            </div>
                            <div id="schedule-template-summary" class="schedule-template-summary" aria-live="polite"></div>
                            <p class="form-feedback" id="schedule-template-message" role="status"></p>
                        </form>
                        <div id="schedule-list" class="schedule-list"><p class="loading-copy">Memuat jadwal...</p></div>
                    </section>
                    <section class="content-panel adjustment-panel"><span class="eyebrow">ADA PERUBAHAN RENCANA?</span><h2>Atur ulang pekan</h2><p>Susun sesi untuk Minggu sampai Sabtu. Seret sesi antarhari atau gunakan tombol panah; hari yang sudah berlalu atau tercatat tetap aman.</p><div id="upcoming-sessions" class="upcoming-session-list" role="list" aria-label="Jadwal sesi Minggu sampai Sabtu"></div><div class="upcoming-session-actions"><button class="button button-dark" id="apply-upcoming-sessions" type="button" disabled>Terapkan</button><button class="button button-secondary" id="cancel-upcoming-sessions" type="button" disabled>Batal</button></div><p class="form-feedback" id="schedule-message" role="status"></p></section>
                </div>
                <section class="content-panel schedule-categories-panel">
                    <div class="section-title"><div><span class="eyebrow">KATEGORI JADWAL</span><h2>Jenis sesi tiap hari</h2></div></div>
                    <div id="schedule-categories" class="schedule-category-list"></div>
                </section>
                <section class="program-info">
                    <div><span class="eyebrow">PROGRAM M6</span><h2>Perlengkapan</h2><p id="equipment-list">bodyweight · 2kg dumbbells · backpack</p></div>
                    <div><span class="eyebrow">PROGRESI</span><h2>Panduan latihan</h2><ul id="progression-rules" class="rules-list"></ul></div>
                </section>
            </section>

            <section class="view" id="view-stats" role="tabpanel" aria-labelledby="stats-heading" hidden>
                <div class="page-heading"><div><p class="eyebrow">BEBAN & KONSISTENSI</p><h1 id="stats-heading">Statistik<span class="heading-dot">.</span></h1></div><div class="period-control"><span>Periode</span><strong>Pekan ini</strong></div></div>
                <div class="stats-grid">
                    <section class="chart-panel muscle-group-panel"><div class="section-title"><div><span class="eyebrow">PEKAN INI</span><h2>Volume berdasarkan muscle group</h2></div><span class="chart-unit">TOTAL REPETISI</span></div><div class="chart-wrap muscle-group-chart-wrap"><canvas id="muscle-group-chart" aria-label="Diagram volume langsung dan tidak langsung untuk sembilan muscle group" role="img"></canvas></div><p class="chart-caption">Direct adalah otot fokus utama; including indirect adalah otot sekunder. Batang disusun bertumpuk.</p></section>
                    <section class="chart-panel exercise-chart-panel"><div class="section-title"><div><span class="eyebrow">PERBANDINGAN PEKAN</span><h2>Upper & lower</h2></div><span class="chart-unit">TOTAL REPETISI TERCATAT</span></div><div class="chart-wrap chart-wrap-short"><canvas id="weekly-compare-chart" aria-label="Grafik perbandingan volume upper dan lower antar pekan" role="img"></canvas></div><p class="chart-caption">Berdasarkan audit dan workout yang tercatat; pekan tanpa angka audit ditampilkan sebagai kosong.</p></section>
                    <section class="chart-panel exercise-chart-panel"><div class="section-title"><div><div><span class="eyebrow">PROGRESI GERAKAN</span><h2>Bandingkan sesi latihan</h2></div><label class="select-wrap"><span class="visually-hidden">Pilih gerakan</span><select id="exercise-select"><option value="">Pilih gerakan</option></select></label></div></div><div class="chart-wrap chart-wrap-short"><canvas id="exercise-chart" aria-label="Grafik garis total repetisi dan beban pada setiap sesi latihan" role="img"></canvas></div><p class="chart-caption" id="exercise-chart-caption">Pilih gerakan untuk melihat progres per sesi.</p><div id="exercise-history" class="exercise-history" aria-live="polite"></div></section>
                </div>
            </section>

            <section class="view" id="view-habit" role="tabpanel" aria-labelledby="habit-heading" hidden>
                <div class="page-heading"><div><p class="eyebrow">KEBIASAAN LATIHAN</p><h1 id="habit-heading">Habit<span class="heading-dot">.</span></h1></div><div class="habit-legend"><span><i class="legend-done"></i> Selesai</span><span><i class="legend-rest"></i> Recovery</span><span><i class="legend-skip"></i> Skip</span><span><i class="legend-unknown"></i> Tidak tercatat</span></div></div>
                <section class="content-panel habit-panel"><div class="section-title"><div><span class="eyebrow" id="habit-month">KALENDER</span><h2>Jejak latihan</h2></div><div class="calendar-nav"><button type="button" id="calendar-prev" aria-label="Bulan sebelumnya">←</button><button type="button" id="calendar-next" aria-label="Bulan berikutnya">→</button></div></div><div class="calendar-grid" id="habit-calendar" aria-live="polite"></div><p class="calendar-note">Pilih tanggal hari ini yang belum memiliki workout untuk menandainya sebagai recovery/rest.</p></section>
            </section>
        </main>

        <footer class="page-footer"><span>GYMPT / TRAIN WITH INTENTION</span><span id="footer-week">—</span></footer>
    </div>
</body>
</html>