<?php
// Add (action=add) or delete (action=delete) a comment. Returns JSON.
include '../../config.php';
include '../../resource/ui.php';
include 'post_card.php';
session_start();

header('Content-Type: application/json');

$account = current_account($conn);
if (!$account) {
    echo json_encode(["success" => false, "error" => "Please sign in again"]);
    exit;
}

$action = $_POST['action'] ?? 'add';

if ($action === 'delete') {
    // Authors can delete their own comments; admins can delete any.
    $comment_id = (int) ($_POST['comment_id'] ?? 0);
    if ($account['is_admin']) {
        $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->bind_param("i", $comment_id);
    } else {
        $stmt = $conn->prepare("DELETE FROM comments WHERE id = ? AND account_id = ? AND account_type = 'user'");
        $stmt->bind_param("ii", $comment_id, $account['id']);
    }
    $stmt->execute();
    echo json_encode(["success" => $stmt->affected_rows > 0]);
    exit;
}

$post_id = (int) ($_POST['post_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
if (!$post_id || $comment === '') {
    echo json_encode(["success" => false, "error" => "Write a comment first"]);
    exit;
}
$comment = mb_substr($comment, 0, 1000);

$stmt = $conn->prepare("INSERT INTO comments (post_id, account_id, account_type, comment) SELECT id, ?, ?, ? FROM posts WHERE id = ?");
$stmt->bind_param("issi", $account['id'], $account['type'], $comment, $post_id);
$stmt->execute();
if ($stmt->affected_rows === 0) {
    echo json_encode(["success" => false, "error" => "This post no longer exists"]);
    exit;
}

$html = render_comment([
    'id' => $conn->insert_id,
    'account_id' => $account['id'],
    'account_type' => $account['type'],
    'comment' => $comment,
    'created_at' => date('Y-m-d H:i:s'),
    'username' => $account['username'],
    'profile_pic' => $account['profile_pic'],
], $account);

echo json_encode(["success" => true, "html" => $html]);
