<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

if ($argc !== 2 || !preg_match('/^[a-z0-9_]{3,50}$/', strtolower($argv[1]))) {
    fwrite(STDERR, "Usage: php tools/issue-password-reset-token.php <username>\n");
    exit(1);
}

require_once __DIR__ . "/../config/connection.php";

$username = strtolower($argv[1]);
$statement = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ?");
mysqli_stmt_bind_param($statement, "s", $username);
mysqli_stmt_execute($statement);
$user = mysqli_stmt_get_result($statement)->fetch_assoc();
if (!$user) {
    fwrite(STDERR, "User not found.\n");
    exit(1);
}

$token = bin2hex(random_bytes(32));
$tokenHash = hash("sha256", $token);
$userId = (int) $user["id"];
$expiresAt = gmdate("Y-m-d H:i:s", time() + 30 * 60);

mysqli_begin_transaction($koneksi);
try {
    $delete = mysqli_prepare(
        $koneksi,
        "DELETE FROM password_reset_tokens WHERE user_id = ? OR expires_at <= UTC_TIMESTAMP()"
    );
    mysqli_stmt_bind_param($delete, "i", $userId);
    mysqli_stmt_execute($delete);

    $insert = mysqli_prepare(
        $koneksi,
        "INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)"
    );
    mysqli_stmt_bind_param($insert, "iss", $userId, $tokenHash, $expiresAt);
    mysqli_stmt_execute($insert);
    mysqli_commit($koneksi);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    fwrite(STDERR, "Could not issue reset token: " . $error->getMessage() . "\n");
    exit(1);
}

fwrite(STDOUT, "Reset token for {$username} (valid for 30 minutes, one use):\n{$token}\n");
