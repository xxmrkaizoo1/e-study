<?php
// Creates a post in a course: a caption plus up to 10 photos/videos (media[]).
// Returns {"success", "html" (feed card), "gallery" (Media tab tiles or null), "media_count"}.
include '../../config.php';
include '../../resource/ui.php';
include 'post_card.php';
session_start();

header('Content-Type: application/json');

const MAX_MEDIA = 10;
const MAX_IMAGE_MB = 10;
const MAX_VIDEO_MB = 100;
// Detected MIME type => [media type, file extension]
const MEDIA_TYPES = [
    'image/jpeg' => ['image', 'jpg'],
    'image/png' => ['image', 'png'],
    'image/gif' => ['image', 'gif'],
    'image/webp' => ['image', 'webp'],
    'video/mp4' => ['video', 'mp4'],
    'video/webm' => ['video', 'webm'],
    'video/quicktime' => ['video', 'mov'],
];

function fail($message)
{
    echo json_encode(["success" => false, "error" => $message]);
    exit;
}

$account = current_account($conn);
if (!$account) fail("Not logged in");
$poster_id = $account['id'];
$poster_type = $account['type'];
$content = trim($_POST['content'] ?? '');

// Normalise $_FILES['media'] (multiple) into a list
$files = [];
if (isset($_FILES['media']['name']) && is_array($_FILES['media']['name'])) {
    foreach ($_FILES['media']['name'] as $i => $name) {
        if ($_FILES['media']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $files[] = [
            'name' => $name,
            'tmp' => $_FILES['media']['tmp_name'][$i],
            'size' => $_FILES['media']['size'][$i],
            'error' => $_FILES['media']['error'][$i],
        ];
    }
}

if ($content === '' && !$files) fail("Write a caption or add a photo/video");
if (count($files) > MAX_MEDIA) fail("You can add up to " . MAX_MEDIA . " photos/videos per post");

// Course must be open, and only its members (or admins) may post
$course_id = (int) ($_POST['course_id'] ?? 0);
$stmt = $conn->prepare("SELECT c.status, EXISTS(SELECT 1 FROM course_members m WHERE m.course_id = c.id AND m.account_id = ? AND m.account_type = ?) AS joined
                        FROM courses c WHERE c.id = ?");
$stmt->bind_param("isi", $poster_id, $poster_type, $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course || $course['status'] !== 'active' || (!$course['joined'] && !$account['is_admin'])) fail("Join this course to post");

// Validate every file before saving anything
$finfo = new finfo(FILEINFO_MIME_TYPE);
foreach ($files as &$f) {
    $label = '"' . basename($f['name']) . '"';
    if ($f['error'] !== UPLOAD_ERR_OK) fail("$label failed to upload");
    $mime = $finfo->file($f['tmp']);
    if (!isset(MEDIA_TYPES[$mime])) fail("$label is not a supported photo or video (JPG, PNG, GIF, WEBP, MP4, WEBM, MOV)");
    [$f['type'], $f['ext']] = MEDIA_TYPES[$mime];
    $limit = $f['type'] === 'image' ? MAX_IMAGE_MB : MAX_VIDEO_MB;
    if ($f['size'] > $limit * 1024 * 1024) fail("$label is too large (max $limit MB for " . $f['type'] . "s)");
}
unset($f);

// Save files with random names
$uploadDir = __DIR__ . '/../../uploads/posts/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
$saved = [];
foreach ($files as $f) {
    $fileName = date('Ymd') . '_' . bin2hex(random_bytes(10)) . '.' . $f['ext'];
    if (!move_uploaded_file($f['tmp'], $uploadDir . $fileName)) {
        foreach ($saved as $s) @unlink($uploadDir . basename($s['path']));
        fail("Could not save your files, please try again");
    }
    // Dimensions set the carousel shape: read them from images, videos send them from the browser
    $i = count($saved);
    $size = $f['type'] === 'image' ? @getimagesize($uploadDir . $fileName) : false;
    $width = $size ? $size[0] : (int) ($_POST['video_w'][$i] ?? 0);
    $height = $size ? $size[1] : (int) ($_POST['video_h'][$i] ?? 0);
    $saved[] = [
        'path' => 'uploads/posts/' . $fileName,
        'type' => $f['type'],
        'width' => $width > 0 ? $width : null,
        'height' => $height > 0 ? $height : null,
    ];
}

// Insert post + media
$stmt = $conn->prepare("INSERT INTO posts (course_id, poster_id, poster_type, content, created_at) VALUES (?, ?, ?, ?, NOW())");
$stmt->bind_param("iiss", $course_id, $poster_id, $poster_type, $content);
$stmt->execute();
$post_id = $conn->insert_id;

$stmt = $conn->prepare("INSERT INTO post_media (post_id, path, type, width, height, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($saved as $i => $m) {
    $stmt->bind_param("issiii", $post_id, $m['path'], $m['type'], $m['width'], $m['height'], $i);
    $stmt->execute();
}

// Response: rendered card + gallery tiles, so they look exactly like ones loaded with the page
$row = [
    'post_id' => $post_id,
    'content' => $content,
    'created_at' => date('Y-m-d H:i:s'),
    'poster_type' => $poster_type,
    'username' => $account['username'],
    'profile_pic' => $account['profile_pic'],
    'like_count' => 0,
    'liked' => false,
];

echo json_encode([
    "success" => true,
    "html" => render_post($row, [], $account, $saved),
    "gallery" => $saved ? render_gallery_items($row, $saved) : null,
    "media_count" => count($saved),
]);
