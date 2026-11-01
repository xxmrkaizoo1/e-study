<?php
// JSON API for the public chat zone.
//   GET  ?action=poll&room=ID&after=LAST_ID&since=FIRST_ID  → new messages, ids still alive, who is online
//   GET  ?action=history&room=ID&before=FIRST_ID           → older messages
//   POST action=send   room, message                       → the saved message
//   POST action=delete id                                  → removes own message (admins: any)
include '../config.php';
require_once '../resource/auth.php';
include 'chat_lib.php';
session_start();

header('Content-Type: application/json');

function respond($data)
{
    echo json_encode($data);
    exit;
}

$account = current_account($conn);
if (!$account) respond(['success' => false, 'error' => 'Please sign in again']);
session_write_close(); // don't block other requests while polling

$action = $_REQUEST['action'] ?? '';
$roomId = (int) ($_REQUEST['room'] ?? 0);

if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($account['is_admin']) {
        $stmt = $conn->prepare("DELETE FROM chat_messages WHERE id = ?");
        $stmt->bind_param('i', $id);
    } else {
        $stmt = $conn->prepare("DELETE FROM chat_messages WHERE id = ? AND account_id = ? AND account_type = 'user'");
        $stmt->bind_param('ii', $id, $account['id']);
    }
    $stmt->execute();
    respond(['success' => $stmt->affected_rows > 0]);
}

$stmt = $conn->prepare("SELECT id FROM chat_rooms WHERE id = ?");
$stmt->bind_param('i', $roomId);
$stmt->execute();
if (!$stmt->get_result()->num_rows) respond(['success' => false, 'error' => 'Room not found']);

if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    if ($message === '') respond(['success' => false, 'error' => 'Type a message first']);
    $message = mb_substr($message, 0, CHAT_MAX_LENGTH);

    // Simple flood protection: one message per second
    $stmt = $conn->prepare("SELECT 1 FROM chat_messages WHERE account_id = ? AND account_type = ? AND created_at >= NOW() - INTERVAL 1 SECOND");
    $stmt->bind_param('is', $account['id'], $account['type']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows) respond(['success' => false, 'error' => 'Slow down a little 🙂']);

    $stmt = $conn->prepare("INSERT INTO chat_messages (room_id, account_id, account_type, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiss', $roomId, $account['id'], $account['type'], $message);
    $stmt->execute();

    $msg = chat_format([
        'id' => $conn->insert_id,
        'account_id' => $account['id'],
        'account_type' => $account['type'],
        'message' => $message,
        'created_at' => date('Y-m-d H:i:s'),
        'username' => $account['username'],
        'profile_pic' => $account['profile_pic'],
    ], $account);
    respond(['success' => true, 'message' => $msg]);
}

if ($action === 'history') {
    respond(['success' => true, 'messages' => chat_fetch($conn, $roomId, $account, 0, (int) ($_GET['before'] ?? 0))]);
}

if ($action === 'poll') {
    $after = (int) ($_GET['after'] ?? 0);
    $since = (int) ($_GET['since'] ?? 0);

    // Ids the client is showing that still exist, so deletions show up for everyone
    $alive = [];
    if ($since) {
        $stmt = $conn->prepare("SELECT id FROM chat_messages WHERE room_id = ? AND id >= ? AND id <= ?");
        $stmt->bind_param('iii', $roomId, $since, $after);
        $stmt->execute();
        $alive = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
    }

    respond([
        'success' => true,
        'messages' => $after ? chat_fetch($conn, $roomId, $account, $after) : chat_fetch($conn, $roomId, $account),
        'alive' => $alive,
        'online' => chat_presence($conn, $roomId, $account),
    ]);
}

respond(['success' => false, 'error' => 'Unknown action']);
