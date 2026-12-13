<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

logoutUser();
initAppSession();
setFlash('info', 'You have been logged out successfully.');
header('Location: login.php');
exit;
