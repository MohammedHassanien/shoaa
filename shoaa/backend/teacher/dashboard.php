<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('teacher');
$role='teacher'; $active='home';
$s=$pdo->prepare('SELECT c.*, (SELECT COUNT(*) FROM classroom_students cs JOIN users su ON su.id=cs.student_id WHERE cs.classroom_id=c.id AND su.deleted_at IS NULL) student_count FROM classrooms c WHERE teacher_id=:id ORDER BY created_at DESC');
$s->execute(['id'=>$_SESSION['user']['id']]); $classes=$s->fetchAll();
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="../assets/dashboard.css"><title>لوحة المدرس | شعاع</title></head><body><div class="app">
<?php include __DIR__.'/../includes/sidebar.php'; ?><div class="main"><header class="top"><div class="top-actions"><button class="menu-btn" onclick="toggleSidebar()" aria-label="فتح القائمة">☰</button><b>لوحة المدرس</b></div><a class="btn secondary small" href="../notifications/index.php">🔔 الإشعارات</a><span class="user"><?= e($_SESSION['user']['name']) ?></span></header>
<main class="container"><div class="page-head"><div><h1>مرحباً، <?= e($_SESSION['user']['name']) ?></h1><p class="muted">إدارة فصولك وطلابك ومحاضراتك من مكان واحد.</p></div><a class="btn" href="../classrooms/create.php">＋ إنشاء فصل</a></div>
<div class="grid"><article class="panel stat"><div class="ico">📚</div><div><b><?= count($classes) ?></b><span>الفصول التي تديرها</span></div></article><article class="panel stat"><div class="ico">🎓</div><div><b><?= array_sum(array_map(fn($c)=>(int)$c['student_count'],$classes)) ?></b><span>إجمالي الطلاب بفصولك</span></div></article></div>
<section class="panel" id="classes"><h2>فصولي</h2><?php if(!$classes): ?><p class="muted">لم تنشئ أي فصل حتى الآن.</p><?php else: ?><div class="grid"><?php foreach($classes as $c): ?><article class="item"><h3><?= e($c['class_name']) ?></h3><p class="muted"><?= e($c['description'] ?? '') ?></p><p>كود الانضمام: <span class="code"><?= e($c['join_code']) ?></span></p><p class="muted">عدد الطلاب: <?= (int)$c['student_count'] ?></p><div class="top-actions" style="flex-wrap:wrap"><a class="btn small" href="../lessons/create.php?class_id=<?= (int)$c['id'] ?>">＋ إضافة محاضرة</a><a class="btn secondary small" href="students.php?class_id=<?= (int)$c['id'] ?>">إدارة الطلاب</a><a class="btn secondary small" href="../lessons/list.php?class_id=<?= (int)$c['id'] ?>">المحاضرات</a></div></article><?php endforeach; ?></div><?php endif; ?></section>
</main></div></div></body></html>
