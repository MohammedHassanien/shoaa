<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_tools.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}
verify_csrf();
$userId = (int)($_SESSION['user']['id'] ?? 0);
$itemId = filter_input(INPUT_POST, 'user_notification_id', FILTER_VALIDATE_INT);
if ($userId < 1 || !$itemId || $itemId < 1) {
    http_response_code(400);
    exit('طلب غير صالح.');
}
$stmt = $pdo->prepare('UPDATE user_notifications SET is_read=TRUE, read_at=CURRENT_TIMESTAMP WHERE id=:id AND user_id=:uid');
$stmt->execute([':id'=>$itemId, ':uid'=>$userId]);
header('Location: index.php');
exit;
