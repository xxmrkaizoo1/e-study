<?php
include('config.php');
include 'resource/ui.php';
session_start();
$loggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Learn together'); ?>
</head>

<body>
    <!-- Navbar -->
    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur-lg">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <?php ui_logo('index.php'); ?>
            <nav class="flex items-center gap-1 sm:gap-2">
                <?= ui_theme_toggle() ?>
                <a href="admin.php" class="btn btn-ghost hidden sm:inline-flex"><?= icon('shield', 'h-4 w-4') ?>Admin</a>
                <?php if ($loggedIn): ?>
                    <a href="content/home.php" class="btn btn-primary">Go to dashboard <?= icon('arrow-right', 'h-4 w-4') ?></a>
                <?php else: ?>
                    <a href="signin.php" class="btn btn-ghost">Sign in</a>
                    <a href="signup.php" class="btn btn-primary">Get started</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Hero -->
    <section class="relative overflow-hidden">
        <div class="hero-glow animate-blob pointer-events-none absolute -left-20 top-10 -z-10 h-72 w-72 rounded-full bg-brand-200/50 blur-3xl"></div>
        <div class="hero-glow pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60rem_30rem_at_70%_-10%,#e0e7ff,transparent),radial-gradient(40rem_20rem_at_0%_20%,#fef3c7,transparent)]"></div>
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
            <div data-stagger>
                <span class="badge w-fit bg-brand-100 text-brand-700"><?= icon('rocket', 'h-3.5 w-3.5') ?> Your study hub</span>
                <h1 class="mt-5 text-4xl font-extrabold leading-[1.1] sm:text-5xl lg:text-6xl">
                    Learn together,<br>
                    <span class="text-shimmer bg-gradient-to-r from-brand-600 via-brand-400 to-brand-600 bg-clip-text text-transparent">grow faster.</span>
                </h1>
                <p class="mt-6 max-w-lg text-lg text-slate-600">
                    E-Belajar brings students and lecturers into one place: join course groups, share notes and media, and keep up with every announcement.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="<?= $loggedIn ? 'content/home.php' : 'signup.php' ?>" class="btn btn-primary px-6 py-3 text-base">
                        <?= $loggedIn ? 'Open dashboard' : 'Create free account' ?> <?= icon('arrow-right', 'h-4 w-4') ?>
                    </a>
                    <?php if (!$loggedIn): ?>
                        <a href="signin.php" class="btn btn-outline px-6 py-3 text-base">I already have an account</a>
                    <?php endif; ?>
                </div>
                <div class="mt-10 flex items-center gap-6 text-sm text-slate-500">
                    <div><span class="block text-2xl font-extrabold text-slate-900">2+</span>Course groups</div>
                    <div class="h-10 w-px bg-slate-200"></div>
                    <div><span class="block text-2xl font-extrabold text-slate-900">4</span>Discussion zones</div>
                    <div class="h-10 w-px bg-slate-200"></div>
                    <div><span class="block text-2xl font-extrabold text-slate-900">24/7</span>Access</div>
                </div>
            </div>

            <!-- Preview card -->
            <div class="reveal relative mx-auto w-full max-w-md" style="--d:250ms">
                <div class="animate-float">
                <div class="absolute -inset-4 -z-10 rotate-3 rounded-[2rem] bg-gradient-to-br from-brand-500 to-brand-700 opacity-90"></div>
                <div class="card space-y-4 p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-600"><?= icon('monitor') ?></span>
                        <div>
                            <p class="font-bold text-slate-900">Computer Course</p>
                            <p class="text-xs text-slate-500">Course group · active now</p>
                        </div>
                        <span class="badge ml-auto bg-emerald-50 text-emerald-600">● Live</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-center gap-2">
                            <span class="h-7 w-7 rounded-full bg-accent-300"></span>
                            <span class="text-sm font-semibold text-slate-800">Lecturer</span>
                            <span class="badge bg-brand-100 text-brand-700">Admin</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">📢 Lab session moved to Thursday, 10am. Bring your notes on databases!</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-center gap-2">
                            <span class="h-7 w-7 rounded-full bg-brand-300"></span>
                            <span class="text-sm font-semibold text-slate-800">Student</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">Uploaded my ERD diagram, feedback welcome 🙌</p>
                        <div class="mt-3 h-24 rounded-lg bg-gradient-to-br from-brand-100 to-accent-100"></div>
                    </div>
                    <div class="flex gap-4 text-sm text-slate-500">
                        <span class="flex items-center gap-1.5"><?= icon('heart', 'h-4 w-4') ?> 12</span>
                        <span class="flex items-center gap-1.5"><?= icon('message', 'h-4 w-4') ?> 4</span>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="mx-auto max-w-6xl px-4 pb-24 sm:px-6">
        <div class="reveal mx-auto max-w-2xl text-center">
            <h2 class="text-3xl font-extrabold">Everything your class needs</h2>
            <p class="mt-3 text-slate-600">Simple tools that keep everyone on the same page.</p>
        </div>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger>
            <?php foreach ([
                ['users', 'Course communities', 'Every course has its own group feed where students and lecturers talk.'],
                ['image', 'Share media', 'Post notes, screenshots and videos straight to your class feed.'],
                ['shield', 'Admin tools', 'Lecturers moderate posts and keep each group focused.'],
                ['heart', 'Likes & comments', 'React to posts and discuss them right in the feed.'],
                ['note', 'Personal notes', 'Keep colour-coded study notes that only you can see.'],
                ['mail', 'Secure accounts', 'Email OTP verification and password reset keep accounts safe.'],
            ] as [$ic, $title, $text]): ?>
                <div class="card card-hover group p-6">
                    <span class="grid h-12 w-12 place-items-center rounded-xl bg-brand-50 text-brand-600 transition duration-300 group-hover:scale-110 group-hover:bg-brand-600 group-hover:text-white"><?= icon($ic, 'h-6 w-6') ?></span>
                    <h3 class="mt-5 text-lg font-bold"><?= $title ?></h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600"><?= $text ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-sm text-slate-500 sm:flex-row sm:px-6">
            <p>© <?= date('Y') ?> E-Belajar</p>
            <p>Learn together, grow faster.</p>
        </div>
    </footer>
</body>

</html>
