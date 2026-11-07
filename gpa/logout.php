<?php
require_once 'config.php';
session_destroy();
$params = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $params['path']);
header('Location: index.html');
exit;