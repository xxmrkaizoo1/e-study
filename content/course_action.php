<?php
// Join / leave a course (everyone) and create / edit a course (admins). Redirects back.
include '../config.php';
include 'course_lib.php';
require_once '../resource/auth.php';
session_start();

$account = require_account($conn, '../');
$action = $_POST['action'] ?? '';
$courseId = (int) ($_POST['course_id'] ?? 0);
$back = $_POST['back'] ?? 'courses.php';
if (!preg_match('#^(courses\.php|home\.php|messages/course\.php\?c=[a-z0-9-]+)$#', $back)) $back = 'courses.php';

if ($action === 'join' || $action === 'leave') {
    if ($action === 'join') {
        $stmt = $conn->prepare("INSERT IGNORE INTO course_members (course_id, account_id, account_type)
                                SELECT id, ?, ? FROM courses WHERE id = ? AND status = 'active'");
        $stmt->bind_param('isi', $account['id'], $account['type'], $courseId);
        $stmt->execute();
        flash($stmt->affected_rows ? 'success' : 'error', $stmt->affected_rows ? 'Welcome to the class! 🎉' : 'This course is not open yet.');
    } else {
        $stmt = $conn->prepare("DELETE FROM course_members WHERE course_id = ? AND account_id = ? AND account_type = ?");
        $stmt->bind_param('iis', $courseId, $account['id'], $account['type']);
        $stmt->execute();
        flash('info', 'You left the course.');
    }
    header("Location: $back");
    exit();
}

if (($action === 'create' || $action === 'update') && $account['is_admin']) {
    $name = trim($_POST['name'] ?? '');
    $fields = [
        'tagline' => mb_substr(trim($_POST['tagline'] ?? ''), 0, 150),
        'about' => trim($_POST['about'] ?? ''),
        'learn' => trim($_POST['learn'] ?? ''),
        'announcement' => trim($_POST['announcement'] ?? ''),
        'icon' => in_array($_POST['icon'] ?? '', COURSE_ICONS) ? $_POST['icon'] : 'book',
        'color' => isset(COURSE_COLORS[$_POST['color'] ?? '']) ? $_POST['color'] : 'brand',
        'status' => ($_POST['status'] ?? '') === 'soon' ? 'soon' : 'active',
    ];
    if ($name === '' || mb_strlen($name) > 100) {
        flash('error', 'Course name is required (max 100 characters).');
        header("Location: $back");
        exit();
    }

    if ($action === 'create') {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'course';
        $base = $slug;
        for ($i = 2; $conn->query("SELECT 1 FROM courses WHERE slug = '" . $conn->real_escape_string($slug) . "'")->num_rows; $i++) {
            $slug = "$base-$i";
        }
        $order = (int) $conn->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM courses")->fetch_row()[0];
        $stmt = $conn->prepare("INSERT INTO courses (slug, name, tagline, about, learn, announcement, icon, color, status, sort_order)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssssssssi', $slug, $name, $fields['tagline'], $fields['about'], $fields['learn'], $fields['announcement'], $fields['icon'], $fields['color'], $fields['status'], $order);
        $stmt->execute();
        flash('success', "Course \"$name\" created");
        header("Location: messages/course.php?c=$slug");
        exit();
    }

    $stmt = $conn->prepare("UPDATE courses SET name = ?, tagline = ?, about = ?, learn = ?, announcement = ?, icon = ?, color = ?, status = ? WHERE id = ?");
    $stmt->bind_param('ssssssssi', $name, $fields['tagline'], $fields['about'], $fields['learn'], $fields['announcement'], $fields['icon'], $fields['color'], $fields['status'], $courseId);
    $stmt->execute();
    flash('success', 'Course updated');
    header("Location: $back");
    exit();
}

header('Location: courses.php');
exit();
