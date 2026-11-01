<?php
// Shared helpers for community group classes (courses).

const COURSE_COLORS = [
    'brand' => ['from-brand-500 to-brand-700', 'bg-brand-50 text-brand-600'],
    'accent' => ['from-accent-400 to-orange-500', 'bg-accent-50 text-accent-600'],
    'emerald' => ['from-emerald-400 to-teal-600', 'bg-emerald-50 text-emerald-600'],
    'sky' => ['from-sky-400 to-blue-600', 'bg-sky-50 text-sky-600'],
    'rose' => ['from-rose-400 to-pink-600', 'bg-rose-50 text-rose-600'],
];
const COURSE_ICONS = ['monitor', 'flame', 'zap', 'wrench', 'book', 'lightbulb', 'rocket', 'users', 'grad'];

function course_gradient($course)
{
    return (COURSE_COLORS[$course['color']] ?? COURSE_COLORS['brand'])[0];
}

function course_soft($course)
{
    return (COURSE_COLORS[$course['color']] ?? COURSE_COLORS['brand'])[1];
}

// Cover photos for a course header (stable per course).
function course_photo($course, $i = 0, $w = 1200, $h = 500)
{
    return "https://picsum.photos/seed/{$course['slug']}{$i}/{$w}/{$h}";
}

