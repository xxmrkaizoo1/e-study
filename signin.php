<?php
include 'resource/ui.php';

$errors = [
    'invalid' => 'Incorrect email or password. Please try again.',
];
$error = $errors[$_GET['error'] ?? ''] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Sign in'); ?>
</head>

<body>
    <div class="grid min-h-screen lg:grid-cols-2">
        <?php ui_auth_aside('Welcome back 👋', 'Pick up right where you left off with your classmates and courses.'); ?>

        <main class="flex items-center justify-center px-4 py-12 sm:px-6">
            <div class="reveal w-full max-w-sm">
                <div class="mb-8 lg:hidden"><?php ui_logo('index.php'); ?></div>
                <h1 class="text-3xl font-extrabold">Sign in</h1>
                <p class="mt-2 text-slate-500">Enter your credentials to access your account.</p>

                <div class="mt-8">
                    <?php if ($error) ui_alert($error); ?>
                    <?php if (isset($_GET['verified'])) ui_alert('Email verified! 🎉 You can sign in now.', 'success'); ?>
                    <?php if (isset($_GET['reset'])) ui_alert('Password updated. Sign in with your new password.', 'success'); ?>

                    <form method="POST" action="signinAction.php" class="space-y-5">
                        <div>
                            <label for="email" class="label">Email address</label>
                            <input type="email" id="email" name="email" required autocomplete="email" placeholder="you@example.com" class="field"
                                value="<?= htmlspecialchars($_GET['email'] ?? '') ?>">
                        </div>
                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password" class="label">Password</label>
                                <a href="forgot.php" class="mb-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">Forgot password?</a>
                            </div>
                            <div class="relative">
                                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="field pr-12">
                                <button type="button" data-toggle="password" class="absolute inset-y-0 right-0 grid w-12 place-items-center text-slate-400 hover:text-slate-600" aria-label="Show password">
                                    <?= icon('eye', 'h-5 w-5') ?>
                                </button>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Remember me
                        </label>
                        <button type="submit" class="btn btn-primary w-full py-3">Sign in <?= icon('arrow-right', 'h-4 w-4') ?></button>
                    </form>

                    <p class="mt-8 text-center text-sm text-slate-500">
                        Don't have an account? <a href="signup.php" class="font-semibold text-brand-600 hover:text-brand-700">Create one</a>
                    </p>
                    <p class="mt-2 text-center text-sm text-slate-500">
                        Lecturer? <a href="admin.php" class="font-semibold text-brand-600 hover:text-brand-700">Admin sign in</a>
                    </p>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.querySelectorAll('[data-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.toggle);
                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
</body>

</html>
