<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
require_once __DIR__ . '/../includes/admin_tools.php';

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    $audience = (string) ($_POST['audience'] ?? 'all');
    $targetId = filter_input(INPUT_POST, 'target_user_id', FILTER_VALIDATE_INT);

    if ($title === '' || mb_strlen($title) > 180 || $message === '' || mb_strlen($message) > 5000) {
        shoaa_admin_flash_redirect('notifications.php', 'error', 'اكتب عنوانًا لا يتجاوز 180 حرفًا ورسالة غير فارغة لا تتجاوز 5000 حرف.');
    }
    if (!in_array($audience, ['all', 'student', 'teacher', 'specific'], true)) {
        shoaa_admin_flash_redirect('notifications.php', 'error', 'نوع المستلمين غير صحيح.');
    }
    if ($audience === 'specific' && (!$targetId || $targetId < 1)) {
        shoaa_admin_flash_redirect('notifications.php', 'error', 'اختر مستخدمًا صحيحًا.');
    }

    try {
        $pdo->beginTransaction();
        $senderId = (int) ($_SESSION['user']['id'] ?? 0);

        $stmt = $pdo->prepare('INSERT INTO notifications (title, message, sender_id) VALUES (:title,:message,:sender) RETURNING id');
        $stmt->execute([':title' => $title, ':message' => $message, ':sender' => $senderId]);
        $notificationId = (int) $stmt->fetchColumn();

        // إدراج جماعي بدل loop: استعلام واحد مهما كان عدد المستلمين.
        $sql = "INSERT INTO user_notifications (notification_id, user_id)
                SELECT {$notificationId}, id FROM users
                WHERE is_active = TRUE AND deleted_at IS NULL";
        $params = [];
        if ($audience === 'specific') {
            $sql .= ' AND id = :uid';
            $params[':uid'] = $targetId;
        } elseif ($audience !== 'all') {
            $sql .= ' AND role = :role';
            $params[':role'] = $audience;
        }
        $sql .= ' ON CONFLICT DO NOTHING';

        $ins = $pdo->prepare($sql);
        $ins->execute($params);
        $count = $ins->rowCount();
        if ($count === 0) {
            throw new RuntimeException('لا يوجد مستلمون مطابقون.');
        }

        shoaa_admin_log($pdo, 'notification_sent', null, [
            'notification_id' => $notificationId,
            'audience' => $audience,
            'recipient_count' => $count,
        ]);
        $pdo->commit();
        shoaa_admin_flash_redirect('notifications.php', 'success', 'تم إرسال الإشعار إلى ' . $count . ' حساب.');
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        shoaa_admin_flash_redirect('notifications.php', 'error', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('SHOAA notification send: ' . $e->getMessage());
        shoaa_admin_flash_redirect('notifications.php', 'error', 'لم يتم إرسال الإشعار. تأكد من وجود الجداول.');
    }
}

$users = $pdo->query("SELECT id,name,email FROM users WHERE is_active=TRUE AND deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$recent = $pdo->query("
    SELECT n.id,n.title,n.created_at,u.name AS sender_name,COUNT(un.id) AS recipient_count
    FROM notifications n
    LEFT JOIN users u ON u.id=n.sender_id
    LEFT JOIN user_notifications un ON un.notification_id=n.id
    GROUP BY n.id,u.name
    ORDER BY n.created_at DESC
    LIMIT 30
")->fetchAll(PDO::FETCH_ASSOC);
$flashClass = (($flash['type'] ?? 'success') === 'error') ? 'error' : 'success';
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/dashboard.css"><title>إدارة الإشعارات | شعاع</title>
<style>
.admin-form{display:grid;gap:12px}
.admin-form input,.admin-form textarea,.admin-form select{width:100%;padding:11px;border:1px solid #d8dce5;border-radius:9px}
.flash{padding:12px;border-radius:9px;margin:12px 0}
.flash.success{background:#e8f6ee;color:#1d6b3f}
.flash.error{background:#fdecea;color:#a12b24}
</style>
</head>
<body><div class="app">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="main">
<header class="top"><div class="top-actions"><button class="menu-btn" type="button" onclick="toggleSidebar()">☰</button><b>الإشعارات</b></div><span><?= shoaa_admin_h($_SESSION['user']['name'] ?? '') ?></span></header>
<main class="container">
<div class="page-head"><div><h1>مركز الإعلانات والتنبيهات</h1><p class="muted">الرسائل تظهر داخل حسابات المستخدمين في SHOA'A فقط.</p></div><a class="btn secondary" href="dashboard.php">لوحة الإدارة</a></div>
<?php if ($flash): ?><div class="flash <?= $flashClass ?>" role="status"><?= shoaa_admin_h($flash['message'] ?? '') ?></div><?php endif; ?>
<section class="panel">
<h2>إرسال إشعار جديد</h2>
<form class="admin-form" method="post">
<?= shoaa_admin_csrf_field() ?>
<label>عنوان الإشعار<input name="title" maxlength="180" required></label>
<label>نص الرسالة<textarea name="message" rows="5" maxlength="5000" required></textarea></label>
<label>إرسال إلى<select name="audience" id="audience">
<option value="all">كل الحسابات النشطة</option><option value="student">الطلاب فقط</option><option value="teacher">المدرسون فقط</option><option value="specific">مستخدم محدد</option>
</select></label>
<div id="specific-wrap" hidden><label>المستخدم<select name="target_user_id" id="target-user"><option value="">اختر المستخدم</option>
<?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"><?= shoaa_admin_h($u['name'] . ' — ' . $u['email']) ?></option><?php endforeach; ?>
</select></label></div>
<button class="btn" type="submit">إرسال الإشعار</button>
</form>
</section>
<section class="panel" style="margin-top:18px">
<h2>سجل الإشعارات الأخيرة</h2>
<div class="table-wrap"><table><thead><tr><th>العنوان</th><th>بواسطة</th><th>المستلمون</th><th>التاريخ</th></tr></thead><tbody>
<?php if (!$recent): ?><tr><td colspan="4">لا توجد إشعارات بعد.</td></tr>
<?php else: foreach ($recent as $n): ?><tr><td><?= shoaa_admin_h($n['title']) ?></td><td><?= shoaa_admin_h($n['sender_name'] ?? 'حساب محذوف') ?></td><td><?= (int) $n['recipient_count'] ?></td><td><?= shoaa_admin_h($n['created_at']) ?></td></tr><?php endforeach; endif; ?>
</tbody></table></div>
</section>
</main></div></div>
<script>
const audience=document.getElementById('audience');
const wrap=document.getElementById('specific-wrap');
const target=document.getElementById('target-user');
function syncAudience(){const show=audience.value==='specific';wrap.hidden=!show;target.required=show;}
audience.addEventListener('change',syncAudience);syncAudience();
</script>
</body></html>
