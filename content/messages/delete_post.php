<?php
include '../../config.php';
session_start();

// Only admin can delete posts
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../../admin.php");
    exit();
}

if (isset($_POST['post_id'])) {
    $post_id = intval($_POST['post_id']);

    // Remember which course the post was in so we can go back there
    $stmt = $conn->prepare("SELECT c.slug FROM posts p LEFT JOIN courses c ON c.id = p.course_id WHERE p.id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $slug = $stmt->get_result()->fetch_row()[0] ?? 'computer';

    // Remove the post's photos/videos from disk (rows go with the post via ON DELETE CASCADE)
    $stmt = $conn->prepare("SELECT path FROM post_media WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $m) {
        $file = realpath(__DIR__ . '/../../' . $m['path']);
        if ($file && str_starts_with($file, realpath(__DIR__ . '/../../uploads/posts'))) @unlink($file);
    }

    $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->bind_param("i", $post_id);

    if ($stmt->execute()) {
        header("Location: course.php?c=" . urlencode($slug) . "&msg=deleted");
    } else {
        echo "Error deleting post.";
    }

    $stmt->close();
    $conn->close();
}
