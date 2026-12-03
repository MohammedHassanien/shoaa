<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_tools.php';

$userId = (int)($_SESSION['user']['id'] ?? 0);
if ($userId < 1) {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT un.id AS user_notification_id, un.is_read, n.title, n.message,
           n.created_at, sender.name AS sender_name
    FROM user_notifications un
    JOIN notifications n ON n.id=un.notification_id
    JOIN users sender ON sender.id=n.sender_id
    WHERE un.user_id=:uid
    ORDER BY un.created_at DESC
    LIMIT 100
");
$stmt->execute([':uid'=>$userId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
$unread = 0;
foreach ($items as $item) if (!(bool)$item['is_read']) $unread++;
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="../assets/dashboard.css"><title>إشعاراتي | شعاع</title></head>
<body><div class="app">
<div class="main">
<header class="top"><b>إشعاراتي</b><span>غير مقروء: <?= $unread ?></span></header>
<main class="container">
<div class="page-head"><div><h1>مركز الإشعارات</h1><p class="muted">التحديثات والتنبيهات المرسلة إلى حسابك.</p></div></div>
<?php if (!$items): ?><section class="panel">لا توجد إشعارات حتى الآن.</section>
<?php else: foreach ($items as $item): ?>
<article class="panel" style="margin-bottom:14px">
<div style="display:flex;justify-content:space-between;gap:12px;align-items:center">
<h2><?= shoaa_admin_h($item['title']) ?></h2>
<?php if (!(bool)$item['is_read']): ?><span class="badge">جديد</span><?php else: ?><span class="muted">مقروء</span><?php endif; ?>
</div>
<p><?= nl2br(shoaa_admin_h($item['message'])) ?></p>
<small class="muted">بواسطة <?= shoaa_admin_h($item['sender_name']) ?> — <?= shoaa_admin_h($item['created_at']) ?></small>
<?php if (!(bool)$item['is_read']): ?>
<form method="post" action="mark_read.php" style="margin-top:12px">
<?= shoaa_admin_csrf_field() ?>
<input type="hidden" name="user_notification_id" value="<?= (int)$item['user_notification_id'] ?>">
<button class="btn small" type="submit">تحديد كمقروء</button>
</form>
<?php endif; ?>
</article>
<?php endforeach; endif; ?>
</main></div></div></body></html>
