<?php
// Streams one of the logged-in account's own files (uploads/files is not web-accessible).
include '../config.php';
require_once '../resource/auth.php';
session_start();

$account = require_account($conn, '../');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT original_name, stored_name FROM files WHERE id = ? AND owner_id = ? AND owner_type = ?");
$stmt->bind_param('iis', $id, $account['id'], $account['type']);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc();
$path = $file ? __DIR__ . '/../uploads/files/' . $file['stored_name'] : null;

if (!$file || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}

$name = str_replace(['"', "\r", "\n"], '', $file['original_name']);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($file['original_name']));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
