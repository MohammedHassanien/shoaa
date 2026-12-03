<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
require_once __DIR__ . '/../includes/admin_tools.php';

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

$q = trim((string) ($_GET['q'] ?? ''));
$roleFilter = (string) ($_GET['role'] ?? '');
$statusFilter = (string) ($_GET['status'] ?? 'active');

$sql = "SELECT id, name, email, role, is_active, created_at
        FROM users
        WHERE deleted_at IS NULL";
$params = [];

if ($q !== '') {
    $sql .= " AND (name ILIKE :q OR email ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if (in_array($roleFilter, ['student', 'teacher', 'admin'], true)) {
    $sql .= " AND role = :role";
    $params[':role'] = $roleFilter;
}
if ($statusFilter === 'active') {
    $sql .= " AND is_active = TRUE";
} elseif ($statusFilter === 'inactive') {
    $sql .= " AND is_active = FALSE";
} elseif ($statusFilter === 'deleted') {
    $sql = str_replace('WHERE deleted_at IS NULL', 'WHERE deleted_at IS NOT NULL', $sql);
}
$sql .= " ORDER BY created_at DESC NULLS LAST LIMIT 250";

$roleLabels = ['student' => 'طالب', 'teacher' => 'مدرس', 'admin' => 'مسؤول'];
$flashClass = (($flash['type'] ?? 'success') === 'error') ? 'error' : 'success';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/dashboard.css">
<title>إدارة الحسابات | شعاع</title>
<style>
.admin-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}
.admin-form-grid input,.admin-form-grid select,.filters input,.filters select{width:100%;padding:10px;border:1px solid #d8dce5;border-radius:9px}
.admin-actions{display:flex;gap:7px;flex-wrap:wrap}.admin-actions form{display:inline}
.admin-table td{vertical-align:middle}.flash{padding:12px;border-radius:9px;margin:12px 0}.flash.success{background:#e8f6ee;color:#1d6b3f}.flash.error{background:#fdecea;color:#a12b24}
</style>
</head>
<body>
<div class="app">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="main">
<header class="top">
    <div class="top-actions"><button class="menu-btn" type="button" onclick="toggleSidebar()">☰</button><b>إدارة الحسابات</b></div>
    <span><?= shoaa_admin_h($_SESSION['user']['name'] ?? '') ?></span>
</header>
<main class="container">
    <div class="page-head">
        <div><h1>إدارة الحسابات</h1><p class="muted">إنشاء الحسابات وتعديلها وإيقافها وإعادة تعيين كلمات المرور.</p></div>
        <a class="btn secondary" href="dashboard.php">لوحة الإدارة</a>
    </div>

    <?php if ($flash): ?>
        <div class="flash <?= $flashClass ?>" role="status"><?= shoaa_admin_h($flash['message'] ?? '') ?></div>
    <?php endif; ?>

    <section class="panel">
        <h2>إضافة حساب جديد</h2>
        <form method="post" action="user_action.php">
            <?= shoaa_admin_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="admin-form-grid">
                <label>الاسم<input name="name" maxlength="120" required></label>
                <label>البريد الإلكتروني<input name="email" type="email" maxlength="190" required></label>
                <label>الدور<select name="role"><option value="student">طالب</option><option value="teacher">مدرس</option><option value="admin">مسؤول</option></select></label>
                <label>كلمة مرور مؤقتة<input name="password" type="password" minlength="8" autocomplete="new-password" required></label>
            </div>
            <p class="muted">سيتم تخزين كلمة المرور كقيمة hash وليس كنص عادي.</p>
            <button class="btn" type="submit">إنشاء الحساب</button>
        </form>
    </section>

    <section class="panel" style="margin-top:18px">
        <h2>الحسابات</h2>
        <form class="filters admin-form-grid" method="get">
            <label>بحث<input name="q" value="<?= shoaa_admin_h($q) ?>" placeholder="الاسم أو البريد"></label>
            <label>الدور<select name="role">
                <option value="">كل الأدوار</option>
                <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>طالب</option>
                <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>مدرس</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>مسؤول</option>
            </select></label>
            <label>الحالة<select name="status">
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>النشطون</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>الموقوفون</option>
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>كل الحسابات غير المحذوفة</option>
                <option value="deleted" <?= $statusFilter === 'deleted' ? 'selected' : '' ?>>المحذوفة (أرشيف)</option>
            </select></label>
            <div style="align-self:end"><button class="btn secondary" type="submit">تطبيق الفلتر</button></div>
        </form>

        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>الاسم</th><th>البريد</th><th>الدور</th><th>الحالة</th><th>التسجيل</th><th>الإجراءات</th></tr></thead>
            <tbody>
            <?php if (!$users): ?>
                <tr><td colspan="6">لا توجد حسابات مطابقة.</td></tr>
            <?php else: foreach ($users as $u): ?>
                <tr>
                    <td><?= shoaa_admin_h($u['name']) ?></td>
                    <td><?= shoaa_admin_h($u['email']) ?></td>
                    <td><?= shoaa_admin_h($roleLabels[$u['role']] ?? $u['role']) ?></td>
                    <td><?= $statusFilter === 'deleted' ? 'في الأرشيف' : (filter_var($u['is_active'], FILTER_VALIDATE_BOOLEAN) ? 'نشط' : 'موقوف') ?></td>
                    <td><?= shoaa_admin_h($u['created_at'] ?? '') ?></td>
                    <td>
                        <div class="admin-actions">
                            <?php if ($statusFilter === 'deleted'): ?>
                                <form method="post" action="user_action.php">
                                    <?= shoaa_admin_csrf_field() ?>
                                    <input type="hidden" name="action" value="restore">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button class="btn small" type="submit">استعادة</button>
                                </form>
                            <?php else: ?>
                                <details>
                                    <summary class="btn secondary small">تعديل</summary>
                                    <form method="post" action="user_action.php" style="min-width:220px;padding:10px">
                                        <?= shoaa_admin_csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <label>الاسم<input name="name" value="<?= shoaa_admin_h($u['name']) ?>" required></label>
                                        <label>البريد<input name="email" type="email" value="<?= shoaa_admin_h($u['email']) ?>" required></label>
                                        <label>الدور<select name="role">
                                            <option value="student" <?= $u['role']==='student'?'selected':'' ?>>طالب</option>
                                            <option value="teacher" <?= $u['role']==='teacher'?'selected':'' ?>>مدرس</option>
                                            <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>مسؤول</option>
                                        </select></label>
                                        <button class="btn small" type="submit">حفظ التعديلات</button>
                                    </form>
                                </details>
                                <form method="post" action="user_action.php">
                                    <?= shoaa_admin_csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button class="btn secondary small" type="submit"><?= filter_var($u['is_active'], FILTER_VALIDATE_BOOLEAN) ? 'إيقاف' : 'تفعيل' ?></button>
                                </form>
                                <details>
                                    <summary class="btn secondary small">تغيير كلمة المرور</summary>
                                    <form method="post" action="user_action.php" style="min-width:220px;padding:10px">
                                        <?= shoaa_admin_csrf_field() ?>
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <label>كلمة المرور الجديدة<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
                                        <button class="btn small" type="submit">حفظ كلمة المرور</button>
                                    </form>
                                </details>
                                <form method="post" action="user_action.php" onsubmit="return confirm('سيتم نقل الحساب إلى الأرشيف وتعطيله. هل تريد المتابعة؟')">
                                    <?= shoaa_admin_csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button class="btn danger small" type="submit">حذف</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </section>
</main>
</div>
</div>
</body>
</html>
