<?php
// Who is logged in? Returns the account row plus 'id', 'type' and 'is_admin', or null.
function current_account($conn)
{
    if (isset($_SESSION['admin_id'])) {
        $id = $_SESSION['admin_id'];
        $type = 'admin';
        $stmt = $conn->prepare("SELECT username, email, profile_pic, password FROM admin WHERE id = ?");
    } elseif (isset($_SESSION['user_id'])) {
        $id = $_SESSION['user_id'];
        $type = 'user';
        $stmt = $conn->prepare("SELECT username, email, profile_pic, password FROM users WHERE id = ?");
    } else {
        return null;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return null;

    return $row + ['id' => $id, 'type' => $type, 'is_admin' => $type === 'admin'];
}

// Redirects to the landing page when nobody is logged in. $base = path to project root.
function require_account($conn, $base)
{
    $account = current_account($conn);
    if (!$account) {
        header("Location: {$base}index.php");
        exit();
    }
    return $account;
}

// One-shot messages shown on the next page load.
function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
