<?php
// Renders course feed posts, media gallery tiles and comments. Used by course.php
// and the AJAX endpoints, so a post looks the same whether it was loaded with the
// page or just created.

function time_ago($datetime)
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M d, Y', strtotime($datetime));
}

function plural($n, $word)
{
    return $n . ' ' . $word . ($n === 1 ? '' : 's');
}

function avatar_url($pic, $type)
{
    return '../../uploads/' . ($type === 'admin' ? 'admin/' : '') . htmlspecialchars($pic ?: 'default.png');
}

// Media for several posts at once: [post_id => [media rows in order]]
function post_media_for($conn, $postIds)
{
    if (!$postIds) return [];
    $ids = implode(',', array_map('intval', $postIds));
    $map = [];
    foreach ($conn->query("SELECT post_id, path, type, width, height FROM post_media WHERE post_id IN ($ids) ORDER BY post_id, sort_order, id") as $m) {
        $map[$m['post_id']][] = $m;
    }
    return $map;
}

// Width / height of one item, clamped so very tall or very wide media still fit nicely.
function media_ratio($m, $min = 0.8, $max = 1.91)
{
    if (empty($m['width']) || empty($m['height'])) return 1;
    return round(max($min, min($max, $m['width'] / $m['height'])), 3);
}

// $c: id, account_id, account_type, comment, created_at, username, profile_pic
function render_comment($c, $account)
{
    $canDelete = $account['is_admin'] || ($c['account_type'] === 'user' && $account['type'] === 'user' && (int) $c['account_id'] === (int) $account['id']);
    ob_start(); ?>
    <div class="comment group flex gap-3 transition-all duration-300" data-comment="<?= $c['id'] ?>">
        <img src="<?= avatar_url($c['profile_pic'], $c['account_type']) ?>" alt="" class="h-8 w-8 shrink-0 rounded-lg bg-slate-200 object-cover">
        <div class="min-w-0 flex-1">
            <div class="inline-block max-w-full rounded-2xl rounded-tl-sm bg-slate-100 px-3.5 py-2">
                <p class="flex items-center gap-1.5 text-xs font-semibold text-slate-900">
                    <?= htmlspecialchars($c['username'] ?? 'Unknown') ?>
                    <?php if ($c['account_type'] === 'admin'): ?><span class="badge bg-brand-100 px-1.5 py-0 text-[10px] text-brand-700">Admin</span><?php endif; ?>
                </p>
                <p class="whitespace-pre-line break-words text-sm text-slate-700"><?= htmlspecialchars($c['comment']) ?></p>
            </div>
            <div class="mt-1 flex items-center gap-3 px-2 text-xs text-slate-400">
                <span><?= time_ago($c['created_at']) ?></span>
                <?php if ($canDelete): ?>
                    <button type="button" data-delete-comment="<?= $c['id'] ?>" class="font-medium opacity-0 transition hover:text-rose-600 group-hover:opacity-100 focus:opacity-100">Delete</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php return ob_get_clean();
}

function play_badge($size = 'h-12 w-12')
{
    return '<span class="pointer-events-none absolute inset-0 grid place-items-center"><span class="grid ' . $size . ' place-items-center rounded-full bg-white/90 text-slate-900 shadow-lg backdrop-blur transition group-hover/tile:scale-110">' . icon('play', 'ml-0.5 h-1/2 w-1/2 fill-current') . '</span></span>';
}

// Collage of a post's media inside the card: 1 / 2 / 3 / 4+ layouts. Click opens the viewer.
function render_media_mosaic($media)
{
    $n = count($media);

    // A single video plays right in the feed
    if ($n === 1 && $media[0]['type'] === 'video') {
        $src = '../../' . htmlspecialchars($media[0]['path']);
        $ratio = $media[0]['width'] ? media_ratio($media[0], 0.8, 1.78) : 1.78; // unknown size: assume 16:9
        return '<div class="px-4"><video src="' . $src . '#t=0.1" controls playsinline preload="metadata" class="w-full rounded-2xl bg-black" style="aspect-ratio: ' . $ratio . '"></video></div>';
    }

    $layout = match (true) {
        $n === 1 => '',
        $n === 2 => 'grid-cols-2',
        default => 'grid-cols-2 grid-rows-2',
    };
    $ratio = $n === 1 ? media_ratio($media[0]) : ($n === 2 ? 1.6 : 1.33);
    ob_start(); ?>
    <div class="px-4">
        <div class="mosaic grid <?= $layout ?> gap-1.5 overflow-hidden rounded-2xl" style="aspect-ratio: <?= $ratio ?>">
            <?php foreach (array_slice($media, 0, 4) as $i => $m): $src = '../../' . htmlspecialchars($m['path']); ?>
                <button type="button" data-lightbox="<?= $i ?>" class="group/tile relative overflow-hidden bg-slate-200 <?= $n === 3 && $i === 0 ? 'row-span-2' : '' ?>" aria-label="Open photo <?= $i + 1 ?>">
                    <?php if ($m['type'] === 'video'): ?>
                        <video src="<?= $src ?>#t=0.1" muted playsinline preload="metadata" class="h-full w-full object-cover"></video>
                        <?= play_badge($n === 1 ? 'h-14 w-14' : 'h-10 w-10') ?>
                    <?php else: ?>
                        <img src="<?= $src ?>" alt="" loading="lazy" draggable="false" class="h-full w-full object-cover transition duration-500 group-hover/tile:scale-105">
                    <?php endif; ?>
                    <?php if ($i === 3 && $n > 4): ?>
                        <span class="absolute inset-0 grid place-items-center bg-slate-900/55 text-3xl font-extrabold text-white backdrop-blur-[2px]">+<?= $n - 4 ?></span>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
<?php return ob_get_clean();
}

