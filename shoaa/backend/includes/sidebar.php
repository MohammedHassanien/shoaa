<?php
// يتطلب bootstrap.php قبل تضمين هذا الملف.
$role = $role ?? ($_SESSION['user']['role'] ?? 'student');
$active = $active ?? 'home';

// تحديد ما إذا كانت الصفحة داخل مجلد الدور (teacher/student/admin)
// أو في جذر المشروع مثل settings.php.
$currentDir = basename(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')));
$insideRoleDir = in_array($currentDir, ['teacher', 'student', 'admin'], true);

$rootPrefix = $insideRoleDir ? '../' : '';
$rolePrefix = $insideRoleDir ? '' : ($role . '/');

$items = [
    'admin' => [
        ['home', $rolePrefix . 'dashboard.php', '▦', 'الرئيسية'],
        ['users', $rolePrefix . 'dashboard.php#users', '👥', 'الحسابات'],
        ['settings', $rootPrefix . 'settings.php', '⚙', 'الإعدادات'],
    ],
    'teacher' => [
        ['home', $rolePrefix . 'dashboard.php', '▦', 'الرئيسية'],
        ['classes', $rolePrefix . 'dashboard.php#classes', '📚', 'فصولي'],
        ['create', $rootPrefix . 'classrooms/create.php', '＋', 'إنشاء فصل'],
        ['settings', $rootPrefix . 'settings.php', '⚙', 'الإعدادات'],
    ],
    'student' => [
        ['home', $rolePrefix . 'dashboard.php', '▦', 'الرئيسية'],
        ['classes', $rolePrefix . 'dashboard.php#classes', '📚', 'فصولي'],
        ['join', $rootPrefix . 'classrooms/join.php', '＋', 'انضمام لفصل'],
        ['settings', $rootPrefix . 'settings.php', '⚙', 'الإعدادات'],
    ],
];

$labels = ['admin' => 'الإدارة', 'teacher' => 'المدرس', 'student' => 'الطالب'];
?>
<aside class="sidebar" id="sidebar">
    <div class="brand">شُعاع<small><?= e($labels[$role] ?? '') ?></small></div>
    <?php foreach (($items[$role] ?? []) as [$key, $href, $icon, $label]): ?>
        <a class="nav <?= $key === $active ? 'active' : '' ?>" href="<?= e($href) ?>">
            <span><?= e($icon) ?></span><?= e($label) ?>
        </a>
    <?php endforeach; ?>
    <div class="spacer"></div>
    <a class="nav" href="<?= e($rootPrefix . 'auth/logout.php') ?>"><span>⎋</span>تسجيل الخروج</a>
</aside>
<div class="overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<script>
function toggleSidebar() {
    document.getElementById('sidebar')?.classList.toggle('open');
    document.getElementById('sidebarOverlay')?.classList.toggle('show');
}
(function () {
    const saved = localStorage.getItem('shoaa-theme');
    if (saved === 'dark' || saved === 'light') {
        document.documentElement.dataset.theme = saved;
    }
})();
</script>
