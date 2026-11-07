<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$username || !$password) {
        header('Location: auth.php?error=empty');
        exit;
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT id, username, password FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // new session ID on login so an old (possibly planted) one can't be reused
        session_regenerate_id(false);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: dash.php');
        exit;
    } else {
        // wrong credentials — go back to login page with error flag
        header('Location: auth.php?error=invalid');
        exit;
    }
}

// if someone visits login.php directly, send them to the authentication page: auth.php
header('Location: auth.php');
exit;