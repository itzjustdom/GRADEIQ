<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$username || !$password) {
        header('Location: login.html?error=empty');
        exit;
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT id, username, password FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['user_name'];
        header('Location: dash.php');
        exit;
    } else {
        // wrong credentials — go back to login page with error flag
        header('Location: login.html?error=invalid');
        exit;
    }
}

// if someone visits login.php directly, send them to the html page
header('Location: login.html');
exit;