<?php
include '../../config.php';
include '../../resource/ui.php';
include 'post_card.php';
include '../course_lib.php';
session_start();

$account = require_account($conn, '../../');
$isAdmin = $account['is_admin'];
$myPic = avatar_url($account['profile_pic'], $account['type']);

$course = course_by_slug($conn, $_GET['c'] ?? '', $account);
if (!$course) {
    flash('error', 'That course does not exist.');
    header('Location: ../courses.php');
    exit();
}
$soon = $course['status'] === 'soon';
$canPost = !$soon && ($course['joined'] || $isAdmin);
$back = 'messages/course.php?c=' . $course['slug'];

// Newest members for the sidebar
$stmt = $conn->prepare("
    SELECT CASE WHEN m.account_type = 'user' THEN u.username ELSE a.username END AS username,
           CASE WHEN m.account_type = 'user' THEN u.profile_pic ELSE a.profile_pic END AS profile_pic,
           m.account_type
      FROM course_members m
      LEFT JOIN users u ON m.account_type = 'user' AND m.account_id = u.id
      LEFT JOIN admin a ON m.account_type = 'admin' AND m.account_id = a.id
     WHERE m.course_id = ?
     ORDER BY m.joined_at DESC
     LIMIT 8");
$stmt->bind_param('i', $course['id']);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Latest posts with like counts and whether I liked them
$stmt = $conn->prepare("
    SELECT posts.id AS post_id, posts.content, posts.media, posts.media_type, posts.created_at, posts.poster_type,
           CASE WHEN posts.poster_type = 'user' THEN users.username ELSE admin.username END AS username,
           CASE WHEN posts.poster_type = 'user' THEN users.profile_pic ELSE admin.profile_pic END AS profile_pic,
           (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) AS like_count,
           EXISTS(SELECT 1 FROM likes WHERE likes.post_id = posts.id AND likes.account_id = ? AND likes.account_type = ?) AS liked
      FROM posts
      LEFT JOIN users ON posts.poster_type = 'user' AND posts.poster_id = users.id
      LEFT JOIN admin ON posts.poster_type = 'admin' AND posts.poster_id = admin.id
     WHERE posts.course_id = ?
     ORDER BY posts.created_at DESC, posts.id DESC
     LIMIT 30
");
$stmt->bind_param('isi', $account['id'], $account['type'], $course['id']);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$mediaByPost = post_media_for($conn, array_column($posts, 'post_id'));

// All comments for those posts, grouped by post
$commentsByPost = [];
if ($posts) {
    $ids = implode(',', array_map('intval', array_column($posts, 'post_id')));
    $result = $conn->query("
        SELECT c.id, c.post_id, c.account_id, c.account_type, c.comment, c.created_at,
               CASE WHEN c.account_type = 'user' THEN u.username ELSE a.username END AS username,
               CASE WHEN c.account_type = 'user' THEN u.profile_pic ELSE a.profile_pic END AS profile_pic
          FROM comments c
          LEFT JOIN users u ON c.account_type = 'user' AND c.account_id = u.id
          LEFT JOIN admin a ON c.account_type = 'admin' AND c.account_id = a.id
         WHERE c.post_id IN ($ids)
         ORDER BY c.created_at, c.id
    ");
    foreach ($result as $c) $commentsByPost[$c['post_id']][] = $c;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php ui_head($course['name'] . ' course'); ?>
  <style>
    .slides { opacity: 0; transform: scale(1.06); transition: opacity .9s ease, transform 6s ease; }
    .slides.active { opacity: 1; transform: scale(1); }
    .comments-panel.open { grid-template-rows: 1fr; }
    .post.highlight { box-shadow: 0 0 0 3px rgb(99 102 241 / .5); }
    .view-tab.active { background: #fff; color: rgb(67 56 202); box-shadow: 0 1px 3px rgb(15 23 42 / .1); }
    html.dark .view-tab.active { background: #26324a; color: #c7d2fe; }
    html.dark .highlight-post { background-image: linear-gradient(to bottom right, rgba(99, 102, 241, .18), rgba(18, 26, 46, 1), rgba(245, 158, 11, .14)); --tw-ring-color: rgba(99, 102, 241, .25); }
    .drop-active { outline: 3px dashed rgb(99 102 241); outline-offset: -8px; }

    /* Like sparkle */
    .like-spark { position: absolute; left: 50%; top: 50%; width: 6px; height: 6px; margin: -3px; border-radius: 9999px; pointer-events: none; animation: spark .6s ease-out forwards; }
    @keyframes spark { from { transform: rotate(var(--a)) translateY(0) scale(1); opacity: 1; } to { transform: rotate(var(--a)) translateY(-26px) scale(.3); opacity: 0; } }

    /* Full-screen media viewer */
    .viewer { opacity: 0; visibility: hidden; transition: opacity .25s, visibility .25s; }
    .viewer.open { opacity: 1; visibility: visible; }
    .viewer-stage > * { transition: opacity .25s, transform .3s cubic-bezier(.2, .8, .2, 1); }
    .viewer-stage > .enter { opacity: 0; transform: scale(.96); }
  </style>
</head>

<body>
  <?php ui_nav('../../', $account, $isAdmin, 'courses'); ?>

  <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">

    <!-- Course hero with slideshow -->
    <section class="slideshow reveal relative h-64 overflow-hidden rounded-3xl shadow-xl sm:h-80">
      <div class="absolute inset-0 bg-gradient-to-br <?= course_gradient($course) ?>"></div>
      <?php for ($i = 0; $i < 4; $i++): ?>
        <img class="slides <?= $i === 0 ? 'active' : '' ?> absolute inset-0 h-full w-full object-cover" src="<?= course_photo($course, $i) ?>" alt="">
      <?php endfor; ?>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent"></div>

      <div class="absolute inset-x-0 bottom-0 flex flex-col gap-4 p-6 sm:flex-row sm:items-end sm:justify-between sm:p-8">
        <div>
          <a href="../courses.php" class="mb-3 inline-flex items-center gap-1 text-sm font-medium text-white/70 transition hover:-translate-x-1 hover:text-white"><?= icon('chevron-left', 'h-4 w-4') ?> All courses</a>
          <div class="flex items-center gap-3">
            <span class="grid h-12 w-12 place-items-center rounded-xl bg-gradient-to-br <?= course_gradient($course) ?> text-white shadow-lg"><?= icon($course['icon'], 'h-6 w-6') ?></span>
            <div>
              <h1 class="flex items-center gap-2 text-2xl font-extrabold text-white sm:text-3xl">
                <?= htmlspecialchars($course['name']) ?>
                <?php if ($soon): ?><span class="badge bg-white/90 text-slate-600">Coming soon</span><?php endif; ?>
              </h1>
              <p class="text-sm text-white/80"><?= htmlspecialchars($course['tagline']) ?> · <?= $course['member_count'] ?> member<?= $course['member_count'] == 1 ? '' : 's' ?></p>
            </div>
          </div>
        </div>
        <div class="flex flex-wrap gap-2 self-start sm:self-auto">
          <?php if ($isAdmin): ?>
            <button data-open="courseModal" class="btn bg-white/20 text-white backdrop-blur hover:bg-white/30"><?= icon('pencil', 'h-4 w-4') ?> Edit</button>
          <?php endif; ?>
          <?php if ($canPost): ?>
            <button data-open="postModal" class="btn btn-accent"><?= icon('plus', 'h-4 w-4') ?> New post</button>
          <?php elseif (!$soon): ?>
            <form method="POST" action="../course_action.php">
              <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
              <input type="hidden" name="back" value="<?= $back ?>">
              <button name="action" value="join" class="btn btn-accent"><?= icon('plus', 'h-4 w-4') ?> Join course</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <button class="prev absolute left-4 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-white/20 text-white backdrop-blur transition hover:scale-110 hover:bg-white/40" aria-label="Previous slide"><?= icon('chevron-left', 'h-5 w-5') ?></button>
      <button class="next absolute right-4 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-white/20 text-white backdrop-blur transition hover:scale-110 hover:bg-white/40" aria-label="Next slide"><?= icon('chevron-right', 'h-5 w-5') ?></button>
      <div class="dots absolute right-6 top-6 flex gap-2"></div>
    </section>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">

      <!-- Feed -->
      <section class="space-y-6 lg:col-span-2">

        <!-- Composer -->
        <?php if ($canPost): ?>
          <div class="card reveal flex items-center gap-3 p-4">
            <img src="<?= $myPic ?>" alt="" class="h-11 w-11 rounded-full bg-slate-200 object-cover">
            <button data-open="postModal" class="flex-1 rounded-xl bg-slate-100 px-4 py-3 text-left text-sm text-slate-500 transition hover:bg-slate-200">
              Share something with the class, <?= htmlspecialchars($account['username']) ?>…
            </button>
            <button id="openComposerMedia" class="btn btn-ghost px-3" aria-label="Add photo or video"><?= icon('image', 'h-5 w-5 text-emerald-500') ?></button>
          </div>
        <?php elseif ($soon): ?>
          <div class="card reveal flex items-center gap-4 border-dashed p-5">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 animate-float"><?= icon('rocket', 'h-5 w-5') ?></span>
            <div>
              <p class="font-semibold text-slate-900">This course is opening soon</p>
              <p class="text-sm text-slate-500">You will be able to join and post once it opens. Check back later!</p>
            </div>
          </div>
        <?php else: ?>
          <div class="card reveal flex flex-col gap-4 bg-gradient-to-r from-brand-50 to-white p-5 sm:flex-row sm:items-center">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl <?= course_soft($course) ?>"><?= icon('users', 'h-5 w-5') ?></span>
            <div class="flex-1">
              <p class="font-semibold text-slate-900">Join <?= htmlspecialchars($course['name']) ?> to start posting</p>
              <p class="text-sm text-slate-500">You can read the feed now. Members can post, comment and get updates.</p>
            </div>
            <form method="POST" action="../course_action.php">
              <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
              <input type="hidden" name="back" value="<?= $back ?>">
              <button name="action" value="join" class="btn btn-primary w-full sm:w-auto"><?= icon('plus', 'h-4 w-4') ?> Join course</button>
            </form>
          </div>
        <?php endif; ?>

        <?php $mediaCount = array_sum(array_map('count', $mediaByPost)); ?>
        <div class="mx-auto flex w-full max-w-2xl items-center justify-between gap-4">
          <h2 class="text-xl font-bold">Class board</h2>
          <div class="flex rounded-xl bg-slate-100 p-1 text-sm font-semibold text-slate-500" role="tablist">
            <button type="button" data-view="feed" class="view-tab active flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition hover:text-slate-800" role="tab"><?= icon('rows', 'h-4 w-4') ?>Posts</button>
            <button type="button" data-view="grid" class="view-tab flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition hover:text-slate-800" role="tab"><?= icon('image', 'h-4 w-4') ?>Media <span id="gridCount" class="rounded-full bg-slate-200 px-1.5 text-[11px] font-bold text-slate-600"><?= $mediaCount ?></span></button>
          </div>
        </div>

        <!-- Media wall: every photo & video, masonry -->
        <div id="grid" class="mx-auto hidden w-full max-w-2xl">
          <div id="gridTiles" class="columns-2 gap-3 sm:columns-3">
            <?php foreach ($posts as $row) if (!empty($mediaByPost[$row['post_id']])) echo render_gallery_items($row, $mediaByPost[$row['post_id']]); ?>
          </div>
          <div id="gridEmpty" class="card p-10 text-center <?= $mediaCount ? 'hidden' : '' ?>">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 animate-float"><?= icon('image', 'h-7 w-7') ?></span>
            <h3 class="mt-4 font-bold">No photos or videos yet</h3>
            <p class="mt-1 text-sm text-slate-500">Photos and videos shared in this class show up here.</p>
          </div>
        </div>

        <div id="feed" class="space-y-6" data-stagger>
          <?php if (!$posts): ?>
            <div id="emptyFeed" class="card mx-auto max-w-2xl p-10 text-center">
              <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-brand-50 text-brand-600 animate-float"><?= icon('message', 'h-7 w-7') ?></span>
              <h3 class="mt-4 font-bold">No posts yet</h3>
              <p class="mt-1 text-sm text-slate-500"><?= $canPost ? 'Start the conversation. Your classmates will see it here.' : 'Posts from this class will appear here.' ?></p>
            </div>
          <?php endif; ?>
          <?php foreach ($posts as $row) echo render_post($row, $commentsByPost[$row['post_id']] ?? [], $account, $mediaByPost[$row['post_id']] ?? []); ?>
        </div>
      </section>

      <!-- Course info sidebar -->
      <aside class="space-y-6" data-stagger>
        <div class="card card-hover p-6">
          <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl <?= course_soft($course) ?>"><?= icon('book', 'h-5 w-5') ?></span>
            <h3 class="font-bold">About this course</h3>
          </div>
          <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600"><?= htmlspecialchars($course['about'] ?: 'No description yet.') ?></p>
          <img src="<?= course_photo($course, 7, 600, 300) ?>" class="mt-4 rounded-xl bg-slate-100" alt="" loading="lazy">
        </div>

        <?php if ($course['learn']): ?>
          <div class="card card-hover p-6">
            <div class="flex items-center gap-3">
              <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><?= icon('lightbulb', 'h-5 w-5') ?></span>
              <h3 class="font-bold">What you will learn</h3>
            </div>
            <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600"><?= htmlspecialchars($course['learn']) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($course['announcement']): ?>
          <div class="card card-hover border-accent-200 bg-accent-50 p-6">
            <div class="flex items-center gap-3">
              <span class="grid h-10 w-10 place-items-center rounded-xl bg-accent-400 text-slate-900"><?= icon('megaphone', 'h-5 w-5') ?></span>
              <h3 class="font-bold">Announcements &amp; events</h3>
            </div>
            <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= htmlspecialchars($course['announcement']) ?></p>
          </div>
        <?php endif; ?>

        <div class="card p-6">
          <div class="flex items-center justify-between">
            <h3 class="font-bold">Members</h3>
            <span class="badge bg-slate-100 text-slate-600"><?= $course['member_count'] ?></span>
          </div>
          <?php if ($members): ?>
            <div class="mt-4 flex flex-wrap gap-2">
              <?php foreach ($members as $m): ?>
                <img src="<?= avatar_url($m['profile_pic'], $m['account_type']) ?>" title="<?= htmlspecialchars($m['username'] ?? '') ?>" alt="" class="h-9 w-9 rounded-full bg-slate-200 object-cover ring-2 ring-white transition hover:-translate-y-0.5 hover:scale-110">
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="mt-3 text-sm text-slate-500">No members yet. Be the first to join!</p>
          <?php endif; ?>
          <?php if ($course['joined']): ?>
            <form method="POST" action="../course_action.php" class="mt-4 border-t border-slate-100 pt-4" onsubmit="return confirm('Leave this course?')">
              <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
              <input type="hidden" name="back" value="<?= $back ?>">
              <button name="action" value="leave" class="text-sm font-medium text-slate-400 transition hover:text-rose-600">Leave course</button>
            </form>
          <?php endif; ?>
        </div>
      </aside>
    </div>
  </main>

  <!-- Post Modal -->
  <div id="postModal" class="modal">
    <div class="modal-panel card w-full max-w-xl overflow-hidden p-0 shadow-2xl">
      <form id="postForm" enctype="multipart/form-data">
        <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
        <input type="file" id="mediaInput" accept="image/*,video/*" multiple class="hidden">

        <div class="flex items-center justify-between gap-3 px-5 pt-5">
          <div>
            <h3 class="text-lg font-bold">New post</h3>
            <p class="flex items-center gap-1.5 text-xs text-slate-500">Sharing to <span class="badge <?= course_soft($course) ?>"><?= icon($course['icon'], 'h-3 w-3') ?><?= htmlspecialchars($course['name']) ?></span></p>
          </div>
          <button type="button" data-close class="btn btn-ghost h-9 w-9 p-0" aria-label="Close"><?= icon('x', 'h-5 w-5') ?></button>
        </div>

        <div class="flex gap-3 px-5 pt-4">
          <img src="<?= $myPic ?>" alt="" class="h-10 w-10 shrink-0 rounded-xl bg-slate-200 object-cover">
          <textarea name="content" id="captionInput" placeholder="What would you like to share with the class?" rows="3" maxlength="2200"
            class="min-h-[96px] w-full resize-none border-0 bg-transparent p-0 pt-2 text-base text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0"></textarea>
        </div>

        <!-- Attached media -->
        <div id="mediaEditor" class="hidden px-5 pt-3">
          <div id="thumbStrip" class="grid grid-cols-4 gap-2 sm:grid-cols-5"></div>
        </div>
        <div id="dropHint" class="mx-5 mt-3 hidden rounded-xl border-2 border-dashed border-brand-300 bg-brand-50 p-4 text-center text-sm font-semibold text-brand-600">Drop to attach</div>

        <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
          <div class="flex items-center gap-1">
            <label for="mediaInput" class="btn btn-ghost cursor-pointer px-3 text-sm"><?= icon('image', 'h-5 w-5 text-emerald-500') ?>Photo / Video</label>
            <span id="mediaCount" class="text-xs text-slate-400"></span>
          </div>
          <div class="flex items-center gap-3">
            <span class="hidden text-xs text-slate-400 sm:inline"><span id="captionCount">0</span>/2,200</span>
            <button type="submit" id="submitPost" class="btn btn-primary"><?= icon('send', 'h-4 w-4') ?><span>Post</span></button>
          </div>
        </div>
        <div id="uploadProgress" class="hidden h-1 bg-slate-100"><div class="h-full w-0 bg-gradient-to-r from-brand-500 to-accent-400 transition-all duration-200"></div></div>
      </form>
    </div>
  </div>

  <!-- Media viewer -->
  <div id="viewer" class="viewer fixed inset-0 z-[80] flex flex-col bg-slate-950/95 text-white backdrop-blur">
    <div class="flex items-center justify-between gap-3 px-4 py-3">
      <p class="text-sm"><span id="viewerAuthor" class="font-semibold"></span> <span id="viewerCount" class="text-white/60"></span></p>
      <button type="button" id="viewerClose" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 transition hover:bg-white/20" aria-label="Close"><?= icon('x', 'h-5 w-5') ?></button>
    </div>
    <div class="relative flex min-h-0 flex-1 items-center justify-center px-4">
      <div id="viewerStage" class="viewer-stage flex h-full w-full items-center justify-center"></div>
      <button type="button" id="viewerPrev" class="absolute left-4 grid h-11 w-11 place-items-center rounded-full bg-white/10 transition hover:scale-110 hover:bg-white/20" aria-label="Previous"><?= icon('chevron-left', 'h-6 w-6') ?></button>
      <button type="button" id="viewerNext" class="absolute right-4 grid h-11 w-11 place-items-center rounded-full bg-white/10 transition hover:scale-110 hover:bg-white/20" aria-label="Next"><?= icon('chevron-right', 'h-6 w-6') ?></button>
    </div>
    <div id="viewerThumbs" class="flex justify-center gap-2 overflow-x-auto px-4 py-4"></div>
  </div>

  <?php if ($isAdmin) course_editor_modal($course, '../course_action.php', $back); ?>

  <script src="../../resource/feed.js"></script>
  <script>
    if (new URLSearchParams(location.search).get("msg") === "deleted") {
      document.addEventListener("DOMContentLoaded", () => UI.toast("Post deleted", "success"));
    }

    // ----- Slideshow -----
    let currentIndex = 0;
    const slides = document.querySelectorAll(".slides");
    const dotsContainer = document.querySelector(".dots");
    slides.forEach((_, i) => {
      const dot = document.createElement("button");
      dot.className = "h-2 rounded-full bg-white/50 transition-all duration-300";
      dot.setAttribute("aria-label", "Slide " + (i + 1));
      dot.addEventListener("click", () => {
        currentIndex = i;
        showSlide(currentIndex);
      });
      dotsContainer.appendChild(dot);
    });
    const dots = dotsContainer.querySelectorAll("button");

    function showSlide(index) {
      slides.forEach((slide, i) => {
        slide.classList.toggle("active", i === index);
        dots[i].classList.toggle("w-6", i === index);
        dots[i].classList.toggle("bg-white", i === index);
        dots[i].classList.toggle("w-2", i !== index);
        dots[i].classList.toggle("bg-white/50", i !== index);
      });
    }

    function changeSlide(step) {
      currentIndex = (currentIndex + step + slides.length) % slides.length;
      showSlide(currentIndex);
    }
    showSlide(0);
    document.querySelector(".prev").addEventListener("click", () => changeSlide(-1));
    document.querySelector(".next").addEventListener("click", () => changeSlide(1));
    setInterval(() => changeSlide(1), 5000);
  </script>
</body>

</html>
