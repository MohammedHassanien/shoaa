<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('teacher');
$role='teacher';$active='classes';
$classId=filter_input(INPUT_GET,'class_id',FILTER_VALIDATE_INT);
if(!$classId){http_response_code(400);exit('رقم الفصل غير صحيح.');}
$own=$pdo->prepare('SELECT id,class_name FROM classrooms WHERE id=:cid AND teacher_id=:tid');
$own->execute(['cid'=>$classId,'tid'=>$_SESSION['user']['id']]);$class=$own->fetch();
if(!$class){http_response_code(404);exit('الفصل غير موجود أو ليس لديك صلاحية لإدارته.');}
$s=$pdo->prepare('SELECT u.id,u.name,u.email,cs.joined_at FROM classroom_students cs JOIN users u ON u.id=cs.student_id WHERE cs.classroom_id=:cid AND u.deleted_at IS NULL ORDER BY cs.joined_at DESC');
$s->execute(['cid'=>$classId]);$students=$s->fetchAll();
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="../assets/dashboard.css"><title>طلاب الفصل | شعاع</title></head><body><div class="app">
<?php include __DIR__.'/../includes/sidebar.php'; ?><div class="main"><header class="top"><div class="top-actions"><button class="menu-btn" onclick="toggleSidebar()">☰</button><b>إدارة الطلاب</b></div><span class="user"><?= e($_SESSION['user']['name']) ?></span></header>
<main class="container"><div class="page-head"><div><h1><?= e($class['class_name']) ?></h1><p class="muted">الطلاب المسجلون في هذا الفصل: <?= count($students) ?></p></div><a class="btn secondary" href="dashboard.php">العودة للوحة التحكم</a></div>
<section class="panel"><h2>قائمة الطلاب</h2><?php if(!$students): ?><p class="muted">لا يوجد طلاب في هذا الفصل حتى الآن.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>الاسم</th><th>البريد الإلكتروني</th><th>تاريخ الانضمام</th><th>إجراء</th></tr></thead><tbody><?php foreach($students as $st): ?><tr><td><?= e($st['name']) ?></td><td><?= e($st['email']) ?></td><td><?= e($st['joined_at']) ?></td><td><form class="inline" method="post" action="remove_student.php" onsubmit="return confirm('هل تريد إزالة هذا الطالب من الفصل؟')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="class_id" value="<?= (int)$classId ?>"><input type="hidden" name="student_id" value="<?= (int)$st['id'] ?>"><button class="btn danger small" type="submit">إزالة من الفصل</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</main></div></div></body></html>
