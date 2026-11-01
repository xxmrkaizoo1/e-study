<?php
session_start();
include 'config.php';
include 'resource/ui.php';
require_once 'resource/otp.php';

$email = $_SESSION['reset_email'] ?? null;
if (!$email) {
    header("Location: forgot.php");
    exit();
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'resend') {
        $stmt = $conn->prepare("SELECT username FROM users WHERE email = ? AND email_verified = 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $sent = $user ? otp_send($conn, $email, 'reset', $user['username']) : ['ok' => true];
        flash($sent['ok'] ? 'success' : 'error', $sent['ok'] ? 'A new code is on its way!' : $sent['error']);
        header("Location: reset.php");
        exit();
    }

    $password = $_POST['password'] ?? '';
    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== ($_POST['confirm_password'] ?? '')) {
        $error = 'Passwords do not match.';
    } else {
        $result = otp_check($conn, $email, 'reset', trim($_POST['code'] ?? ''));
        if ($result === true) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->bind_param('ss', $hash, $email);
            $stmt->execute();
            unset($_SESSION['reset_email']);
            header("Location: signin.php?reset=1&email=" . urlencode($email));
            exit();
        }
        $error = $result;
    }
}

$flash = take_flash();
$wait = otp_cooldown($conn, $email, 'reset');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Choose a new password'); ?>
</head>

<body>
    <div class="grid min-h-screen lg:grid-cols-2">
        <?php ui_auth_aside('Almost there 🔐', 'Enter the code from your email and pick a strong new password.'); ?>

        <main class="flex items-center justify-center px-4 py-12 sm:px-6">
            <div class="reveal w-full max-w-sm">
                <div class="mb-8 lg:hidden"><?php ui_logo('index.php'); ?></div>
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 animate-float"><?= icon('lock', 'h-7 w-7') ?></span>
                <h1 class="mt-6 text-3xl font-extrabold">New password</h1>
                <p class="mt-2 text-slate-500">Code sent to <span class="font-semibold text-slate-800"><?= htmlspecialchars($email) ?></span></p>

                <div class="mt-8">
                    <?php if ($error) ui_alert($error); ?>
                    <?php if (!$error && $flash) ui_alert($flash['message'], $flash['type']); ?>
                    <?php if (!mail_is_configured()) ui_alert('Dev mode: email is not set up yet, so the code was written to storage/mail.log.', 'info'); ?>

                    <form method="POST" class="space-y-5">
                        <div>
                            <span class="label">6-digit code</span>
                            <div class="<?= $error ? 'shake' : '' ?>"><?php ui_otp_input(false); ?></div>
                        </div>
                        <div>
                            <label for="password" class="label">New password</label>
                            <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password" placeholder="At least 6 characters" class="field">
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div id="strength" class="h-full w-0 rounded-full transition-all duration-500"></div></div>
                        </div>
                        <div>
                            <label for="confirm_password" class="label">Confirm password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="••••••••" class="field">
                        </div>
                        <button type="submit" class="btn btn-primary w-full py-3">Update password <?= icon('check', 'h-4 w-4') ?></button>
                        <p class="text-center text-sm text-slate-500">Didn't get it? <?php ui_resend_button($wait); ?></p>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        const pw = document.getElementById('password'), bar = document.getElementById('strength');
        pw.addEventListener('input', () => {
            const v = pw.value;
            const score = [v.length >= 6, v.length >= 10, /[A-Z]/.test(v) && /[a-z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
            bar.style.width = (v ? Math.max(score, 1) * 20 : 0) + '%';
            bar.className = 'h-full rounded-full transition-all duration-500 ' + (score <= 2 ? 'bg-rose-500' : score <= 3 ? 'bg-accent-400' : 'bg-emerald-500');
        });
    </script>
</body>

</html>
