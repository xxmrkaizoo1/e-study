<?php
include "../config.php";
session_start();

// ✅ Check if admin logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

$admin_id = $_SESSION["admin_id"];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["profile_pic"])) {
    $target_dir = "../uploads/admin/"; // 📂 separate folder for admin uploads
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true); // create if not exist
    }

    $file_name = time() . "_" . basename($_FILES["profile_pic"]["name"]); // unique name
    $target_file = $target_dir . $file_name;

    // ✅ check file type (only images allowed)
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed_types = ["jpg", "jpeg", "png", "gif"];

    if (in_array($file_type, $allowed_types)) {
        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
            
            // ✅ update database for admin
            $stmt = $conn->prepare("UPDATE admin SET profile_pic=? WHERE id=?");
            $stmt->bind_param("si", $file_name, $admin_id);
            $stmt->execute();

            // ✅ update session value so the new picture shows immediately
            $_SESSION["admin_pic"] = $file_name;

            header("Location: profileAdmin.php"); // back to admin profile
            exit;
        } else {
            header("Location: profileAdmin.php?error=upload");
            exit;
        }
    } else {
        header("Location: profileAdmin.php?error=type");
        exit;
    }
}
?>
