<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
require_once __DIR__ . '/../includes/admin_tools.php';

$actionLabels = [
    'user_created'      => 'إنشاء حساب',
    'user_updated'      => 'تعديل حساب',
    'user_activated'    => 'تفعيل حساب',
    'user_deactivated'  => 'إيقاف حساب',
    'user_archived'     => 'أرشفة حساب',
    'user_restored'     => 'استعادة حساب',
    'password_reset'    => 'تغيير كلمة مرور',
    'notification_sent' => 'إرسال إشعار',
];
$detailLabels = [
    'role' => 'الدور',
    'audience' => 'الجمهور',
    'recipient_count' => 'عدد المستلمين',
    'notification_id' => 'رقم الإشعار',
];

function shoaa_format_details($raw, array $labels): string
{
    if ($raw === null || $raw === '') {
        return '';
    }
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        return (string) $raw;
    }
    $parts = [];
    foreach ($data as $k => $v) {
        $parts[] = ($labels[$k] ?? $k) . ': ' . (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE));
    }
    return implode(' · ', $parts);
}

$perPage = 50;
$total = (int) $pdo->query('SELECT COUNT(*) FROM admin_logs')->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * $perPage;

$logs = $pdo->query("
    SELECT l.id, l.action, l.details, l.created_at,
           a.name AS admin_name, t.name AS target_name
    FROM admin_logs l
    LEFT JOIN users a ON a.id = l.admin_id
    LEFT JOIN users t ON t.id = l.target_user_id
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT {$perPage} OFFSET {$offset}
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="../assets/dashboard.css">
<title>سجل العمليات | شعاع</title>
<style>.pager{display:flex;gap:10px;align-items:center;justify-content:center;margin-top:16px}</style>
</head>
<body>
<div class="app">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="main">
<header class="top"><div class="top-actions"><button class="menu-btn" type="button" onclick="toggleSidebar()">☰</button><b>سجل العمليات</b></div></header>
<main class="container">
    <div class="page-head">
        <div><h1>سجل العمليات الإدارية</h1><p class="muted">إجمالي العمليات المسجلة: <?= $total ?></p></div>
        <a class="btn secondary" href="dashboard.php">لوحة الإدارة</a>
    </div>
    <section class="panel">
        <div class="table-wrap">
        <table>
            <thead><tr><th>العملية</th><th>المسؤول</th><th>الحساب المستهدف</th><th>التفاصيل</th><th>التاريخ</th></tr></thead>
            <tbody>
            <?php if (!$logs): ?>
                <tr><td colspan="5">لا توجد عمليات مسجلة.</td></tr>
            <?php else: foreach ($logs as $l): ?>
                <tr>
                    <td><?= shoaa_admin_h($actionLabels[$l['action']] ?? $l['action']) ?></td>
                    <td><?= shoaa_admin_h($l['admin_name'] ?? 'حساب محذوف') ?></td>
                    <td><?= shoaa_admin_h($l['target_name'] ?? '—') ?></td>
                    <td><?= shoaa_admin_h(shoaa_format_details($l['details'] ?? null, $detailLabels)) ?></td>
                    <td><?= shoaa_admin_h($l['created_at']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
        <?php if ($pages > 1): ?>
        <div class="pager">
            <?php if ($page > 1): ?><a class="btn secondary small" href="?page=<?= $page - 1 ?>">السابق</a><?php endif; ?>
            <span class="muted">صفحة <?= $page ?> من <?= $pages ?></span>
            <?php if ($page < $pages): ?><a class="btn secondary small" href="?page=<?= $page + 1 ?>">التالي</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </section>
</main>
</div>
</div>
</body>
</html>
