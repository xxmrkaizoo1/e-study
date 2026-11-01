<?php
include "../config.php";
include "../resource/ui.php";
session_start();

// Check login session
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Query admin info from database
$stmt = $conn->prepare("SELECT username, email, profile_pic FROM admin WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Handle case if no admin found
if (!$admin) {
    die("Admin account not found!");
}

$uploadErrors = [
    'type' => 'Only JPG, JPEG, PNG & GIF images are allowed.',
    'upload' => 'Upload failed. Please try again.',
];
$error = $uploadErrors[$_GET['error'] ?? ''] ?? null;
$pic = '../uploads/admin/' . htmlspecialchars($admin['profile_pic'] ?: 'default.png');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php ui_head('Admin profile'); ?>
</head>

<body>
    <?php ui_nav('../', $admin, true, 'profile'); ?>

    <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <section class="reveal card overflow-hidden">
            <div class="relative h-36 bg-gradient-to-br from-brand-800 via-brand-900 to-brand-950 sm:h-44">
                <div class="pointer-events-none absolute right-10 top-6 h-32 w-32 rounded-full bg-accent-400/30 blur-2xl"></div>
            </div>
            <div class="px-6 pb-8 sm:px-10">
                <div class="-mt-16 flex flex-col items-center gap-4 sm:-mt-14 sm:flex-row sm:items-end">
                    <img src="<?= $pic ?>" alt="Admin profile picture" id="avatar"
                        class="h-32 w-32 rounded-full transition duration-300 hover:scale-105 border-4 border-white bg-slate-200 object-cover shadow-lg">
                    <div class="text-center sm:pb-2 sm:text-left">
                        <h1 class="text-2xl font-extrabold"><?= htmlspecialchars($admin['username']) ?></h1>
                        <p class="text-slate-500"><?= htmlspecialchars($admin['email']) ?></p>
                    </div>
                    <span class="badge bg-accent-100 text-accent-700 sm:mb-3 sm:ml-auto"><?= icon('shield', 'h-3.5 w-3.5') ?> Administrator</span>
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
                            <dd class="font-semibold text-slate-900"><?= htmlspecialchars($admin['username']) ?></dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">
                        <span class="grid h-10 w-10 place-items-center rounded-lg bg-white text-brand-600 shadow-sm"><?= icon('mail', 'h-5 w-5') ?></span>
                        <div class="min-w-0">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Email</dt>
                            <dd class="truncate font-semibold text-slate-900"><?= htmlspecialchars($admin['email']) ?></dd>
                        </div>
                    </div>
                </dl>
                <a href="../content/courses.php" class="btn btn-outline mt-4 w-full"><?= icon('grad', 'h-4 w-4') ?> Manage courses</a>
            </section>

            <section class="card p-6">
                <h2 class="text-lg font-bold">Profile photo</h2>
                <p class="mt-1 text-sm text-slate-500">JPG, PNG or GIF. A square image looks best.</p>
                <div class="mt-4">
                    <?php if ($error) ui_alert($error); ?>
                    <form action="adminUpload.php" method="POST" enctype="multipart/form-data" class="space-y-4">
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
