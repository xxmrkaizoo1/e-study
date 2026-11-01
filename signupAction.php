<?php
session_start();
include 'config.php';
require_once 'resource/otp.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: signup.php");
    exit();
}

$username = trim($_POST['username']);
$email = strtolower(trim($_POST['email']));
$password = $_POST['password'];
$confirm_password = $_POST['confirm_password'];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: signup.php?error=invalid_email");
    exit();
}
if (strlen($password) < 6) {
    header("Location: signup.php?error=short");
    exit();
}
if ($password !== $confirm_password) {
    header("Location: signup.php?error=match");
    exit();
}

// An unverified account with the same email can sign up again (e.g. typo in name, lost code).
$pendingId = null;
$check = $conn->prepare("SELECT id, username, email, email_verified FROM users WHERE username = ? OR email = ?");
$check->bind_param("ss", $username, $email);
$check->execute();
foreach ($check->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    if (strcasecmp($row['email'], $email) === 0) {
        if ($row['email_verified']) {
            header("Location: signup.php?error=email");
            exit();
        }
        $pendingId = $row['id'];
    } elseif (strcasecmp($row['username'], $username) === 0) {
        header("Location: signup.php?error=username");
        exit();
    }
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
if ($pendingId) {
    $stmt = $conn->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
    $stmt->bind_param("ssi", $username, $hashed_password, $pendingId);
} else {
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, email_verified) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("sss", $username, $email, $hashed_password);
}
if (!$stmt->execute()) {
    header("Location: signup.php?error=server");
    exit();
}

$_SESSION['otp_email'] = $email;
$sent = otp_send($conn, $email, 'verify', $username);
flash($sent['ok'] ? 'success' : 'error', $sent['ok'] ? "We sent a 6-digit code to $email" : $sent['error']);
header("Location: verify.php");
exit();
