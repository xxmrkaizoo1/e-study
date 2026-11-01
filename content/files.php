<?php
include '../config.php';
include '../resource/ui.php';
session_start();

$account = require_account($conn, '../');

const MAX_FILE_MB = 20;
$allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif', 'mp4'];
$uploadDir = __DIR__ . '/../uploads/files/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $saved = 0;
        $files = $_FILES['files'] ?? null;
        foreach ((array) ($files['name'] ?? []) as $i => $name) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed) || $files['size'][$i] > MAX_FILE_MB * 1024 * 1024) continue;

            // Random stored name; the original name is only kept in the database.
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $stored)) {
                $original = mb_substr(basename($name), 0, 255);
                $size = (int) $files['size'][$i];
                $stmt = $conn->prepare("INSERT INTO files (owner_id, owner_type, original_name, stored_name, size) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('isssi', $account['id'], $account['type'], $original, $stored, $size);
                $stmt->execute();
                $saved++;
            }
        }
        $total = count((array) ($files['name'] ?? []));
        if ($saved === $total && $saved > 0) {
            flash('success', $saved === 1 ? 'File uploaded' : "$saved files uploaded");
        } else {
            flash('error', "$saved of $total uploaded. Check the file type and size (max " . MAX_FILE_MB . " MB).");
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $conn->prepare("SELECT stored_name FROM files WHERE id = ? AND owner_id = ? AND owner_type = ?");
        $stmt->bind_param('iis', $id, $account['id'], $account['type']);
        $stmt->execute();
        if ($file = $stmt->get_result()->fetch_assoc()) {
            @unlink($uploadDir . $file['stored_name']);
            $stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            flash('success', 'File deleted');
        }
    }
    header('Location: files.php');
    exit();
}

$stmt = $conn->prepare("SELECT id, original_name, size, created_at FROM files WHERE owner_id = ? AND owner_type = ? ORDER BY created_at DESC, id DESC");
$stmt->bind_param('is', $account['id'], $account['type']);
$stmt->execute();
$files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$totalSize = array_sum(array_column($files, 'size'));

function human_size($bytes)
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 1) . ' MB';
}

function file_style($name)
{
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return match (true) {
        $ext === 'pdf' => ['PDF', 'bg-rose-50 text-rose-600'],
        in_array($ext, ['doc', 'docx', 'txt']) => ['DOC', 'bg-sky-50 text-sky-600'],
        in_array($ext, ['ppt', 'pptx']) => ['PPT', 'bg-orange-50 text-orange-600'],
        in_array($ext, ['xls', 'xlsx', 'csv']) => ['XLS', 'bg-emerald-50 text-emerald-600'],
        in_array($ext, ['jpg', 'jpeg', 'png', 'gif']) => ['IMG', 'bg-violet-50 text-violet-600'],
        in_array($ext, ['zip', 'rar']) => ['ZIP', 'bg-accent-50 text-accent-700'],
        default => [strtoupper($ext), 'bg-slate-100 text-slate-600'],
    };
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('My files'); ?>
</head>

<body>
    <?php ui_nav('../', $account, $account['is_admin'], 'files'); ?>

    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div class="reveal">
            <h1 class="text-3xl font-extrabold">My files</h1>
            <p class="mt-1 text-slate-500"><?= count($files) ?> file<?= count($files) === 1 ? '' : 's' ?> · <?= human_size($totalSize) ?> used. Only you can see and download these.</p>
        </div>

        <!-- Drop zone -->
        <form method="POST" enctype="multipart/form-data" id="uploadForm" class="reveal mt-6" style="--d:80ms">
            <input type="hidden" name="action" value="upload">
            <label id="dropZone" class="group flex cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-slate-300 bg-white p-10 text-center transition duration-300 hover:border-brand-400 hover:bg-brand-50/40">
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 transition duration-300 group-hover:-translate-y-1 group-hover:scale-110"><?= icon('upload', 'h-7 w-7') ?></span>
                <span>
                    <span class="block font-semibold text-slate-800" id="dropLabel">Drag &amp; drop files here, or click to browse</span>
                    <span class="mt-1 block text-sm text-slate-500">PDF, Word, PowerPoint, Excel, images, ZIP · up to <?= MAX_FILE_MB ?> MB each</span>
                </span>
                <input type="file" name="files[]" id="fileInput" multiple class="sr-only" accept=".<?= implode(',.', $allowed) ?>">
            </label>
            <div id="progressWrap" class="mt-3 hidden h-2 overflow-hidden rounded-full bg-slate-100">
                <div id="progressBar" class="h-full w-0 rounded-full bg-gradient-to-r from-brand-500 to-brand-400 transition-all duration-200"></div>
            </div>
        </form>

        <?php if (!$files): ?>
            <div class="reveal mt-10 text-center text-slate-500">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-400 animate-float"><?= icon('folder', 'h-7 w-7') ?></span>
                <p class="mt-3 font-medium text-slate-700">Your folder is empty</p>
                <p class="text-sm">Upload lecture slides, assignments or anything you need to keep.</p>
            </div>
        <?php else: ?>
            <div class="card mt-8 divide-y divide-slate-100 overflow-hidden" data-stagger>
                <?php foreach ($files as $file): [$label, $tone] = file_style($file['original_name']); ?>
                    <div class="group flex items-center gap-4 px-5 py-4 transition hover:bg-slate-50">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl text-[11px] font-extrabold <?= $tone ?>"><?= htmlspecialchars($label) ?></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-slate-900"><?= htmlspecialchars($file['original_name']) ?></p>
                            <p class="text-xs text-slate-500"><?= human_size($file['size']) ?> · <?= date('M d, Y', strtotime($file['created_at'])) ?></p>
                        </div>
                        <a href="download.php?id=<?= $file['id'] ?>" class="btn btn-ghost px-3" title="Download"><?= icon('download', 'h-4 w-4') ?><span class="hidden sm:inline">Download</span></a>
                        <form method="POST" onsubmit="return confirm('Delete this file?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $file['id'] ?>">
                            <button class="btn btn-ghost px-3 text-slate-400 hover:text-rose-600" title="Delete"><?= icon('trash', 'h-4 w-4') ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        const form = document.getElementById('uploadForm'), input = document.getElementById('fileInput'), zone = document.getElementById('dropZone');

        // Upload with a progress bar as soon as files are picked or dropped
        function upload() {
            if (!input.files.length) return;
            document.getElementById('dropLabel').textContent = `Uploading ${input.files.length} file${input.files.length > 1 ? 's' : ''}…`;
            document.getElementById('progressWrap').classList.remove('hidden');
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'files.php');
            xhr.upload.onprogress = e => {
                if (e.lengthComputable) document.getElementById('progressBar').style.width = (e.loaded / e.total * 100) + '%';
            };
            xhr.onload = () => location.reload();
            xhr.onerror = () => UI.toast('Upload failed', 'error');
            xhr.send(new FormData(form));
        }
        input.addEventListener('change', upload);

        ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => {
            e.preventDefault();
            zone.classList.add('border-brand-500', 'bg-brand-50', 'scale-[1.01]');
        }));
        ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => {
            e.preventDefault();
            zone.classList.remove('border-brand-500', 'bg-brand-50', 'scale-[1.01]');
        }));
        zone.addEventListener('drop', e => {
            input.files = e.dataTransfer.files;
            upload();
        });
    </script>
</body>

</html>
