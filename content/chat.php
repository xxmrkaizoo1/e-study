<?php
include '../config.php';
include '../resource/ui.php';
include 'chat_lib.php';
session_start();

$account = require_account($conn, '../');
$rooms = chat_rooms($conn);

$room = null;
foreach ($rooms as $r) {
    if ($r['slug'] === ($_GET['room'] ?? '')) $room = $r;
}

$messages = $room ? chat_fetch($conn, $room['id'], $account) : [];
$online = $room ? chat_presence($conn, $room['id'], $account) : [];

$tones = [
    'accent' => 'bg-accent-50 text-accent-600',
    'brand' => 'bg-brand-50 text-brand-600',
    'emerald' => 'bg-emerald-50 text-emerald-600',
    'rose' => 'bg-rose-50 text-rose-600',
];
$tone = fn($r) => $tones[$r['color']] ?? $tones['brand'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head($room ? $room['name'] : 'Public chat zone'); ?>
    <style>
        @keyframes msg-in { from { opacity: 0; transform: translateY(10px) scale(.97); } }
        .msg-in { animation: msg-in .35s cubic-bezier(.2, .8, .2, 1); }
        #messages { scroll-behavior: smooth; overscroll-behavior: contain; }
        #messages a { text-decoration: underline; text-underline-offset: 2px; }
    </style>
</head>

<body class="overflow-hidden">
    <?php ui_nav('../', $account, $account['is_admin'], 'chat'); ?>

    <main class="mx-auto max-w-6xl px-4 py-4 sm:px-6 sm:py-6">
        <div class="card reveal flex h-[calc(100dvh-9.5rem)] min-h-[480px] overflow-hidden md:h-[calc(100dvh-7.5rem)]">

            <!-- Rooms -->
            <aside class="<?= $room ? 'hidden md:flex' : 'flex' ?> w-full shrink-0 flex-col border-r border-slate-100 md:w-80">
                <div class="border-b border-slate-100 p-5">
                    <h1 class="text-lg font-extrabold">Public chat zone</h1>
                    <p class="text-sm text-slate-500">Open discussions for everyone</p>
                </div>
                <nav class="flex-1 space-y-1 overflow-y-auto p-3" data-stagger>
                    <?php foreach ($rooms as $r): $active = $room && $room['id'] === $r['id']; ?>
                        <a href="chat.php?room=<?= urlencode($r['slug']) ?>"
                            class="group relative flex items-center gap-3 rounded-xl p-3 transition <?= $active ? 'bg-brand-50' : 'hover:bg-slate-50' ?>">
                            <?php if ($active): ?><span class="absolute inset-y-3 left-0 w-1 rounded-r-full bg-brand-600"></span><?php endif; ?>
                            <span class="relative grid h-11 w-11 shrink-0 place-items-center rounded-xl transition duration-300 group-hover:scale-110 <?= $tone($r) ?>">
                                <?= icon($r['icon']) ?>
                                <?php if ($r['online'] > 0): ?><span class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white bg-emerald-500"></span><?php endif; ?>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="truncate font-semibold <?= $active ? 'text-brand-700' : 'text-slate-900' ?>"><?= htmlspecialchars($r['name']) ?></span>
                                    <?php if ($r['last_at']): ?><span class="shrink-0 text-xs text-slate-400"><?= date(date('Y-m-d') === date('Y-m-d', strtotime($r['last_at'])) ? 'H:i' : 'M d', strtotime($r['last_at'])) ?></span><?php endif; ?>
                                </span>
                                <span class="block truncate text-sm text-slate-500"><?= htmlspecialchars($r['last_message'] ?? $r['description']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </aside>

            <?php if (!$room): ?>
                <!-- No room picked (desktop) -->
                <section class="hidden flex-1 flex-col items-center justify-center bg-slate-50/60 p-10 text-center md:flex">
                    <span class="grid h-20 w-20 place-items-center rounded-3xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-xl shadow-brand-600/30 animate-float"><?= icon('message', 'h-10 w-10') ?></span>
                    <h2 class="mt-6 text-2xl font-extrabold">Pick a room to start chatting</h2>
                    <p class="mt-2 max-w-sm text-slate-500">Messages appear live for everyone in the room. Be kind and keep it helpful!</p>
                    <div class="mt-8 grid w-full max-w-md grid-cols-2 gap-3" data-stagger>
                        <?php foreach ($rooms as $r): ?>
                            <a href="chat.php?room=<?= urlencode($r['slug']) ?>" class="card card-hover flex items-center gap-3 p-3 text-left">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg <?= $tone($r) ?>"><?= icon($r['icon'], 'h-4 w-4') ?></span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-slate-900"><?= htmlspecialchars($r['name']) ?></span>
                                    <span class="block text-xs text-slate-500"><?= plural_count($r['message_count'], 'message') ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php else: ?>
                <!-- Conversation -->
                <section class="flex min-w-0 flex-1 flex-col">
                    <header class="flex items-center gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                        <a href="chat.php" class="btn btn-ghost -ml-2 p-2 md:hidden" aria-label="All rooms"><?= icon('chevron-left', 'h-5 w-5') ?></a>
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl <?= $tone($room) ?>"><?= icon($room['icon']) ?></span>
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate font-bold"><?= htmlspecialchars($room['name']) ?></h2>
                            <p class="truncate text-xs text-slate-500"><?= htmlspecialchars($room['description']) ?></p>
                        </div>
                        <div class="relative">
                            <button type="button" data-dropdown="onlineMenu" class="flex items-center gap-2 rounded-full py-1 pl-1 pr-3 transition hover:bg-slate-100">
                                <span id="onlineAvatars" class="flex -space-x-2"></span>
                                <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span></span>
                                <span class="whitespace-nowrap text-xs font-semibold text-slate-600"><span id="onlineCount">0</span> online</span>
                            </button>
                            <div id="onlineMenu" class="dropdown card absolute right-0 z-20 mt-2 max-h-72 w-56 overflow-y-auto p-2 shadow-xl">
                                <p class="px-2 pb-1 pt-1 text-xs font-semibold uppercase tracking-wide text-slate-400">In this room now</p>
                                <div id="onlineList"></div>
                            </div>
                        </div>
                    </header>

                    <div class="relative min-h-0 flex-1">
                        <div id="messages" class="h-full overflow-y-auto bg-slate-50/60 px-3 py-4 sm:px-5">
                            <div class="mb-4 text-center">
                                <button id="loadEarlier" class="btn btn-outline hidden py-1.5 text-xs">Load earlier messages</button>
                            </div>
                            <div id="messageList"></div>
                        </div>
                        <button id="jumpLatest" class="btn btn-primary absolute bottom-4 left-1/2 -translate-x-1/2 translate-y-4 rounded-full py-2 text-xs opacity-0 pointer-events-none transition-all duration-300">
                            <?= icon('chevron-down', 'h-4 w-4') ?> <span id="jumpLabel">New messages</span>
                        </button>
                    </div>

                    <!-- Composer -->
                    <form id="composer" class="border-t border-slate-100 p-3 sm:p-4">
                        <div class="flex items-end gap-2">
                            <div class="relative">
                                <button type="button" data-dropdown="emojiMenu" class="btn btn-ghost h-11 w-11 p-0 text-xl" aria-label="Emoji">😊</button>
                                <div id="emojiMenu" class="dropdown card absolute bottom-full left-0 z-20 mb-2 grid w-64 grid-cols-8 gap-1 p-2 shadow-xl" style="transform-origin: bottom left">
                                    <?php foreach (['😀', '😂', '😊', '😍', '🤔', '😮', '😢', '😎', '👍', '👏', '🙏', '💪', '🔥', '🎉', '💡', '✅', '❤️', '💯', '📚', '💻', '🚀', '⭐', '👀', '🙌'] as $e): ?>
                                        <button type="button" data-emoji="<?= $e ?>" class="grid h-7 w-7 place-items-center rounded-lg text-lg transition hover:scale-125 hover:bg-slate-100"><?= $e ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="relative flex-1">
                                <textarea id="messageInput" rows="1" maxlength="<?= CHAT_MAX_LENGTH ?>" placeholder="Message <?= htmlspecialchars($room['name']) ?>…"
                                    class="field max-h-36 resize-none py-3 pr-14"></textarea>
                                <span id="charCount" class="pointer-events-none absolute bottom-3 right-3 hidden text-xs text-slate-400"></span>
                            </div>
                            <button type="submit" id="sendBtn" class="btn btn-primary h-11 w-11 shrink-0 p-0" aria-label="Send"><?= icon('send', 'h-5 w-5') ?></button>
                        </div>
                        <p class="mt-1.5 hidden px-14 text-xs text-slate-400 sm:block"><b>Enter</b> to send · <b>Shift + Enter</b> for a new line</p>
                    </form>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <?php if ($room): ?>
        <script>
            const ROOM = <?= (int) $room['id'] ?>;
            const PAGE_SIZE = <?= CHAT_PAGE_SIZE ?>;
            const MAX_LEN = <?= CHAT_MAX_LENGTH ?>;
            const TRASH = <?= json_encode(icon('trash', 'h-3.5 w-3.5')) ?>;
            let msgs = <?= json_encode($messages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
            let fresh = new Set(); // ids to animate on next render
            let unseen = 0;

            const box = document.getElementById('messages');
            const list = document.getElementById('messageList');
            const input = document.getElementById('messageInput');
            const api = (params, body) => fetch('chat_api.php' + (body ? '' : '?' + new URLSearchParams(params)), body ? { method: 'POST', body } : {}).then(r => r.json());

            const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' } [c]));
            const linkify = s => s.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>');

            function dayLabel(date) {
                const d = new Date(date + 'T00:00:00'), today = new Date();
                today.setHours(0, 0, 0, 0);
                const diff = Math.round((today - d) / 86400000);
                if (diff === 0) return 'Today';
                if (diff === 1) return 'Yesterday';
                return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short', year: d.getFullYear() === today.getFullYear() ? undefined : 'numeric' });
            }

            function messageHTML(m, first) {
                const bubble = m.mine ?
                    'bg-brand-600 text-white ' + (first ? 'rounded-tr-md' : 'rounded-r-md') :
                    'border border-slate-200 bg-white text-slate-800 ' + (first ? 'rounded-tl-md' : 'rounded-l-md');
                const avatar = !m.mine ? `<div class="w-8 shrink-0">${first ? `<img src="${esc(m.avatar)}" alt="" class="h-8 w-8 rounded-full bg-slate-200 object-cover">` : ''}</div>` : '';
                const name = first && !m.mine ? `<p class="mb-1 flex items-center gap-1.5 px-1 text-xs font-semibold text-slate-600">${esc(m.username)}${m.is_admin ? '<span class="badge bg-brand-100 px-1.5 py-0 text-[10px] text-brand-700">Admin</span>' : ''}</p>` : '';
                const del = m.can_delete ? `<button type="button" data-del="${m.id}" title="Delete" class="rounded-lg p-1.5 text-slate-400 opacity-0 transition hover:bg-rose-50 hover:text-rose-600 group-hover:opacity-100 focus:opacity-100">${TRASH}</button>` : '';
                return `
                <div class="msg group flex items-start gap-2 ${m.mine ? 'flex-row-reverse' : ''} ${first ? 'mt-4' : 'mt-0.5'} ${fresh.has(m.id) ? 'msg-in' : ''}" data-id="${m.id}">
                  ${avatar}
                  <div class="flex max-w-[80%] flex-col sm:max-w-[70%] ${m.mine ? 'items-end' : 'items-start'}">
                    ${name}
                    <div class="flex items-center gap-1 ${m.mine ? 'flex-row-reverse' : ''}">
                      <div class="whitespace-pre-wrap break-words rounded-2xl px-3.5 py-2 text-sm leading-relaxed shadow-sm ${bubble}">${linkify(esc(m.message))}<span class="ml-2 inline-block translate-y-0.5 text-[10px] ${m.mine ? 'text-brand-200' : 'text-slate-400'}">${m.time}</span></div>
                      ${del}
                    </div>
                  </div>
                </div>`;
            }

            function render() {
                let html = '', prev = null;
                if (!msgs.length) {
                    html = `<div class="flex flex-col items-center py-16 text-center text-slate-500">
                      <span class="grid h-14 w-14 place-items-center rounded-full bg-white text-3xl shadow-soft animate-float">👋</span>
                      <p class="mt-4 font-semibold text-slate-700">No messages yet</p><p class="text-sm">Say hello and start the conversation!</p></div>`;
                }
                msgs.forEach((m, i) => {
                    if (!prev || prev.date !== m.date) {
                        html += `<div class="my-5 flex items-center gap-3 text-xs font-semibold text-slate-400"><span class="h-px flex-1 bg-slate-200"></span>${dayLabel(m.date)}<span class="h-px flex-1 bg-slate-200"></span></div>`;
                        prev = null;
                    }
                    const first = !prev || prev.author !== m.author;
                    html += messageHTML(m, first);
                    prev = m;
                });
                list.innerHTML = html;
                fresh.clear();
            }

            const nearBottom = () => box.scrollHeight - box.scrollTop - box.clientHeight < 120;
            function scrollToBottom(smooth = true) {
                box.style.scrollBehavior = smooth ? 'smooth' : 'auto';
                box.scrollTop = box.scrollHeight;
            }

            const jump = document.getElementById('jumpLatest');
            function showJump(show) {
                jump.classList.toggle('opacity-0', !show);
                jump.classList.toggle('pointer-events-none', !show);
                jump.classList.toggle('translate-y-4', !show);
                document.getElementById('jumpLabel').textContent = unseen ? `${unseen} new message${unseen > 1 ? 's' : ''}` : 'Jump to latest';
            }
            jump.addEventListener('click', () => scrollToBottom());

            // Stay pinned to the newest message while layout settles (fonts, styles, images),
            // until the user scrolls up themselves.
            let pinned = true;
            box.addEventListener('scroll', () => {
                if (nearBottom()) {
                    pinned = true;
                    unseen = 0;
                }
                showJump(!nearBottom());
            });
            // Only real user input can unpin (layout changes also fire scroll events)
            ['wheel', 'touchmove', 'keydown', 'mousedown'].forEach(ev =>
                box.addEventListener(ev, () => setTimeout(() => pinned = nearBottom(), 50), { passive: true }));
            const keepPinned = new ResizeObserver(() => pinned && scrollToBottom(false));
            keepPinned.observe(list);
            keepPinned.observe(box);

            function addMessages(newOnes, fromMe = false) {
                newOnes = newOnes.filter(m => !msgs.some(x => x.id === m.id));
                if (!newOnes.length) return;
                const stick = fromMe || nearBottom();
                newOnes.forEach(m => fresh.add(m.id));
                msgs = msgs.concat(newOnes);
                render();
                if (stick) scrollToBottom();
                else {
                    unseen += newOnes.length;
                    showJump(true);
                }
            }

            // ----- Online list -----
            function renderOnline(online) {
                document.getElementById('onlineCount').textContent = online.length;
                document.getElementById('onlineAvatars').innerHTML = online.slice(0, 3).map(p =>
                    `<img src="${esc(p.avatar)}" title="${esc(p.username)}" class="h-7 w-7 rounded-full bg-slate-200 object-cover ring-2 ring-white">`).join('');
                document.getElementById('onlineList').innerHTML = online.map(p =>
                    `<div class="flex items-center gap-2 rounded-lg px-2 py-1.5"><span class="relative"><img src="${esc(p.avatar)}" class="h-7 w-7 rounded-full bg-slate-200 object-cover"><span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-emerald-500"></span></span><span class="truncate text-sm font-medium text-slate-700">${esc(p.username)}</span></div>`).join('');
            }

            // ----- Live updates (polling) -----
            let pollTimer;
            async function poll() {
                clearTimeout(pollTimer);
                try {
                    const lastId = msgs.length ? msgs[msgs.length - 1].id : 0;
                    const firstId = msgs.length ? msgs[0].id : 0;
                    const data = await api({ action: 'poll', room: ROOM, after: lastId, since: firstId });
                    if (data.success) {
                        if (firstId) {
                            const alive = new Set(data.alive);
                            const before = msgs.length;
                            msgs = msgs.filter(m => alive.has(m.id) || m.id > lastId);
                            if (msgs.length !== before) render();
                        }
                        addMessages(data.messages);
                        renderOnline(data.online);
                    }
                } catch (e) {}
                pollTimer = setTimeout(poll, document.hidden ? 15000 : 3000);
            }
            document.addEventListener('visibilitychange', () => !document.hidden && poll());

            // ----- Sending -----
            const composer = document.getElementById('composer');
            const counter = document.getElementById('charCount');
            function autosize() {
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 144) + 'px';
                const left = MAX_LEN - input.value.length;
                counter.textContent = left;
                counter.classList.toggle('hidden', left > 100);
                counter.classList.toggle('text-rose-500', left < 20);
            }
            input.addEventListener('input', autosize);
            input.addEventListener('keydown', e => {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    composer.requestSubmit();
                }
            });
            composer.addEventListener('submit', async e => {
                e.preventDefault();
                const text = input.value.trim();
                if (!text) {
                    input.classList.add('shake');
                    return setTimeout(() => input.classList.remove('shake'), 500);
                }
                const btn = document.getElementById('sendBtn');
                btn.disabled = true;
                const body = new FormData();
                body.append('action', 'send');
                body.append('room', ROOM);
                body.append('message', text);
                try {
                    const data = await api(null, body);
                    if (!data.success) return UI.toast(data.error || 'Could not send', 'error');
                    input.value = '';
                    autosize();
                    addMessages([data.message], true);
                } catch (err) {
                    UI.toast('Connection problem, please try again', 'error');
                } finally {
                    btn.disabled = false;
                    input.focus();
                }
            });

            document.querySelectorAll('[data-emoji]').forEach(b => b.addEventListener('click', () => {
                const pos = input.selectionStart ?? input.value.length;
                input.value = input.value.slice(0, pos) + b.dataset.emoji + input.value.slice(input.selectionEnd ?? pos);
                input.focus();
                input.selectionStart = input.selectionEnd = pos + b.dataset.emoji.length;
                autosize();
            }));

            // ----- Delete -----
            list.addEventListener('click', async e => {
                const btn = e.target.closest('[data-del]');
                if (!btn || !confirm('Delete this message?')) return;
                const body = new FormData();
                body.append('action', 'delete');
                body.append('id', btn.dataset.del);
                const data = await api(null, body).catch(() => null);
                if (!data?.success) return UI.toast('Could not delete message', 'error');
                const el = btn.closest('.msg');
                el.style.transition = 'opacity .25s, transform .25s';
                el.style.opacity = 0;
                el.style.transform = 'scale(.95)';
                setTimeout(() => {
                    msgs = msgs.filter(m => m.id !== +btn.dataset.del);
                    render();
                }, 250);
            });

            // ----- Older messages -----
            const earlier = document.getElementById('loadEarlier');
            earlier.classList.toggle('hidden', msgs.length < PAGE_SIZE);
            earlier.addEventListener('click', async () => {
                earlier.disabled = true;
                const data = await api({ action: 'history', room: ROOM, before: msgs[0].id });
                earlier.disabled = false;
                if (!data.success) return;
                const oldHeight = box.scrollHeight;
                msgs = data.messages.concat(msgs);
                render();
                box.style.scrollBehavior = 'auto';
                box.scrollTop = box.scrollHeight - oldHeight;
                earlier.classList.toggle('hidden', data.messages.length < PAGE_SIZE);
            });

            render();
            renderOnline(<?= json_encode($online, JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            scrollToBottom(false);
            input.focus();
            pollTimer = setTimeout(poll, 3000);
        </script>
    <?php endif; ?>
</body>

</html>
