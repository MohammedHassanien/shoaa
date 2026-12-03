<?php
require_once __DIR__.'/includes/bootstrap.php';
require_login();
$role=$_SESSION['user']['role'] ?? 'student';
$active='settings';
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/dashboard.css"><title>الإعدادات | شعاع</title></head><body><div class="app">
<?php include __DIR__.'/includes/sidebar.php'; ?><div class="main"><header class="top"><div class="top-actions"><button class="menu-btn" onclick="toggleSidebar()">☰</button><b>الإعدادات</b></div><span class="user"><?= e($_SESSION['user']['name']) ?></span></header>
<main class="container"><div class="page-head"><div><h1>الإعدادات</h1><p class="muted">خصص مظهر منصة شعاع حسب تفضيلك.</p></div></div><section class="panel"><h2>المظهر</h2><div class="setting-row"><div><b>الوضع الداكن</b><div class="muted">التبديل بين المظهر الفاتح والداكن.</div></div><label class="switch" aria-label="تفعيل الوضع الداكن"><input type="checkbox" id="themeToggle"><span class="slider"></span></label></div><p class="muted">يتم حفظ اختيارك على هذا المتصفح تلقائياً.</p></section></main></div></div>
<script>
(function(){const saved=localStorage.getItem('shoaa-theme');if(saved==='dark'||saved==='light')document.documentElement.dataset.theme=saved;})();
document.addEventListener('DOMContentLoaded',()=>{const t=document.getElementById('themeToggle');t.checked=document.documentElement.dataset.theme==='dark';t.addEventListener('change',()=>{const mode=t.checked?'dark':'light';document.documentElement.dataset.theme=mode;localStorage.setItem('shoaa-theme',mode);});});
</script></body></html>
