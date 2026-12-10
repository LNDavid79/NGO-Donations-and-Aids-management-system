<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

switch ($action) {
    case 'count':
        $unreadCount = getUnreadNotificationCount($userId, $userRole);
        echo json_encode(['count' => $unreadCount]);
        break;
        
    case 'recent':
        $limit = intval($_GET['limit'] ?? 5);
        $notifications = getUserNotifications($userId, $userRole, $limit);
        $formatted = [];
        foreach ($notifications as $notif) {
            $formatted[] = [
                'id' => $notif['id'],
                'title' => $notif['title'],
                'message' => substr($notif['message'], 0, 100) . (strlen($notif['message']) > 100 ? '...' : ''),
                'type' => $notif['type'],
                'is_read' => (bool)$notif['is_read'],
                'created_at' => date('M j, Y g:i A', strtotime($notif['created_at'])),
                'sender' => $notif['sender_name'] ?? 'System'
            ];
        }
        echo json_encode(['notifications' => $formatted]);
        break;
        
    case 'mark_read':
        $notificationId = intval($_POST['notification_id'] ?? 0);
        if ($notificationId > 0) {
            $success = markNotificationAsRead($notificationId, $userId, $userRole);
            echo json_encode(['success' => $success]);
        } else {
            echo json_encode(['error' => 'Invalid notification ID']);
        }
        break;
        
    case 'mark_all_read':
        $success = markAllNotificationsAsRead($userId, $userRole);
        echo json_encode(['success' => $success, 'message' => 'All notifications marked as read']);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>