<?php
include 'resource/ui.php';
$error = isset($_GET['error']) ? 'Incorrect admin email or password.' : null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Admin sign in'); ?>
</head>

<body>
    <div class="grid min-h-screen lg:grid-cols-2">
        <?php ui_auth_aside('Admin console', 'Manage course groups, moderate posts and keep your classes running smoothly.'); ?>

        <main class="flex items-center justify-center px-4 py-12 sm:px-6">
            <div class="reveal w-full max-w-sm">
                <div class="mb-8 lg:hidden"><?php ui_logo('index.php'); ?></div>
                <span class="badge bg-accent-100 text-accent-700"><?= icon('shield', 'h-3.5 w-3.5') ?> Admin area</span>
                <h1 class="mt-3 text-3xl font-extrabold">Admin sign in</h1>
                <p class="mt-2 text-slate-500">For lecturers and administrators only.</p>

                <div class="mt-8">
                    <?php if ($error) ui_alert($error); ?>

                    <form action="adminAction.php" method="POST" class="space-y-5">
                        <div>
                            <label for="email" class="label">Admin email</label>
                            <input type="email" id="email" name="email" required autocomplete="username" placeholder="admin@estudy.com" class="field">
                        </div>
                        <div>
                            <label for="password" class="label">Password</label>
                            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="field">
                        </div>
                        <button type="submit" class="btn btn-primary w-full py-3">Log in <?= icon('arrow-right', 'h-4 w-4') ?></button>
                    </form>

                    <p class="mt-8 text-center text-sm text-slate-500">
                        Not an admin? <a href="signin.php" class="font-semibold text-brand-600 hover:text-brand-700">Student sign in</a>
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>

</html>