// All courses with member/post counts and whether $account has joined.
function courses_list($conn, $account)
{
    $stmt = $conn->prepare("
        SELECT c.*,
               (SELECT COUNT(*) FROM course_members m WHERE m.course_id = c.id) AS member_count,
               (SELECT COUNT(*) FROM posts p WHERE p.course_id = c.id) AS post_count,
               EXISTS(SELECT 1 FROM course_members m WHERE m.course_id = c.id AND m.account_id = ? AND m.account_type = ?) AS joined
          FROM courses c
         ORDER BY c.status = 'soon', c.sort_order, c.id");
    $stmt->bind_param('is', $account['id'], $account['type']);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function course_by_slug($conn, $slug, $account)
{
    foreach (courses_list($conn, $account) as $course) {
        if ($course['slug'] === $slug) return $course;
    }
    return null;
}

// Card used on the dashboard and the Courses page. $base = path to content/.
function course_card($course, $base)
{
    $soon = $course['status'] === 'soon';
    ob_start(); ?>
    <a href="<?= $base ?>messages/course.php?c=<?= urlencode($course['slug']) ?>" class="card card-hover group flex flex-col overflow-hidden">
        <div class="relative h-32 overflow-hidden bg-gradient-to-br <?= course_gradient($course) ?>">
            <div class="absolute -right-6 -top-6 h-28 w-28 rounded-full bg-white/10 transition duration-500 group-hover:scale-150"></div>
            <span class="absolute bottom-4 left-5 grid h-12 w-12 place-items-center rounded-xl bg-white/20 text-white backdrop-blur transition duration-300 group-hover:-translate-y-1 group-hover:rotate-6"><?= icon($course['icon'], 'h-6 w-6') ?></span>
            <?php if ($soon): ?>
                <span class="badge absolute right-4 top-4 bg-white/90 text-slate-600">Coming soon</span>
            <?php elseif ($course['joined']): ?>
                <span class="badge absolute right-4 top-4 bg-white/90 text-emerald-700"><?= icon('check', 'h-3 w-3') ?> Joined</span>
            <?php else: ?>
                <span class="badge absolute right-4 top-4 bg-emerald-400/90 text-emerald-950">● Active</span>
            <?php endif; ?>
        </div>
        <div class="flex flex-1 items-center justify-between gap-3 p-5">
            <div class="min-w-0">
                <h3 class="font-bold"><?= htmlspecialchars($course['name']) ?></h3>
                <p class="truncate text-sm text-slate-500"><?= htmlspecialchars($course['tagline']) ?></p>
                <p class="mt-2 flex items-center gap-3 text-xs text-slate-400">
                    <span class="flex items-center gap-1"><?= icon('users', 'h-3.5 w-3.5') ?><?= $course['member_count'] ?> member<?= $course['member_count'] == 1 ? '' : 's' ?></span>
                    <span class="flex items-center gap-1"><?= icon('message', 'h-3.5 w-3.5') ?><?= $course['post_count'] ?> post<?= $course['post_count'] == 1 ? '' : 's' ?></span>
                </p>
            </div>
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-600 transition group-hover:bg-brand-600 group-hover:text-white"><?= icon('arrow-right', 'h-4 w-4') ?></span>
        </div>
    </a>
<?php return ob_get_clean();
}

// Admin create/edit form in a modal. $course = null to create. $action = URL of course_action.php.
function course_editor_modal($course, $action, $back)
{
    $c = $course ?? ['id' => 0, 'name' => '', 'tagline' => '', 'about' => '', 'learn' => '', 'announcement' => '', 'icon' => 'book', 'color' => 'brand', 'status' => 'active'];
?>
    <div id="courseModal" class="modal">
        <form method="POST" action="<?= $action ?>" class="modal-panel card w-full max-w-2xl space-y-4 p-6 shadow-2xl">
            <input type="hidden" name="action" value="<?= $course ? 'update' : 'create' ?>">
            <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
            <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold"><?= $course ? 'Edit course' : 'New course' ?></h3>
                <button type="button" data-close class="btn btn-ghost p-2" aria-label="Close"><?= icon('x', 'h-5 w-5') ?></button>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="cName">Course name</label>
                    <input id="cName" name="name" required maxlength="100" value="<?= htmlspecialchars($c['name']) ?>" placeholder="e.g. Culinary Arts" class="field">
                </div>
                <div>
                    <label class="label" for="cTagline">Short description</label>
                    <input id="cTagline" name="tagline" maxlength="150" value="<?= htmlspecialchars($c['tagline']) ?>" placeholder="Shown on the course card" class="field">
                </div>
            </div>
            <div>
                <label class="label" for="cAbout">About this course</label>
                <textarea id="cAbout" name="about" rows="3" class="field"><?= htmlspecialchars($c['about']) ?></textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="cLearn">What you will learn</label>
                    <textarea id="cLearn" name="learn" rows="3" class="field"><?= htmlspecialchars($c['learn']) ?></textarea>
                </div>
                <div>
                    <label class="label" for="cAnn">Announcement</label>
                    <textarea id="cAnn" name="announcement" rows="3" class="field"><?= htmlspecialchars($c['announcement']) ?></textarea>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <span class="label">Icon</span>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach (COURSE_ICONS as $ic): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="icon" value="<?= $ic ?>" class="peer sr-only" <?= $c['icon'] === $ic ? 'checked' : '' ?>>
                                <span class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-500 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600"><?= icon($ic, 'h-4 w-4') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <span class="label">Colour</span>
                    <div class="flex gap-2">
                        <?php foreach (COURSE_COLORS as $name => [$gradient]): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="color" value="<?= $name ?>" class="peer sr-only" <?= $c['color'] === $name ? 'checked' : '' ?>>
                                <span class="block h-8 w-8 rounded-full bg-gradient-to-br <?= $gradient ?> ring-2 ring-transparent ring-offset-2 transition peer-checked:scale-110 peer-checked:ring-slate-400"></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <label class="label" for="cStatus">Status</label>
                    <select id="cStatus" name="status" class="field py-2.5">
                        <option value="active" <?= $c['status'] === 'active' ? 'selected' : '' ?>>Active (open to join)</option>
                        <option value="soon" <?= $c['status'] === 'soon' ? 'selected' : '' ?>>Coming soon</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-close class="btn btn-outline">Cancel</button>
                <button class="btn btn-primary"><?= icon('check', 'h-4 w-4') ?> <?= $course ? 'Save changes' : 'Create course' ?></button>
            </div>
        </form>
    </div>
<?php }
