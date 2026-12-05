<?php
require_once "../config/connection.php";
require_once "../config/auth.php";
require_once "../config/apply-schedule-template.php";
$gymSplitTemplates = require "../config/schedule-templates.php";

header("Content-Type: application/json; charset=utf-8");

function authRespond($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function authInput()
{
    $input = json_decode(file_get_contents("php://input"), true);
    if (!is_array($input)) {
        authRespond(400, ["error" => "Data permintaan tidak valid."]);
    }
    return $input;
}

function authTemplateOptions($templates)
{
    unset($templates["huey_special_personal"]);
    foreach ($templates as &$template) {
        $template["days"] = array_map(static function ($weekday, $day) {
            return [
                "weekday" => (int) $weekday,
                "title" => $day["title"],
                "type" => $day["type"]
            ];
        }, array_keys($template["days"]), array_values($template["days"]));
    }
    unset($template);
    return $templates;
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    start_user_session();
    restore_remembered_session($koneksi);
    if (empty($_SESSION["user_id"])) {
        authRespond(200, ["authenticated" => false]);
    }
    $statement = mysqli_prepare(
        $koneksi,
        "SELECT display_name, username, goal, schedule_template, auth_version FROM users WHERE id = ?"
    );
    mysqli_stmt_bind_param($statement, "i", $_SESSION["user_id"]);
    mysqli_stmt_execute($statement);
    $user = mysqli_stmt_get_result($statement)->fetch_assoc();
    if (!$user || !isset($_SESSION["auth_version"]) ||
        (int) $_SESSION["auth_version"] !== (int) $user["auth_version"]) {
        clear_remember_cookie();
        $_SESSION = [];
        session_destroy();
        authRespond(200, ["authenticated" => false]);
    }
    unset($user["auth_version"]);
    $onboardingRequired = $user["schedule_template"] === "onboarding";
    unset($user["schedule_template"]);
    authRespond(200, [
        "authenticated" => true,
        "user" => $user,
        "onboardingRequired" => $onboardingRequired,
        "scheduleTemplates" => $onboardingRequired ? authTemplateOptions($gymSplitTemplates) : null
    ]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    authRespond(405, ["error" => "Gunakan metode POST."]);
}

$input = authInput();
$action = $input["action"] ?? "";
start_user_session();

if ($action === "logout") {
    revoke_remember_token($koneksi);
    clear_remember_cookie();
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    authRespond(200, ["message" => "Anda telah keluar."]);
}

if ($action === "reset_password") {
    $usernameInput = $input["username"] ?? "";
    $token = $input["token"] ?? "";
    $password = $input["password"] ?? "";
    $username = is_string($usernameInput) ? strtolower(trim($usernameInput)) : "";
    if (!preg_match('/^[a-z0-9_]{3,50}$/', $username) ||
        !is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token) ||
        !is_string($password) || strlen($password) < 10 || strlen($password) > 4096) {
        authRespond(422, ["error" => "Periksa nama pengguna, token reset, dan kata sandi baru (minimal 10 karakter)."]);
    }

    try {
        mysqli_begin_transaction($koneksi);
        $tokenHash = hash("sha256", $token);
        $statement = mysqli_prepare(
            $koneksi,
            "SELECT u.id FROM users u
             INNER JOIN password_reset_tokens t ON t.user_id = u.id
             WHERE u.username = ? AND t.token_hash = ? AND t.expires_at > UTC_TIMESTAMP()
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($statement, "ss", $username, $tokenHash);
        mysqli_stmt_execute($statement);
        $user = mysqli_stmt_get_result($statement)->fetch_assoc();
        if (!$user) {
            mysqli_rollback($koneksi);
            authRespond(400, ["error" => "Token reset tidak valid atau sudah kedaluwarsa."]);
        }

        $userId = (int) $user["id"];
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $update = mysqli_prepare(
            $koneksi,
            "UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?"
        );
        mysqli_stmt_bind_param($update, "si", $passwordHash, $userId);
        mysqli_stmt_execute($update);
        $deleteRememberTokens = mysqli_prepare($koneksi, "DELETE FROM remember_tokens WHERE user_id = ?");
        mysqli_stmt_bind_param($deleteRememberTokens, "i", $userId);
        mysqli_stmt_execute($deleteRememberTokens);
        $deleteResetTokens = mysqli_prepare($koneksi, "DELETE FROM password_reset_tokens WHERE user_id = ?");
        mysqli_stmt_bind_param($deleteResetTokens, "i", $userId);
        mysqli_stmt_execute($deleteResetTokens);
        mysqli_commit($koneksi);

        if ((int) ($_SESSION["user_id"] ?? 0) === $userId) {
            $_SESSION = [];
            session_destroy();
        }
        authRespond(200, ["message" => "Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru."]);
    } catch (Throwable $error) {
        mysqli_rollback($koneksi);
        error_log("Password reset failed: " . $error->getMessage());
        authRespond(500, ["error" => "Kata sandi gagal diperbarui. Silakan coba lagi."]);
    }
}

if ($action === "login") {
    $usernameInput = $input["username"] ?? "";
    $password = $input["password"] ?? "";
    $username = is_string($usernameInput) ? strtolower(trim($usernameInput)) : "";
    $password = is_string($password) ? $password : "";
    $statement = mysqli_prepare($koneksi, "SELECT id, display_name, username, password_hash, goal, auth_version FROM users WHERE username = ?");
    mysqli_stmt_bind_param($statement, "s", $username);
    mysqli_stmt_execute($statement);
    $user = mysqli_stmt_get_result($statement)->fetch_assoc();
    if (!$user || !password_verify($password, $user["password_hash"])) {
        authRespond(401, ["error" => "Nama pengguna atau kata sandi salah."]);
    }
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int) $user["id"];
    $_SESSION["auth_version"] = (int) $user["auth_version"];
    if (filter_var($input["remember"] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        revoke_remember_token($koneksi);
        issue_remember_token($koneksi, (int) $user["id"]);
    } else {
        revoke_remember_token($koneksi);
        clear_remember_cookie();
    }
    unset($user["password_hash"], $user["id"]);
    authRespond(200, ["message" => "Berhasil masuk.", "user" => $user]);
}

if ($action !== "register") {
    authRespond(422, ["error" => "Aksi autentikasi tidak valid."]);
}

$displayNameInput = $input["display_name"] ?? "";
$usernameInput = $input["username"] ?? "";
$goalInput = $input["goal"] ?? "Kebugaran dan konsistensi";
$displayName = is_string($displayNameInput) ? trim($displayNameInput) : "";
$username = is_string($usernameInput) ? strtolower(trim($usernameInput)) : "";
$password = $input["password"] ?? "";
$goal = is_string($goalInput) ? trim($goalInput) : "";
if (mb_strlen($displayName) < 2 || mb_strlen($displayName) > 100 ||
    !preg_match('/^[a-z0-9_]{3,50}$/', $username) ||
    !is_string($password) || strlen($password) < 10 || strlen($password) > 4096 ||
    $goal === "" || mb_strlen($goal) > 255) {
    authRespond(422, ["error" => "Periksa nama, nama pengguna (3-50 karakter: huruf, angka, _), tujuan, dan kata sandi (minimal 10 karakter)."]);
}

$registrationLockAcquired = false;
try {
    $lockResult = mysqli_fetch_assoc(mysqli_query(
        $koneksi,
        "SELECT GET_LOCK('workout_tracker_user_registration', 10) AS acquired"
    ));
    if ((int) $lockResult["acquired"] !== 1) {
        authRespond(503, ["error" => "Pendaftaran sedang sibuk. Coba lagi sebentar."]);
    }
    $registrationLockAcquired = true;
    mysqli_begin_transaction($koneksi);
    $userCount = (int) mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users"))["total"];
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $createUser = mysqli_prepare(
        $koneksi,
        "INSERT INTO users (display_name, username, password_hash, goal) VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($createUser, "ssss", $displayName, $username, $passwordHash, $goal);
    mysqli_stmt_execute($createUser);
    $userId = (int) mysqli_stmt_insert_id($createUser);

    if ($userCount === 0) {
        foreach (["weekly_schedule", "plan_days", "workout_logs", "exercise_audits",
            "exercise_baselines", "historical_session_audits"] as $table) {
            mysqli_query($koneksi, "UPDATE `$table` SET user_id = $userId WHERE user_id IS NULL");
        }
    } else {
        $markOnboarding = mysqli_prepare($koneksi, "UPDATE users SET schedule_template = 'onboarding' WHERE id = ?");
        mysqli_stmt_bind_param($markOnboarding, "i", $userId);
        mysqli_stmt_execute($markOnboarding);
    }

    mysqli_commit($koneksi);
    session_regenerate_id(true);
    $_SESSION["user_id"] = $userId;
    $_SESSION["auth_version"] = 0;
    mysqli_query($koneksi, "SELECT RELEASE_LOCK('workout_tracker_user_registration')");
    authRespond(201, [
        "message" => "Akun berhasil dibuat.",
        "user" => ["display_name" => $displayName, "username" => $username, "goal" => $goal],
        "onboardingRequired" => $userCount > 0,
        "scheduleTemplates" => $userCount > 0 ? authTemplateOptions($gymSplitTemplates) : null
    ]);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    if ($registrationLockAcquired) {
        mysqli_query($koneksi, "SELECT RELEASE_LOCK('workout_tracker_user_registration')");
    }
    if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
        authRespond(409, ["error" => "Nama pengguna sudah digunakan."]);
    }
    authRespond(500, ["error" => "Akun gagal dibuat. Periksa koneksi dan migrasi database."]);
}
