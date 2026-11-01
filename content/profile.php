<?php
include '../config.php';
include '../resource/ui.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$user_id = $_SESSION["user_id"];
$stmt = $conn->prepare("SELECT username,email,profile_pic FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$uploadErrors = [
    'type' => 'Only JPG, JPEG, PNG & GIF images are allowed.',
    'upload' => 'Upload failed. Please try again.',
];
$error = $uploadErrors[$_GET['error'] ?? ''] ?? null;
$pic = '../uploads/' . htmlspecialchars($user['profile_pic'] ?: 'default.png');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('My profile'); ?>
</head>

<body>
    <?php ui_nav('../', $user, false, 'profile'); ?>

    <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <section class="reveal card overflow-hidden">
            <div class="h-36 bg-gradient-to-br from-brand-500 via-brand-600 to-brand-800 sm:h-44"></div>
            <div class="px-6 pb-8 sm:px-10">
                <div class="-mt-16 flex flex-col items-center gap-4 sm:-mt-14 sm:flex-row sm:items-end">
                    <img src="<?= $pic ?>" alt="Profile picture" id="avatar"
                        class="h-32 w-32 rounded-full transition duration-300 hover:scale-105 border-4 border-white bg-slate-200 object-cover shadow-lg">
                    <div class="text-center sm:pb-2 sm:text-left">
                        <h1 class="text-2xl font-extrabold"><?= htmlspecialchars($user['username']) ?></h1>
                        <p class="text-slate-500"><?= htmlspecialchars($user['email']) ?></p>
                    </div>
                    <span class="badge bg-brand-100 text-brand-700 sm:mb-3 sm:ml-auto"><?= icon('user', 'h-3.5 w-3.5') ?> Student</span>
                </div>
            </div>
        </section>

        <div class="mt-6 grid gap-6 md:grid-cols-2" data-stagger>
            <section class="card p-6">
                <h2 class="text-lg font-bold">Account details</h2>
                <dl class="mt-4 space-y-4">
                    <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">
                        <span class="grid h-10 w-10 place-items-center rounded-lg bg-white text-brand-600 shadow-sm"><?= icon('user', 'h-5 w-5') ?></span>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Username</dt>
                            <dd class="font-semibold text-slate-900"><?= htmlspecialchars($user['username']) ?></dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">
                        <span class="grid h-10 w-10 place-items-center rounded-lg bg-white text-brand-600 shadow-sm"><?= icon('mail', 'h-5 w-5') ?></span>
                        <div class="min-w-0">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Email</dt>
                            <dd class="truncate font-semibold text-slate-900"><?= htmlspecialchars($user['email']) ?></dd>
                        </div>
                    </div>
                </dl>
            </section>

            <section class="card p-6">
                <h2 class="text-lg font-bold">Profile photo</h2>
                <p class="mt-1 text-sm text-slate-500">JPG, PNG or GIF. A square image looks best.</p>
                <div class="mt-4">
                    <?php if ($error) ui_alert($error); ?>
                    <form action="../upload.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                        <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-200 p-6 text-center transition hover:border-brand-300 hover:bg-brand-50/50">
                            <span class="grid h-11 w-11 place-items-center rounded-full bg-brand-50 text-brand-600"><?= icon('upload', 'h-5 w-5') ?></span>
                            <span class="text-sm font-semibold text-slate-700" id="fileLabel">Click to choose a photo</span>
                            <input type="file" name="profile_pic" accept="image/*" required class="sr-only" id="fileInput">
                        </label>
                        <button type="submit" class="btn btn-primary w-full">Upload new photo</button>
                    </form>
                </div>
            </section>
        </div>
    </main>

    <script>
        // Preview the chosen photo before uploading
        document.getElementById('fileInput').addEventListener('change', e => {
            const file = e.target.files[0];
            if (!file) return;
            document.getElementById('fileLabel').textContent = file.name;
            document.getElementById('avatar').src = URL.createObjectURL(file);
        });
    </script>
</body>

</html>
