<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Prepare SQL for admin table
    $stmt = $conn->prepare( "SELECT id, username, password, profile_pic FROM admin WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $username, $db_password, $profile_pic);
        $stmt->fetch();

        // Hashed passwords; legacy plain-text ones still work once and are upgraded to a hash.
        $legacy = !password_get_info($db_password)['algo'] && hash_equals($db_password, $password);
        if (password_verify($password, $db_password) || $legacy) {
            if ($legacy) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $up = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
                $up->bind_param('si', $hash, $id);
                $up->execute();
            }
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $id;
            $_SESSION['admin_username'] = $username;
            $_SESSION['admin_pic'] = $profile_pic;

            header("Location: content/home.php");
            exit();
        } else {
            header("Location: admin.php?error=1");
            exit();
        }
    } else {
        header("Location: admin.php?error=1");
        exit();
    }

    $stmt->close();
}
$conn->close();
?>
