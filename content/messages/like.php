<?php
// Toggle a like on a post. Returns {"success", "liked", "count"}.
include '../../config.php';
require_once '../../resource/auth.php';
session_start();

header('Content-Type: application/json');

$account = current_account($conn);
$post_id = (int) ($_POST['post_id'] ?? 0);
if (!$account || !$post_id) {
    echo json_encode(["success" => false, "error" => "Not allowed"]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM likes WHERE post_id = ? AND account_id = ? AND account_type = ?");
$stmt->bind_param("iis", $post_id, $account['id'], $account['type']);
$stmt->execute();
$liked = $stmt->affected_rows === 0;

if ($liked) {
    $stmt = $conn->prepare("INSERT IGNORE INTO likes (post_id, account_id, account_type) SELECT id, ?, ? FROM posts WHERE id = ?");
    $stmt->bind_param("isi", $account['id'], $account['type'], $post_id);
    $stmt->execute();
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$count = $stmt->get_result()->fetch_row()[0];

echo json_encode(["success" => true, "liked" => $liked, "count" => (int) $count]);
