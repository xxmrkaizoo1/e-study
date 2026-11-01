<?php
include '../config.php';
include '../resource/ui.php';
session_start();

$account = require_account($conn, '../');

$colors = [
    'brand' => ['bg-brand-50 border-brand-200', 'bg-brand-500'],
    'accent' => ['bg-accent-50 border-accent-200', 'bg-accent-400'],
    'emerald' => ['bg-emerald-50 border-emerald-200', 'bg-emerald-500'],
    'rose' => ['bg-rose-50 border-rose-200', 'bg-rose-500'],
    'sky' => ['bg-sky-50 border-sky-200', 'bg-sky-500'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'save') {
        $title = mb_substr(trim($_POST['title'] ?? ''), 0, 150);
        $body = trim($_POST['body'] ?? '');
        $color = isset($colors[$_POST['color'] ?? '']) ? $_POST['color'] : 'brand';

        if ($title === '') {
            flash('error', 'Give your note a title.');
        } elseif ($id) {
            $stmt = $conn->prepare("UPDATE notes SET title = ?, body = ?, color = ? WHERE id = ? AND owner_id = ? AND owner_type = ?");
            $stmt->bind_param('sssiis', $title, $body, $color, $id, $account['id'], $account['type']);
            $stmt->execute();
            flash('success', 'Note updated');
        } else {
            $stmt = $conn->prepare("INSERT INTO notes (owner_id, owner_type, title, body, color) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('issss', $account['id'], $account['type'], $title, $body, $color);
            $stmt->execute();
            flash('success', 'Note saved ✨');
        }
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM notes WHERE id = ? AND owner_id = ? AND owner_type = ?");
        $stmt->bind_param('iis', $id, $account['id'], $account['type']);
        $stmt->execute();
        flash('success', 'Note deleted');
    }
    header('Location: notes.php');
    exit();
}

$stmt = $conn->prepare("SELECT id, title, body, color, updated_at FROM notes WHERE owner_id = ? AND owner_type = ? ORDER BY updated_at DESC");
$stmt->bind_param('is', $account['id'], $account['type']);
$stmt->execute();
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('My notes'); ?>
</head>

<body>
    <?php ui_nav('../', $account, $account['is_admin'], 'notes'); ?>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <div class="reveal flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-extrabold">My notes</h1>
                <p class="mt-1 text-slate-500">Quick study notes, only visible to you.</p>
            </div>
            <div class="flex gap-2">
                <label class="relative flex-1 sm:w-64">
                    <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-400"><?= icon('search', 'h-4 w-4') ?></span>
                    <input type="search" id="search" placeholder="Search notes…" class="field py-2.5 pl-9">
                </label>
                <button type="button" onclick="openNote()" class="btn btn-primary shrink-0"><?= icon('plus', 'h-4 w-4') ?> New note</button>
            </div>
        </div>

        <?php if (!$notes): ?>
            <div class="reveal card mt-8 p-12 text-center">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-accent-100 text-accent-600 animate-float"><?= icon('pencil', 'h-8 w-8') ?></span>
                <h2 class="mt-5 text-xl font-bold">No notes yet</h2>
                <p class="mt-1 text-slate-500">Capture ideas, summaries and reminders for your classes.</p>
                <button type="button" onclick="openNote()" class="btn btn-primary mt-6"><?= icon('plus', 'h-4 w-4') ?> Write your first note</button>
            </div>
        <?php else: ?>
            <div id="notesGrid" class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-stagger>
                <?php foreach ($notes as $note): [$tone, $dot] = $colors[$note['color']] ?? $colors['brand']; ?>
                    <article class="note card-hover group relative flex cursor-pointer flex-col rounded-2xl border p-5 <?= $tone ?>"
                        data-note='<?= htmlspecialchars(json_encode($note), ENT_QUOTES) ?>' onclick="openNote(JSON.parse(this.dataset.note))">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-bold leading-snug"><?= htmlspecialchars($note['title']) ?></h3>
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full <?= $dot ?>"></span>
                        </div>
                        <p class="mt-2 line-clamp-6 flex-1 whitespace-pre-line text-sm leading-relaxed text-slate-600"><?= htmlspecialchars($note['body']) ?></p>
                        <div class="mt-4 flex items-center justify-between text-xs text-slate-400">
                            <span>Edited <?= date('M d, H:i', strtotime($note['updated_at'])) ?></span>
                            <form method="POST" onclick="event.stopPropagation()" onsubmit="return confirm('Delete this note?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $note['id'] ?>">
                                <button class="rounded-lg p-1.5 opacity-0 transition hover:bg-white hover:text-rose-600 group-hover:opacity-100 focus:opacity-100" title="Delete"><?= icon('trash', 'h-4 w-4') ?></button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p id="noResults" class="mt-10 hidden text-center text-slate-500">No notes match your search.</p>
        <?php endif; ?>
    </main>

    <!-- Note editor -->
    <div id="noteModal" class="modal">
        <form method="POST" class="modal-panel card w-full max-w-lg space-y-4 p-6 shadow-2xl">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="noteId">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold" id="noteHeading">New note</h3>
                <button type="button" data-close class="btn btn-ghost p-2" aria-label="Close"><?= icon('x', 'h-5 w-5') ?></button>
            </div>
            <input name="title" id="noteTitle" required maxlength="150" placeholder="Title" class="field text-base font-semibold">
            <textarea name="body" id="noteBody" rows="8" placeholder="Start writing…" class="field resize-y"></textarea>
            <div class="flex items-center justify-between">
                <div class="flex gap-2" role="radiogroup" aria-label="Colour">
                    <?php foreach ($colors as $name => [, $dot]): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="color" value="<?= $name ?>" class="peer sr-only" <?= $name === 'brand' ? 'checked' : '' ?>>
                            <span class="block h-7 w-7 rounded-full <?= $dot ?> ring-2 ring-transparent ring-offset-2 transition peer-checked:scale-110 peer-checked:ring-slate-400 peer-focus-visible:ring-slate-400"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn-primary"><?= icon('check', 'h-4 w-4') ?> Save</button>
            </div>
        </form>
    </div>

    <script>
        function openNote(note = null) {
            document.getElementById('noteHeading').textContent = note ? 'Edit note' : 'New note';
            document.getElementById('noteId').value = note?.id || '';
            document.getElementById('noteTitle').value = note?.title || '';
            document.getElementById('noteBody').value = note?.body || '';
            document.querySelector(`input[name=color][value="${note?.color || 'brand'}"]`).checked = true;
            UI.openModal('noteModal');
        }

        // Live search
        document.getElementById('search').addEventListener('input', e => {
            const q = e.target.value.toLowerCase();
            let shown = 0;
            document.querySelectorAll('.note').forEach(n => {
                const match = n.textContent.toLowerCase().includes(q);
                n.classList.toggle('hidden', !match);
                shown += match;
            });
            document.getElementById('noResults')?.classList.toggle('hidden', shown > 0);
        });

        // Ctrl/Cmd + Enter saves from the editor
        document.getElementById('noteModal').addEventListener('keydown', e => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') e.target.form?.requestSubmit();
        });
    </script>
</body>

</html>
