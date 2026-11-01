<?php
// Email one-time passwords for signup verification and password reset.
// Codes are stored hashed, expire, are rate-limited and allow few attempts.

require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/auth.php';

const OTP_TTL_MINUTES = 10;
const OTP_COOLDOWN_SECONDS = 60;
const OTP_MAX_ATTEMPTS = 5;

// Seconds until a new code may be sent for this email/purpose (0 = now).
function otp_cooldown($conn, $email, $purpose)
{
    $stmt = $conn->prepare("SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM otp_codes
                            WHERE email = ? AND purpose = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param('ss', $email, $purpose);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    return $row ? max(0, OTP_COOLDOWN_SECONDS - (int) $row[0]) : 0;
}

// Returns ['ok' => bool, 'dev' => bool, 'error' => string|null]
function otp_send($conn, $email, $purpose, $name)
{
    $wait = otp_cooldown($conn, $email, $purpose);
    if ($wait > 0) {
        return ['ok' => false, 'dev' => false, 'error' => "Please wait {$wait}s before requesting a new code."];
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($code, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("DELETE FROM otp_codes WHERE email = ? AND purpose = ?");
    $stmt->bind_param('ss', $email, $purpose);
    $stmt->execute();

    $ttl = OTP_TTL_MINUTES;
    $stmt = $conn->prepare("INSERT INTO otp_codes (email, purpose, code_hash, expires_at)
                            VALUES (?, ?, ?, NOW() + INTERVAL {$ttl} MINUTE)");
    $stmt->bind_param('sss', $email, $purpose, $hash);
    $stmt->execute();

    if ($purpose === 'verify') {
        $subject = "Your E-Belajar verification code: $code";
        $intro = 'Welcome to E-Belajar! Use the code below to verify your email address and activate your account.';
    } else {
        $subject = "Your E-Belajar password reset code: $code";
        $intro = 'We received a request to reset your password. Use the code below to choose a new one.';
    }
    $text = "Hi $name,\n\n$intro\n\nYour code: $code\n\nIt expires in $ttl minutes.";

    return send_mail($email, $name, $subject, otp_email_html($name, $code, $intro, $ttl), $text);
}

// Returns true on success, or an error message.
function otp_check($conn, $email, $purpose, $code)
{
    $stmt = $conn->prepare("SELECT id, code_hash, attempts, expires_at > NOW() AS valid FROM otp_codes
                            WHERE email = ? AND purpose = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param('ss', $email, $purpose);
    $stmt->execute();
    $otp = $stmt->get_result()->fetch_assoc();

    if (!$otp) return 'No code found. Please request a new one.';
    if (!$otp['valid']) return 'This code has expired. Please request a new one.';
    if ($otp['attempts'] >= OTP_MAX_ATTEMPTS) return 'Too many wrong attempts. Please request a new code.';

    if (!password_verify($code, $otp['code_hash'])) {
        $stmt = $conn->prepare("UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?");
        $stmt->bind_param('i', $otp['id']);
        $stmt->execute();
        $left = OTP_MAX_ATTEMPTS - $otp['attempts'] - 1;
        return $left > 0 ? "Incorrect code. {$left} attempt" . ($left === 1 ? '' : 's') . ' left.' : 'Too many wrong attempts. Please request a new code.';
    }

    $stmt = $conn->prepare("DELETE FROM otp_codes WHERE email = ? AND purpose = ?");
    $stmt->bind_param('ss', $email, $purpose);
    $stmt->execute();
    return true;
}
