<?php
include 'resource/ui.php';

$errors = [
    'match' => 'Passwords do not match.',
    'short' => 'Password must be at least 6 characters.',
    'invalid_email' => 'Please enter a valid email address.',
    'username' => 'That username is already taken.',
    'email' => 'That email is already registered.',
    'server' => 'Something went wrong. Please try again.',
];
$error = $errors[$_GET['error'] ?? ''] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Create account'); ?>
</head>

<body>
    <div class="grid min-h-screen lg:grid-cols-2">
        <?php ui_auth_aside('Start learning together', 'Create your free account and join your course community in seconds.'); ?>

        <main class="flex items-center justify-center px-4 py-12 sm:px-6">
            <div class="reveal w-full max-w-sm">
                <div class="mb-8 lg:hidden"><?php ui_logo('index.php'); ?></div>
                <h1 class="text-3xl font-extrabold">Create account</h1>
                <p class="mt-2 text-slate-500">It only takes a minute. We'll email you a code to verify your address.</p>

                <div class="mt-8">
                    <?php if ($error) ui_alert($error); ?>

                    <form action="signupAction.php" method="POST" class="space-y-5">
                        <div>
                            <label for="username" class="label">Name</label>
                            <input type="text" id="username" name="username" required placeholder="Your name" class="field">
                        </div>
                        <div>
                            <label for="email" class="label">Email address</label>
                            <input type="email" id="email" name="email" required autocomplete="email" placeholder="you@example.com" class="field">
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="password" class="label">Password</label>
                                <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password" placeholder="••••••••" class="field">
                            </div>
                            <div>
                                <label for="confirm_password" class="label">Confirm</label>
                                <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="••••••••" class="field">
                            </div>
                        </div>
                        <label class="flex items-start gap-2 text-sm text-slate-600">
                            <input type="checkbox" required class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            I accept all terms &amp; conditions
                        </label>
                        <button type="submit" class="btn btn-primary w-full py-3">Register now <?= icon('arrow-right', 'h-4 w-4') ?></button>
                    </form>

                    <p class="mt-8 text-center text-sm text-slate-500">
                        Already have an account? <a href="signin.php" class="font-semibold text-brand-600 hover:text-brand-700">Sign in</a>
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>

</html>