function likes_summary($count)
{
    return $count
        ? '<span class="grid h-5 w-5 place-items-center rounded-full bg-gradient-to-br from-rose-400 to-rose-600 text-white shadow-sm">' . icon('heart', 'h-3 w-3 fill-current') . '</span><span>' . $count . '</span>'
        : '<span>No likes yet</span>';
}

// $row: post_id, content, created_at, poster_type, username, profile_pic, like_count, liked
function render_post($row, $comments, $account, $media = [])
{
    $liked = !empty($row['liked']);
    $likeCount = (int) $row['like_count'];
    $commentCount = count($comments);
    $content = (string) $row['content'];
    $id = (int) $row['post_id'];
    // Short text-only posts get a highlighted card
    $highlight = !$media && $content !== '' && mb_strlen($content) <= 140 && substr_count($content, "\n") < 3;
    $lightbox = array_map(fn($m) => ['src' => '../../' . $m['path'], 'type' => $m['type']], $media);
    ob_start(); ?>
    <article id="post-<?= $id ?>" class="post card mx-auto w-full max-w-2xl overflow-hidden transition duration-300 hover:shadow-lg" data-post="<?= $id ?>"
        data-media='<?= htmlspecialchars(json_encode($lightbox), ENT_QUOTES) ?>' data-author="<?= htmlspecialchars($row['username'] ?? '') ?>">
        <!-- Header -->
        <div class="flex items-center justify-between gap-3 px-5 pt-4">
            <div class="flex min-w-0 items-center gap-3">
                <img src="<?= avatar_url($row['profile_pic'], $row['poster_type']) ?>" class="h-11 w-11 shrink-0 rounded-xl bg-slate-200 object-cover shadow-sm" alt="">
                <div class="min-w-0">
                    <p class="flex items-center gap-1.5 truncate font-semibold text-slate-900">
                        <?= htmlspecialchars($row['username'] ?? 'Unknown') ?>
                        <?php if ($row['poster_type'] === 'admin'): ?><span class="badge bg-brand-100 text-brand-700"><?= icon('shield', 'h-3 w-3') ?>Lecturer</span><?php endif; ?>
                    </p>
                    <p class="flex items-center gap-1.5 text-xs text-slate-500">
                        <span title="<?= date('M d, Y · H:i', strtotime($row['created_at'])) ?>"><?= time_ago($row['created_at']) ?></span>
                        <?php if ($media): ?>
                            <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                            <span class="flex items-center gap-1"><?= icon(count($media) === 1 && $media[0]['type'] === 'video' ? 'play' : 'image', 'h-3 w-3') ?><?= count($media) > 1 ? count($media) . ' items' : ($media[0]['type'] === 'video' ? 'Video' : 'Photo') ?></span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="relative">
                <button type="button" data-post-menu class="btn btn-ghost h-9 w-9 p-0" aria-label="More options"><?= icon('more', 'h-5 w-5') ?></button>
                <div class="post-menu dropdown card absolute right-0 z-20 mt-1 w-44 p-1.5 shadow-xl">
                    <button type="button" data-copy-link class="menu-item"><?= icon('link', 'h-4 w-4') ?>Copy link</button>
                    <?php if ($account['is_admin']): ?>
                        <form method="POST" action="delete_post.php" onsubmit="return confirm('Delete this post and its photos/videos?');">
                            <input type="hidden" name="post_id" value="<?= $id ?>">
                            <button type="submit" class="menu-item text-rose-600 hover:bg-rose-50 hover:text-rose-700"><?= icon('trash', 'h-4 w-4') ?>Delete post</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Text first, then media -->
        <?php if ($highlight): ?>
            <div class="highlight-post mx-4 mt-4 grid min-h-[150px] place-items-center rounded-2xl bg-gradient-to-br from-brand-50 via-white to-accent-50 p-6 text-center ring-1 ring-brand-100">
                <p class="whitespace-pre-line break-words text-xl font-semibold leading-snug text-slate-800"><?= htmlspecialchars($content) ?></p>
            </div>
        <?php elseif ($content !== ''): ?>
            <div class="caption px-5 pt-3">
                <p class="caption-text line-clamp-4 whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-700"><?= htmlspecialchars($content) ?></p>
                <button type="button" class="caption-more hidden text-sm font-semibold text-brand-600 hover:text-brand-700">Read more</button>
            </div>
        <?php endif; ?>

        <?php if ($media): ?>
            <div class="mt-3"><?= render_media_mosaic($media) ?></div>
        <?php endif; ?>

        <!-- Summary -->
        <div class="flex items-center justify-between px-5 pt-3 text-xs text-slate-500">
            <span class="likes-stat flex items-center gap-1.5" data-likes="<?= $likeCount ?>"><?= likes_summary($likeCount) ?></span>
            <button type="button" data-comments="<?= $id ?>" class="view-comments hover:text-slate-700 hover:underline">
                <span class="comment-count" data-n="<?= $commentCount ?>"><?= plural($commentCount, 'comment') ?></span>
            </button>
        </div>

        <!-- Actions -->
        <div class="mx-3 mt-2 grid grid-cols-3 gap-1 border-t border-slate-100 py-1.5">
            <button type="button" data-like="<?= $id ?>" class="like-btn btn btn-ghost relative text-sm <?= $liked ? 'liked text-rose-600' : '' ?>">
                <?= icon('heart', 'heart-icon h-5 w-5 ' . ($liked ? 'fill-current' : '')) ?><span class="like-label"><?= $liked ? 'Liked' : 'Like' ?></span>
            </button>
            <button type="button" data-comments="<?= $id ?>" class="btn btn-ghost text-sm"><?= icon('message', 'h-5 w-5') ?>Comment</button>
            <button type="button" data-copy-link class="btn btn-ghost text-sm"><?= icon('link', 'h-5 w-5') ?>Share</button>
        </div>

        <!-- Comments (collapsible) -->
        <div class="comments-panel grid grid-rows-[0fr] transition-[grid-template-rows] duration-300 ease-out">
            <div class="overflow-hidden">
                <div class="space-y-3 border-t border-slate-100 bg-slate-50/60 p-4">
                    <div class="comment-list space-y-3">
                        <?php foreach ($comments as $c) echo render_comment($c, $account); ?>
                    </div>
                    <form class="comment-form flex items-center gap-2" data-post-id="<?= $id ?>">
                        <img src="<?= avatar_url($account['profile_pic'], $account['type']) ?>" alt="" class="h-8 w-8 shrink-0 rounded-lg bg-slate-200 object-cover">
                        <input name="comment" maxlength="1000" autocomplete="off" placeholder="Write a comment…" class="field rounded-full py-2">
                        <button type="submit" class="btn btn-primary h-9 w-9 shrink-0 rounded-full p-0" aria-label="Send"><?= icon('send', 'h-4 w-4') ?></button>
                    </form>
                </div>
            </div>
        </div>
    </article>
<?php return ob_get_clean();
}

