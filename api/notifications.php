<?php
// Royal Biryani Palace (BiryaniTrack) - Real-Time Notifications REST API Endpoint
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Notification.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = currentUser();
$notifications = Notification::getUnreadNotifications(10, $user['id'], isStaff());
echo json_encode(['success' => true, 'count' => count($notifications), 'data' => $notifications]);
