<?php
session_start();
include 'config.php';
require_once 'resource/otp.php';

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, username, password, profile_pic, email_verified FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $username, $hashed_password, $profile_pic, $email_verified);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            // Email not verified yet → send a code and go to the verify page
            if (!$email_verified) {
                $_SESSION['otp_email'] = $email;
                $sent = otp_send($conn, $email, 'verify', $username);
                flash($sent['ok'] ? 'info' : 'error', $sent['ok'] ? "Please verify your email first. We sent a code to $email" : $sent['error']);
                header("Location: verify.php");
                exit();
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            $_SESSION['user_username'] = $username;
            $_SESSION['user_pic'] = $profile_pic;

            header("Location: content/home.php");
            exit();
        }
    }

    header("Location: signin.php?error=invalid&email=" . urlencode($email));
    exit();
}
$conn->close();
?>
