<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    // basic validation
    if (!$username || !$email || !$password) {
        header('Location: auth.php?error=empty&side=register');
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: auth.php?error=email&side=register');
        exit;
    }
    if (strlen($password) < 8) {
        header('Location: auth.php?error=short&side=register');
        exit;
    }

    $db = getDB();

    // check if username or email already exists
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        header('Location: auth.php?error=exists&side=register');
        exit;
    }

    // create the user (D-04: starting scale follows SHOW_US_SCALE in bootstrap.php)
    $hash   = password_hash($password, PASSWORD_DEFAULT);
    $system = SHOW_US_SCALE ? 'us_4' : 'hu_5';
    $stmt = $db->prepare('INSERT INTO users (username, email, password, grading_system) VALUES (?, ?, ?, ?)');
    $stmt->execute([$username, $email, $hash, $system]);
    $userId = $db->lastInsertId();

    // create a default semester for them
    $stmt = $db->prepare('INSERT INTO semesters (user_id, name) VALUES (?, ?)');
    $stmt->execute([$userId, 'Semester 1']);

    // log them in straight away, with a new session ID
    session_regenerate_id(false);
    $_SESSION['user_id']  = $userId;
    $_SESSION['username'] = $username;
    header('Location: dash.php');
    exit;
}

header('Location: auth.php');
exit;