// Media tab: one masonry tile per photo/video of a post
function render_gallery_items($row, $media)
{
    ob_start();
    foreach ($media as $i => $m):
        $src = '../../' . htmlspecialchars($m['path']); ?>
        <button type="button" data-gallery-post="<?= (int) $row['post_id'] ?>" data-index="<?= $i ?>"
            class="group/tile relative mb-3 block w-full break-inside-avoid overflow-hidden rounded-xl bg-slate-200 shadow-sm"
            style="aspect-ratio: <?= media_ratio($m, 0.6, 2) ?>">
            <?php if ($m['type'] === 'video'): ?>
                <video src="<?= $src ?>#t=0.1" muted playsinline preload="metadata" class="h-full w-full object-cover"></video>
                <?= play_badge('h-10 w-10') ?>
            <?php else: ?>
                <img src="<?= $src ?>" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover/tile:scale-105">
            <?php endif; ?>
            <span class="absolute inset-x-0 bottom-0 flex items-center gap-2 bg-gradient-to-t from-black/70 to-transparent p-3 text-left text-xs font-semibold text-white opacity-0 transition group-hover/tile:opacity-100">
                <?= htmlspecialchars($row['username'] ?? '') ?> · <?= time_ago($row['created_at']) ?>
            </span>
        </button>
    <?php endforeach;
    return ob_get_clean();
}
