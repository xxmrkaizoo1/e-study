<?php
include '../config.php';
include '../resource/ui.php';
include 'course_lib.php';
session_start();

$account = require_account($conn, '../');
$courses = courses_list($conn, $account);
$mine = array_filter($courses, fn($c) => $c['joined']);
$others = array_filter($courses, fn($c) => !$c['joined']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Courses'); ?>
</head>

<body>
    <?php ui_nav('../', $account, $account['is_admin'], 'courses'); ?>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <div class="reveal flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-extrabold">Community group classes</h1>
                <p class="mt-1 text-slate-500">Join a course to post in its feed and chat with your classmates.</p>
            </div>
            <?php if ($account['is_admin']): ?>
                <button type="button" data-open="courseModal" class="btn btn-primary shrink-0"><?= icon('plus', 'h-4 w-4') ?> New course</button>
            <?php endif; ?>
        </div>

        <?php foreach ([
            ['My courses', $mine],
            [$mine ? 'Discover more courses' : 'Browse courses', $others],
        ] as [$heading, $list]): if (!$list) continue; ?>
            <section class="mt-8">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-400"><?= $heading ?></h2>
                <div class="grid gap-x-5 gap-y-8 sm:grid-cols-2 lg:grid-cols-3" data-stagger>
                    <?php foreach ($list as $course): ?>
                        <div class="flex flex-col">
                            <?= course_card($course, '') ?>
                            <?php if ($course['status'] === 'active'): ?>
                                <form method="POST" action="course_action.php" class="-mt-3 px-5">
                                    <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                    <input type="hidden" name="back" value="courses.php">
                                    <?php if ($course['joined']): ?>
                                        <button name="action" value="leave" class="btn btn-outline relative w-full rounded-t-none border-t-0 py-2 text-xs text-slate-500 hover:text-rose-600" onclick="return confirm('Leave this course?')">Leave course</button>
                                    <?php else: ?>
                                        <button name="action" value="join" class="btn btn-primary relative w-full rounded-t-none py-2 text-xs"><?= icon('plus', 'h-3.5 w-3.5') ?> Join course</button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </main>

    <?php if ($account['is_admin']) course_editor_modal(null, 'course_action.php', 'courses.php'); ?>
</body>

</html>
