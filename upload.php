<?php
include "config.php";
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: signin.php");
    exit;
}

$user_id = $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["profile_pic"])) {
    $target_dir = "uploads/";
    $file_name = time() . "_" . basename($_FILES["profile_pic"]["name"]); // unique name
    $target_file = $target_dir . $file_name;

    // check file type (only images allowed)
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed_types = ["jpg", "jpeg", "png", "gif"];

    if (in_array($file_type, $allowed_types)) {
        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
            
            // update database
            $stmt = $conn->prepare("UPDATE users SET profile_pic=? WHERE id=?");
            $stmt->bind_param("si", $file_name, $user_id);
            $stmt->execute();

            header("Location: content/profile.php"); // back to profile
            exit;
        } else {
            header("Location: content/profile.php?error=upload");
            exit;
        }
    } else {
        header("Location: content/profile.php?error=type");
        exit;
    }
}
?>



