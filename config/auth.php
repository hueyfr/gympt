<?php

function start_user_session()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            "httponly" => true,
            "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
            "samesite" => "Lax"
        ]);
        session_start();
    }
}

function clear_remember_cookie()
{
    setcookie("workout_remember", "", [
        "expires" => time() - 3600,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax"
    ]);
}

function revoke_remember_token($connection)
{
    if (empty($_COOKIE["workout_remember"])) {
        return;
    }

    $parts = explode(":", $_COOKIE["workout_remember"]);
    if (count($parts) === 2 && preg_match('/^[a-f0-9]{32}$/', $parts[0])) {
        $statement = mysqli_prepare($connection, "DELETE FROM remember_tokens WHERE selector = ?");
        mysqli_stmt_bind_param($statement, "s", $parts[0]);
        mysqli_stmt_execute($statement);
    }
}

function issue_remember_token($connection, $userId)
{
    mysqli_query($connection, "DELETE FROM remember_tokens WHERE expires_at <= UTC_TIMESTAMP()");
    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $tokenHash = hash("sha256", $validator);
    $expiresAt = gmdate("Y-m-d H:i:s", time() + 30 * 24 * 60 * 60);
    $statement = mysqli_prepare(
        $connection,
        "INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($statement, "isss", $userId, $selector, $tokenHash, $expiresAt);
    mysqli_stmt_execute($statement);
    setcookie("workout_remember", $selector . ":" . $validator, [
        "expires" => time() + 30 * 24 * 60 * 60,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax"
    ]);
}

function restore_remembered_session($connection)
{
    if (!empty($_SESSION["user_id"]) || empty($_COOKIE["workout_remember"])) {
        return;
    }

    $parts = explode(":", $_COOKIE["workout_remember"]);
    if (count($parts) !== 2 || !preg_match('/^[a-f0-9]{32}$/', $parts[0]) ||
        !preg_match('/^[a-f0-9]{64}$/', $parts[1])) {
        clear_remember_cookie();
        return;
    }

    [$selector, $validator] = $parts;
    $statement = mysqli_prepare(
        $connection,
        "SELECT t.id, t.user_id, t.token_hash, u.auth_version
         FROM remember_tokens t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.selector = ? AND t.expires_at > UTC_TIMESTAMP()"
    );
    mysqli_stmt_bind_param($statement, "s", $selector);
    mysqli_stmt_execute($statement);
    $token = mysqli_stmt_get_result($statement)->fetch_assoc();
    if (!$token || !hash_equals($token["token_hash"], hash("sha256", $validator))) {
        $delete = mysqli_prepare($connection, "DELETE FROM remember_tokens WHERE selector = ?");
        mysqli_stmt_bind_param($delete, "s", $selector);
        mysqli_stmt_execute($delete);
        clear_remember_cookie();
        return;
    }

    $delete = mysqli_prepare($connection, "DELETE FROM remember_tokens WHERE id = ?");
    mysqli_stmt_bind_param($delete, "i", $token["id"]);
    mysqli_stmt_execute($delete);
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int) $token["user_id"];
    $_SESSION["auth_version"] = (int) $token["auth_version"];
    issue_remember_token($connection, (int) $token["user_id"]);
}

function require_user_id()
{
    start_user_session();
    require_once __DIR__ . "/connection.php";
    global $koneksi;
    restore_remembered_session($koneksi);
    $userId = filter_var($_SESSION["user_id"] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId === null || $userId < 1) {
        http_response_code(401);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Silakan masuk untuk melanjutkan."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $statement = mysqli_prepare($koneksi, "SELECT auth_version FROM users WHERE id = ?");
    mysqli_stmt_bind_param($statement, "i", $userId);
    mysqli_stmt_execute($statement);
    $user = mysqli_stmt_get_result($statement)->fetch_assoc();
    if (!$user || !isset($_SESSION["auth_version"]) ||
        (int) $_SESSION["auth_version"] !== (int) $user["auth_version"]) {
        clear_remember_cookie();
        $_SESSION = [];
        session_destroy();
        http_response_code(401);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Sesi berakhir. Silakan masuk kembali."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    return $userId;
}
