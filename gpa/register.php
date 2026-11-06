<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    // basic validation
    if (!$username || !$email || !$password) {
        header('Location: login.html?error=empty&side=register');
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: login.html?error=email&side=register');
        exit;
    }
    if (strlen($password) < 8) {
        header('Location: login.html?error=short&side=register');
        exit;
    }

    $db = getDB();

    // check if username or email already exists
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        header('Location: login.html?error=exists&side=register');
        exit;
    }

    // create the user
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
    $stmt->execute([$username, $email, $hash]);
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

header('Location: login.html');
exit;