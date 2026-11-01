<?php
session_start();
include 'config.php';
include 'resource/ui.php';
require_once 'resource/otp.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $conn->prepare("SELECT username FROM users WHERE email = ? AND email_verified = 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        // Same response whether or not the account exists, so emails can't be probed.
        if ($user) {
            $sent = otp_send($conn, $email, 'reset', $user['username']);
            if (!$sent['ok'] && otp_cooldown($conn, $email, 'reset') === 0) {
                $error = $sent['error'];
            }
        }
        if (!$error) {
            $_SESSION['reset_email'] = $email;
            flash('success', "If an account exists for $email, a reset code is on its way.");
            header("Location: reset.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Forgot password'); ?>
</head>

<body>
    <div class="grid min-h-screen lg:grid-cols-2">
        <?php ui_auth_aside('Forgot your password?', 'No worries. We\'ll email you a code so you can choose a new one.'); ?>

        <main class="flex items-center justify-center px-4 py-12 sm:px-6">
            <div class="reveal w-full max-w-sm">
                <div class="mb-8 lg:hidden"><?php ui_logo('index.php'); ?></div>
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-accent-100 text-accent-600 animate-float"><?= icon('key', 'h-7 w-7') ?></span>
                <h1 class="mt-6 text-3xl font-extrabold">Reset password</h1>
                <p class="mt-2 text-slate-500">Enter the email you signed up with and we'll send you a 6-digit code.</p>

                <div class="mt-8">
                    <?php if ($error) ui_alert($error); ?>
                    <form method="POST" class="space-y-5">
                        <div>
                            <label for="email" class="label">Email address</label>
                            <input type="email" id="email" name="email" required autocomplete="email" placeholder="you@example.com" class="field" autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary w-full py-3">Send reset code <?= icon('send', 'h-4 w-4') ?></button>
                    </form>
                    <p class="mt-8 text-center text-sm text-slate-500">
                        Remembered it? <a href="signin.php" class="font-semibold text-brand-600 hover:text-brand-700">Back to sign in</a>
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>

</html>
