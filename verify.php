<?php
session_start();
include 'config.php';
include 'resource/ui.php';
require_once 'resource/otp.php';

$email = $_SESSION['otp_email'] ?? null;
if (!$email) {
    header("Location: signup.php");
    exit();
}

$stmt = $conn->prepare("SELECT username, email_verified FROM users WHERE email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user || $user['email_verified']) {
    unset($_SESSION['otp_email']);
    header("Location: signin.php");
    exit();
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'resend') {
        $sent = otp_send($conn, $email, 'verify', $user['username']);
        flash($sent['ok'] ? 'success' : 'error', $sent['ok'] ? 'A new code is on its way!' : $sent['error']);
        header("Location: verify.php");
        exit();
    }

    $result = otp_check($conn, $email, 'verify', trim($_POST['code'] ?? ''));
    if ($result === true) {
        $stmt = $conn->prepare("UPDATE users SET email_verified = 1 WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        unset($_SESSION['otp_email']);
        header("Location: signin.php?verified=1&email=" . urlencode($email));
        exit();
    }
    $error = $result;
}

$flash = take_flash();
$wait = otp_cooldown($conn, $email, 'verify');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Verify email'); ?>
</head>

<body>
    <div class="grid min-h-screen lg:grid-cols-2">
        <?php ui_auth_aside('One last step ✉️', 'Verify your email so we know it\'s really you. It keeps your account safe.'); ?>

        <main class="flex items-center justify-center px-4 py-12 sm:px-6">
            <div class="reveal w-full max-w-sm">
                <div class="mb-8 lg:hidden"><?php ui_logo('index.php'); ?></div>
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 animate-float"><?= icon('mail', 'h-7 w-7') ?></span>
                <h1 class="mt-6 text-3xl font-extrabold">Check your email</h1>
                <p class="mt-2 text-slate-500">Enter the 6-digit code we sent to<br><span class="font-semibold text-slate-800"><?= htmlspecialchars($email) ?></span></p>

                <div class="mt-8">
                    <?php if ($error) ui_alert($error); ?>
                    <?php if (!$error && $flash) ui_alert($flash['message'], $flash['type']); ?>
                    <?php if (!mail_is_configured()) ui_alert('Dev mode: email is not set up yet, so the code was written to storage/mail.log. Fill in mail_config.php to send real emails.', 'info'); ?>

                    <form method="POST" class="space-y-6" id="otpForm">
                        <div class="<?= $error ? 'shake' : '' ?>"><?php ui_otp_input(); ?></div>
                        <button type="submit" class="btn btn-primary w-full py-3">Verify email <?= icon('check', 'h-4 w-4') ?></button>
                        <p class="text-center text-sm text-slate-500">Didn't get it? Check spam, or <?php ui_resend_button($wait); ?></p>
                    </form>

                    <p class="mt-8 text-center text-sm text-slate-500">
                        Wrong email? <a href="signup.php" class="font-semibold text-brand-600 hover:text-brand-700">Sign up again</a>
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>

</html>
