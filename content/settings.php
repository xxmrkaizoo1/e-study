<?php
include '../config.php';
include '../resource/ui.php';
session_start();

$account = require_account($conn, '../');
$table = $account['is_admin'] ? 'admin' : 'users';

function password_matches($input, $stored)
{
    // Admin passwords may still be legacy plain text until their next login.
    return password_verify($input, $stored) || (!password_get_info($stored)['algo'] && hash_equals($stored, $input));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $username = trim($_POST['username'] ?? '');
        if (mb_strlen($username) < 2 || mb_strlen($username) > 100) {
            $errors['profile'] = 'Name must be 2–100 characters.';
        } else {
            if (!$account['is_admin']) {
                $stmt = $conn->prepare("SELECT 1 FROM users WHERE username = ? AND id <> ?");
                $stmt->bind_param('si', $username, $account['id']);
                $stmt->execute();
                if ($stmt->get_result()->num_rows) $errors['profile'] = 'That username is already taken.';
            }
            if (!$errors) {
                $stmt = $conn->prepare("UPDATE $table SET username = ? WHERE id = ?");
                $stmt->bind_param('si', $username, $account['id']);
                $stmt->execute();
                flash('success', 'Profile updated');
                header('Location: settings.php');
                exit();
            }
        }
    }

    if ($action === 'password') {
        $new = $_POST['new_password'] ?? '';
        if (!password_matches($_POST['current_password'] ?? '', $account['password'])) {
            $errors['password'] = 'Your current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $errors['password'] = 'New password must be at least 6 characters.';
        } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
            $errors['password'] = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE id = ?");
            $stmt->bind_param('si', $hash, $account['id']);
            $stmt->execute();
            flash('success', 'Password changed 🔒');
            header('Location: settings.php');
            exit();
        }
    }
}

// Activity stats
$stats = [];
foreach ([
    'posts' => "SELECT COUNT(*) FROM posts WHERE poster_id = ? AND poster_type = ?",
    'comments' => "SELECT COUNT(*) FROM comments WHERE account_id = ? AND account_type = ?",
    'notes' => "SELECT COUNT(*) FROM notes WHERE owner_id = ? AND owner_type = ?",
    'files' => "SELECT COUNT(*) FROM files WHERE owner_id = ? AND owner_type = ?",
] as $key => $sql) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $account['id'], $account['type']);
    $stmt->execute();
    $stats[$key] = $stmt->get_result()->fetch_row()[0];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Settings'); ?>
</head>

