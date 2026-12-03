<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$cid = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
if (!$cid) {
    http_response_code(400);
    exit('رقم الفصل غير صحيح.');
}

$role = $_SESSION['user']['role'] ?? '';
$uid = (int) ($_SESSION['user']['id'] ?? 0);

if ($role === 'student') {
    $a = $pdo->prepare('SELECT c.id, c.class_name FROM classrooms c JOIN classroom_students cs ON cs.classroom_id = c.id WHERE c.id = :c AND cs.student_id = :u');
} elseif ($role === 'teacher') {
    $a = $pdo->prepare('SELECT id, class_name FROM classrooms WHERE id = :c AND teacher_id = :u');
} else {
    http_response_code(403);
    exit('هذه الصفحة مخصصة للطلاب والمدرسين.');
}
$a->execute(['c' => $cid, 'u' => $uid]);
$class = $a->fetch();
if (!$class) {
    http_response_code(403);
    exit('ليس لديك صلاحية لهذا الفصل.');
}

$s = $pdo->prepare('SELECT id, title, description, created_at FROM lessons WHERE classroom_id = :c ORDER BY created_at DESC');
$s->execute(['c' => $cid]);
$lessons = $s->fetchAll();

$active = $role === 'teacher' ? 'classes' : 'home';
$backUrl = $role === 'teacher' ? '../teacher/dashboard.php' : '../student/dashboard.php';
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="../assets/dashboard.css">
<title>المحاضرات | شعاع</title>
<style>
.lesson-card h3{margin:0 0 6px}
.lesson-card p{margin:0 0 12px}
</style>
</head>
<body>
<div class="app">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="main">
<header class="top">
    <div class="top-actions"><button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="فتح القائمة">☰</button><b>محاضرات الفصل</b></div>
    <span class="user"><?= e($_SESSION['user']['name'] ?? '') ?></span>
</header>
<main class="container">
    <div class="page-head">
        <div>
            <h1><?= e($class['class_name']) ?></h1>
            <p class="muted">عدد المحاضرات: <?= count($lessons) ?></p>
        </div>
        <div class="top-actions" style="flex-wrap:wrap">
            <?php if ($role === 'teacher'): ?>
                <a class="btn" href="create.php?class_id=<?= (int) $cid ?>">＋ إضافة محاضرة</a>
            <?php endif; ?>
            <a class="btn secondary" href="<?= $backUrl ?>">العودة للوحة التحكم</a>
        </div>
    </div>

    <section class="panel">
        <h2>المحاضرات</h2>
        <?php if (!$lessons): ?>
            <p class="muted">لا توجد محاضرات حتى الآن.</p>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($lessons as $l): ?>
                    <article class="item lesson-card">
                        <h3><?= e($l['title']) ?></h3>
                        <?php if (trim((string) $l['description']) !== ''): ?>
                            <p class="muted"><?= e($l['description']) ?></p>
                        <?php endif; ?>
                        <p class="muted"><?= e(substr((string) $l['created_at'], 0, 10)) ?></p>
                        <a class="btn small" href="watch.php?id=<?= (int) $l['id'] ?>">▶ مشاهدة المحاضرة</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
</div>
</div>
</body>
</html>
