<?php
// Shared queries for the public chat zone (chat.php and chat_api.php).

const CHAT_PAGE_SIZE = 40;
const CHAT_ONLINE_SECONDS = 20;
const CHAT_MAX_LENGTH = 1000;

function plural_count($n, $word)
{
    return $n . ' ' . $word . ((int) $n === 1 ? '' : 's');
}

function chat_rooms($conn)
{
    return $conn->query("
        SELECT r.*, COUNT(m.id) AS message_count, MAX(m.created_at) AS last_at,
               (SELECT m2.message FROM chat_messages m2 WHERE m2.room_id = r.id ORDER BY m2.id DESC LIMIT 1) AS last_message,
               (SELECT COUNT(*) FROM chat_presence p WHERE p.room_id = r.id AND p.last_seen > NOW() - INTERVAL " . CHAT_ONLINE_SECONDS . " SECOND) AS online
          FROM chat_rooms r
          LEFT JOIN chat_messages m ON m.room_id = r.id
         GROUP BY r.id
         ORDER BY r.sort_order, r.id
    ")->fetch_all(MYSQLI_ASSOC);
}

// Messages for a room as plain arrays for the browser.
// $after: only newer than this id. $before: only older than this id (history). Otherwise the latest page.
function chat_fetch($conn, $roomId, $account, $after = 0, $before = 0)
{
    $sql = "
        SELECT m.id, m.account_id, m.account_type, m.message, m.created_at,
               CASE WHEN m.account_type = 'user' THEN u.username ELSE a.username END AS username,
               CASE WHEN m.account_type = 'user' THEN u.profile_pic ELSE a.profile_pic END AS profile_pic
          FROM chat_messages m
          LEFT JOIN users u ON m.account_type = 'user' AND m.account_id = u.id
          LEFT JOIN admin a ON m.account_type = 'admin' AND m.account_id = a.id
         WHERE m.room_id = ?";
    if ($after) {
        $sql .= " AND m.id > ? ORDER BY m.id ASC LIMIT 100";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $roomId, $after);
    } else {
        if ($before) $sql .= " AND m.id < ?";
        $sql .= " ORDER BY m.id DESC LIMIT " . CHAT_PAGE_SIZE;
        $stmt = $conn->prepare($sql);
        $before ? $stmt->bind_param('ii', $roomId, $before) : $stmt->bind_param('i', $roomId);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if (!$after) $rows = array_reverse($rows);

    return array_map(fn($m) => chat_format($m, $account), $rows);
}

function chat_format($m, $account)
{
    $mine = $m['account_type'] === $account['type'] && (int) $m['account_id'] === (int) $account['id'];
    return [
        'id' => (int) $m['id'],
        'author' => $m['account_type'] . ':' . $m['account_id'],
        'username' => $m['username'] ?? 'Deleted user',
        'avatar' => '../uploads/' . ($m['account_type'] === 'admin' ? 'admin/' : '') . ($m['profile_pic'] ?: 'default.png'),
        'is_admin' => $m['account_type'] === 'admin',
        'mine' => $mine,
        'can_delete' => $mine || $account['is_admin'],
        'message' => $m['message'],
        'time' => date('H:i', strtotime($m['created_at'])),
        'date' => date('Y-m-d', strtotime($m['created_at'])),
    ];
}

// Marks me as present in the room and returns who else is online.
function chat_presence($conn, $roomId, $account)
{
    $stmt = $conn->prepare("INSERT INTO chat_presence (room_id, account_id, account_type, last_seen) VALUES (?, ?, ?, NOW())
                            ON DUPLICATE KEY UPDATE last_seen = NOW()");
    $stmt->bind_param('iis', $roomId, $account['id'], $account['type']);
    $stmt->execute();

    $stmt = $conn->prepare("
        SELECT CASE WHEN p.account_type = 'user' THEN u.username ELSE a.username END AS username,
               CASE WHEN p.account_type = 'user' THEN u.profile_pic ELSE a.profile_pic END AS profile_pic,
               p.account_type
          FROM chat_presence p
          LEFT JOIN users u ON p.account_type = 'user' AND p.account_id = u.id
          LEFT JOIN admin a ON p.account_type = 'admin' AND p.account_id = a.id
         WHERE p.room_id = ? AND p.last_seen > NOW() - INTERVAL " . CHAT_ONLINE_SECONDS . " SECOND
         ORDER BY p.last_seen DESC");
    $stmt->bind_param('i', $roomId);
    $stmt->execute();
    return array_map(fn($p) => [
        'username' => $p['username'],
        'avatar' => '../uploads/' . ($p['account_type'] === 'admin' ? 'admin/' : '') . ($p['profile_pic'] ?: 'default.png'),
    ], $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}