<body>
    <?php ui_nav('../', $account, $account['is_admin'], 'settings'); ?>

    <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <div class="reveal">
            <h1 class="text-3xl font-extrabold">Settings</h1>
            <p class="mt-1 text-slate-500">Manage your account details and security.</p>
        </div>

        <!-- Activity -->
        <section class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4" data-stagger>
            <?php foreach ([
                ['posts', 'Posts', 'message', 'bg-brand-50 text-brand-600'],
                ['comments', 'Comments', 'users', 'bg-emerald-50 text-emerald-600'],
                ['notes', 'Notes', 'note', 'bg-accent-50 text-accent-600'],
                ['files', 'Files', 'folder', 'bg-rose-50 text-rose-600'],
            ] as [$key, $label, $ic, $tone]): ?>
                <div class="card card-hover p-4">
                    <span class="grid h-9 w-9 place-items-center rounded-lg <?= $tone ?>"><?= icon($ic, 'h-4 w-4') ?></span>
                    <p class="mt-3 text-2xl font-extrabold text-slate-900" data-count="<?= $stats[$key] ?>">0</p>
                    <p class="text-sm text-slate-500"><?= $label ?></p>
                </div>
            <?php endforeach; ?>
        </section>

        <div class="mt-8 space-y-6" data-stagger>
            <!-- Appearance -->
            <section class="card grid gap-6 p-6 md:grid-cols-3">
                <div>
                    <h2 class="font-bold">Appearance</h2>
                    <p class="mt-1 text-sm text-slate-500">Choose how E-Belajar looks on this device.</p>
                </div>
                <div class="grid grid-cols-3 gap-3 md:col-span-2" role="radiogroup" aria-label="Theme">
                    <?php foreach ([
                        ['light', 'Light', 'sun', 'bg-[#ffffff]', 'bg-[#e2e8f0]', 'bg-brand-500'],
                        ['dark', 'Dark', 'moon', 'bg-[#0b1120]', 'bg-[#1b2539]', 'bg-brand-500'],
                        ['system', 'System', 'monitor', 'bg-gradient-to-r from-white from-50% to-[#0b1120] to-50%', 'bg-slate-400/40', 'bg-brand-500'],
                    ] as [$mode, $label, $ic, $canvas, $line, $dot]): ?>
                        <button type="button" data-theme-option="<?= $mode ?>" role="radio"
                            class="theme-option group rounded-2xl border-2 border-slate-200 p-2 text-left transition hover:-translate-y-0.5 hover:border-brand-300">
                            <!-- Mini preview -->
                            <span class="block overflow-hidden rounded-xl border border-slate-200 <?= $canvas ?>">
                                <span class="flex items-center gap-1.5 p-2.5">
                                    <span class="h-3 w-3 rounded-full <?= $dot ?>"></span>
                                    <span class="h-1.5 w-10 rounded-full <?= $line ?>"></span>
                                </span>
                                <span class="block space-y-1.5 px-2.5 pb-3">
                                    <span class="block h-1.5 w-full rounded-full <?= $line ?>"></span>
                                    <span class="block h-1.5 w-2/3 rounded-full <?= $line ?>"></span>
                                </span>
                            </span>
                            <span class="mt-2 flex items-center justify-between px-1">
                                <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-700"><?= icon($ic, 'h-4 w-4') ?><?= $label ?></span>
                                <span class="theme-check grid h-5 w-5 scale-0 place-items-center rounded-full bg-brand-600 text-white transition"><?= icon('check', 'h-3 w-3') ?></span>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Profile -->
            <section class="card grid gap-6 p-6 md:grid-cols-3">
                <div>
                    <h2 class="font-bold">Profile</h2>
                    <p class="mt-1 text-sm text-slate-500">How you appear to classmates.</p>
                </div>
                <form method="POST" class="space-y-4 md:col-span-2">
                    <input type="hidden" name="action" value="profile">
                    <?php if (isset($errors['profile'])) ui_alert($errors['profile']); ?>
                    <div>
                        <label for="username" class="label">Display name</label>
                        <input id="username" name="username" required maxlength="100" value="<?= htmlspecialchars($_POST['username'] ?? $account['username']) ?>" class="field">
                    </div>
                    <div>
                        <span class="label">Email</span>
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                            <?= icon('mail', 'h-4 w-4 text-slate-400') ?> <?= htmlspecialchars($account['email']) ?>
                            <?php if (!$account['is_admin']): ?><span class="badge ml-auto bg-emerald-50 text-emerald-600"><?= icon('check', 'h-3 w-3') ?> Verified</span><?php endif; ?>
                        </div>
                    </div>
                    <div class="flex justify-between gap-2">
                        <a href="<?= $account['is_admin'] ? '../admin/profileAdmin.php' : 'profile.php' ?>" class="btn btn-ghost"><?= icon('image', 'h-4 w-4') ?> Change photo</a>
                        <button class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </section>

            <!-- Password -->
            <section class="card grid gap-6 p-6 md:grid-cols-3">
                <div>
                    <h2 class="font-bold">Password</h2>
                    <p class="mt-1 text-sm text-slate-500">Use at least 6 characters. Mixing letters, numbers and symbols is stronger.</p>
                </div>
                <form method="POST" class="space-y-4 md:col-span-2">
                    <input type="hidden" name="action" value="password">
                    <?php if (isset($errors['password'])) ui_alert($errors['password']); ?>
                    <div>
                        <label for="current_password" class="label">Current password</label>
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password" class="field">
                        <?php if (!$account['is_admin']): ?>
                            <a href="../forgot.php" class="mt-1.5 inline-block text-xs font-semibold text-brand-600 hover:text-brand-700">Forgot it? Reset with an email code</a>
                        <?php endif; ?>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new_password" class="label">New password</label>
                            <input type="password" id="new_password" name="new_password" required minlength="6" autocomplete="new-password" class="field">
                        </div>
                        <div>
                            <label for="confirm_password" class="label">Confirm new password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password" class="field">
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button class="btn btn-primary"><?= icon('lock', 'h-4 w-4') ?> Update password</button>
                    </div>
                </form>
            </section>

            <!-- Sign out -->
            <section class="card flex flex-col gap-4 border-rose-100 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-bold">Sign out</h2>
                    <p class="mt-1 text-sm text-slate-500">End your session on this device.</p>
                </div>
                <form action="../logout.php" method="POST">
                    <button class="btn btn-danger"><?= icon('logout', 'h-4 w-4') ?> Log out</button>
                </form>
            </section>
        </div>
    </main>

    <script>
        // Highlight the active theme choice and switch on click
        function markTheme() {
            const mode = UI.themeMode();
            document.querySelectorAll('.theme-option').forEach(btn => {
                const on = btn.dataset.themeOption === mode;
                btn.setAttribute('aria-checked', on);
                btn.classList.toggle('!border-brand-500', on);
                btn.querySelector('.theme-check').classList.toggle('scale-0', !on);
            });
        }
        document.querySelectorAll('.theme-option').forEach(btn => btn.addEventListener('click', e => {
            UI.setTheme(btn.dataset.themeOption, e);
            markTheme();
        }));
        document.addEventListener('themechange', markTheme);
        markTheme();
    </script>
</body>

</html>
