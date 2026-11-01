<?php
include '../config.php';
include '../resource/ui.php';
session_start();

if (isset($_SESSION['admin_id'])) {
    // --- ADMIN SESSION ---
    $admin_id = $_SESSION["admin_id"];
    $stmt = $conn->prepare("SELECT username, email, profile_pic FROM admin WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    $stmt->close();
} elseif (isset($_SESSION['user_id'])) {
    // --- USER SESSION ---
    $user_id = $_SESSION["user_id"];
    $stmt = $conn->prepare("SELECT username, email, profile_pic FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
} else {
    // --- NO SESSION → REDIRECT ---
    header('Location: ../index.php');
    exit();
}

$isAdmin = isset($admin);
$account = $isAdmin ? $admin : $user;

// Latest posts for the sidebar widget
$latest = $conn->query("
    SELECT posts.content, posts.created_at, posts.poster_type,
           (SELECT pm.type FROM post_media pm WHERE pm.post_id = posts.id ORDER BY pm.sort_order LIMIT 1) AS media_type,
           CASE WHEN posts.poster_type = 'user' THEN users.username ELSE admin.username END AS username,
           courses.name AS course_name, courses.slug AS course_slug
      FROM posts
      LEFT JOIN courses ON courses.id = posts.course_id
      LEFT JOIN users ON posts.poster_type = 'user' AND posts.poster_id = users.id
      LEFT JOIN admin ON posts.poster_type = 'admin' AND posts.poster_id = admin.id
     ORDER BY posts.created_at DESC
     LIMIT 3
")->fetch_all(MYSQLI_ASSOC);
$postCount = $conn->query("SELECT COUNT(*) FROM posts")->fetch_row()[0];

include 'chat_lib.php';
$rooms = chat_rooms($conn);

// My notes / files counts for the quick-action cards
$ownerId = $isAdmin ? $_SESSION['admin_id'] : $_SESSION['user_id'];
$ownerType = $isAdmin ? 'admin' : 'user';
$counts = [];
foreach (['notes', 'files'] as $table) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM $table WHERE owner_id = ? AND owner_type = ?");
    $stmt->bind_param('is', $ownerId, $ownerType);
    $stmt->execute();
    $counts[$table] = $stmt->get_result()->fetch_row()[0];
}

// Courses: my courses first, then the rest
include 'course_lib.php';
$courses = courses_list($conn, ['id' => $ownerId, 'type' => $ownerType]);
usort($courses, fn($a, $b) => $b['joined'] <=> $a['joined']);
$myCourse = array_values(array_filter($courses, fn($c) => $c['joined']))[0] ?? null;

$conn->close();

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Dashboard'); ?>
</head>

<body>
    <?php ui_nav('../', $account, $isAdmin, 'home'); ?>

    <main class="mx-auto max-w-6xl space-y-8 px-4 py-8 sm:px-6">

        <!-- Welcome banner -->
        <section class="reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-600 via-brand-700 to-brand-900 p-8 text-white shadow-xl shadow-brand-900/20 sm:p-10">
            <div class="animate-blob pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
            <div class="animate-blob pointer-events-none absolute -bottom-20 right-40 h-48 w-48 rounded-full bg-accent-400/30 blur-3xl" style="animation-delay:-5s"></div>
            <div class="relative flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                <div>
                    <?php if ($isAdmin): ?>
                        <span class="badge bg-accent-400 text-slate-900"><?= icon('shield', 'h-3.5 w-3.5') ?> Admin panel</span>
                    <?php endif; ?>
                    <p class="mt-3 text-brand-200"><?= $greeting ?>,</p>
                    <h1 class="text-3xl font-extrabold text-white sm:text-4xl"><?= htmlspecialchars($account['username']) ?> 👋</h1>
                    <p class="mt-2 max-w-md text-brand-100">Ready to learn something new today? Jump into a course group or catch up on the latest posts.</p>
                </div>
                <?php if ($myCourse): ?>
                    <a href="messages/course.php?c=<?= urlencode($myCourse['slug']) ?>" class="btn btn-accent self-start md:self-auto">Open <?= htmlspecialchars($myCourse['name']) ?> group <?= icon('arrow-right', 'h-4 w-4') ?></a>
                <?php else: ?>
                    <a href="courses.php" class="btn btn-accent self-start md:self-auto">Browse courses <?= icon('arrow-right', 'h-4 w-4') ?></a>
                <?php endif; ?>
            </div>
        </section>

        <!-- Quick stats / actions -->
        <section class="grid gap-4 sm:grid-cols-3" data-stagger>
            <div class="card flex items-center gap-4 p-5">
                <span class="grid h-12 w-12 place-items-center rounded-xl bg-brand-50 text-brand-600"><?= icon('message', 'h-6 w-6') ?></span>
                <div>
                    <p class="text-2xl font-extrabold text-slate-900" data-count="<?= $postCount ?>">0</p>
                    <p class="text-sm text-slate-500">Posts in the feed</p>
                </div>
            </div>
            <a href="files.php" class="card card-hover group flex items-center gap-4 p-5">
                <span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-emerald-600 transition group-hover:scale-110"><?= icon('folder', 'h-6 w-6') ?></span>
                <div class="flex-1">
                    <p class="font-bold text-slate-900">My files</p>
                    <p class="text-sm text-slate-500"><?= $counts['files'] ?> saved file<?= $counts['files'] == 1 ? '' : 's' ?></p>
                </div>
                <?= icon('arrow-right', 'h-4 w-4 text-slate-400 transition group-hover:translate-x-1 group-hover:text-brand-600') ?>
            </a>
            <a href="notes.php" class="card card-hover group flex items-center gap-4 p-5">
                <span class="grid h-12 w-12 place-items-center rounded-xl bg-accent-50 text-accent-600 transition group-hover:scale-110"><?= icon('pencil', 'h-6 w-6') ?></span>
                <div class="flex-1">
                    <p class="font-bold text-slate-900">My notes</p>
                    <p class="text-sm text-slate-500"><?= $counts['notes'] ?> note<?= $counts['notes'] == 1 ? '' : 's' ?></p>
                </div>
                <?= icon('arrow-right', 'h-4 w-4 text-slate-400 transition group-hover:translate-x-1 group-hover:text-brand-600') ?>
            </a>
        </section>

        <div class="grid gap-8 lg:grid-cols-3">
            <div class="reveal space-y-8 lg:col-span-2">

                <!-- Course groups -->
                <section>
                    <div class="mb-4 flex items-end justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-bold">Community group classes</h2>
                            <p class="text-sm text-slate-500">Join a course feed to chat with your class.</p>
                        </div>
                        <a href="courses.php" class="shrink-0 text-sm font-semibold text-brand-600 hover:text-brand-700">All courses →</a>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2" data-stagger>
                        <?php foreach (array_slice($courses, 0, 4) as $course) echo course_card($course, ''); ?>
                    </div>
                </section>

                <!-- Discussion zones -->
                <section>
                    <h2 class="text-xl font-bold">Public chat zone</h2>
                    <p class="mb-4 text-sm text-slate-500">Open discussions for everyone. <a href="chat.php" class="font-semibold text-brand-600 hover:text-brand-700">Open chat →</a></p>
                    <div class="grid gap-4 sm:grid-cols-2" data-stagger>
                        <?php $tones = ['accent' => 'bg-accent-50 text-accent-600', 'brand' => 'bg-brand-50 text-brand-600', 'emerald' => 'bg-emerald-50 text-emerald-600', 'rose' => 'bg-rose-50 text-rose-600'];
                        foreach ($rooms as $r): ?>
                            <a href="chat.php?room=<?= urlencode($r['slug']) ?>" class="card card-hover group flex items-center gap-4 p-4">
                                <span class="relative grid h-11 w-11 shrink-0 place-items-center rounded-xl transition group-hover:scale-110 <?= $tones[$r['color']] ?? $tones['brand'] ?>">
                                    <?= icon($r['icon']) ?>
                                    <?php if ($r['online'] > 0): ?><span class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white bg-emerald-500"></span><?php endif; ?>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-slate-900"><?= htmlspecialchars($r['name']) ?></p>
                                    <p class="truncate text-sm text-slate-500"><?= plural_count($r['message_count'], 'message') ?><?= $r['online'] > 0 ? ' · <span class="text-emerald-600">' . $r['online'] . ' online</span>' : '' ?></p>
                                </div>
                                <?= icon('chevron-right', 'h-4 w-4 text-slate-400 transition group-hover:translate-x-1') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <!-- Latest posts -->
            <aside class="reveal card h-fit p-6" style="--d:150ms">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-bold">Latest from the feed</h2>
                    <a href="courses.php" class="text-sm font-semibold text-brand-600 hover:text-brand-700">View all</a>
                </div>
                <?php if (!$latest): ?>
                    <div class="rounded-xl border border-dashed border-slate-200 p-6 text-center">
                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-slate-100 text-slate-400"><?= icon('message', 'h-6 w-6') ?></span>
                        <p class="mt-3 text-sm font-medium text-slate-700">No posts yet</p>
                        <p class="text-sm text-slate-500">Be the first to share something!</p>
                    </div>
                <?php else: ?>
                    <ul class="space-y-4">
                        <?php foreach ($latest as $post): ?>
                            <li class="flex gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">
                                    <?= htmlspecialchars(strtoupper(substr($post['username'] ?? '?', 0, 1))) ?>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm">
                                        <span class="font-semibold text-slate-900"><?= htmlspecialchars($post['username'] ?? 'Unknown') ?></span>
                                        <?php if ($post['poster_type'] === 'admin'): ?><span class="badge ml-1 bg-brand-100 text-brand-700">Admin</span><?php endif; ?>
                                    </p>
                                    <p class="truncate text-sm text-slate-600">
                                        <?= $post['content'] !== '' ? htmlspecialchars($post['content']) : ($post['media_type'] === 'video' ? '🎬 Shared a video' : '🖼️ Shared a photo') ?>
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        <?= date('M d, H:i', strtotime($post['created_at'])) ?>
                                        <?php if ($post['course_slug']): ?>· in <a href="messages/course.php?c=<?= urlencode($post['course_slug']) ?>" class="font-medium text-brand-600 hover:underline"><?= htmlspecialchars($post['course_name']) ?></a><?php endif; ?>
                                    </p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </aside>
        </div>
    </main>
</body>

</html>
