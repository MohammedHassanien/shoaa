<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('رقم المحاضرة غير صحيح.');
}

$s = $pdo->prepare('SELECT l.*, c.teacher_id, c.class_name FROM lessons l JOIN classrooms c ON c.id = l.classroom_id WHERE l.id = :id');
$s->execute(['id' => $id]);
$lesson = $s->fetch();
if (!$lesson) {
    http_response_code(404);
    exit('المحاضرة غير موجودة.');
}

$u = $_SESSION['user'];
$role = $u['role'] ?? '';

if ($role === 'student') {
    $a = $pdo->prepare('SELECT 1 FROM classroom_students WHERE classroom_id = :c AND student_id = :s');
    $a->execute(['c' => $lesson['classroom_id'], 's' => $u['id']]);
    if (!$a->fetch()) {
        http_response_code(403);
        exit('يجب الانضمام إلى الفصل أولاً.');
    }
} elseif ($role === 'teacher') {
    if ((int) $lesson['teacher_id'] !== (int) $u['id']) {
        http_response_code(403);
        exit('ليس لديك صلاحية.');
    }
} else {
    http_response_code(403);
    exit('ليس لديك صلاحية.');
}

$active = $role === 'teacher' ? 'classes' : 'home';
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="../assets/dashboard.css">
<title><?= e($lesson['title']) ?> | شعاع</title>
<style>
.player{width:100%;max-width:960px;margin:16px auto 0}
.player video{display:block;width:100%;max-height:70vh;background:#000;border-radius:12px}
.lesson-desc{max-width:960px;margin:14px auto 0;line-height:1.8;white-space:pre-line}
</style>
</head>
<body>
<div class="app">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="main">
<header class="top">
    <div class="top-actions"><button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="فتح القائمة">☰</button><b><?= e($lesson['class_name']) ?></b></div>
    <span class="user"><?= e($u['name'] ?? '') ?></span>
</header>
<main class="container">
    <div class="page-head">
        <div>
            <h1><?= e($lesson['title']) ?></h1>
            <p class="muted"><?= e($lesson['class_name']) ?> · <?= e(substr((string) $lesson['created_at'], 0, 10)) ?></p>
        </div>
        <a class="btn secondary" href="list.php?class_id=<?= (int) $lesson['classroom_id'] ?>">العودة للمحاضرات</a>
    </div>

    <section class="panel">
        <div class="player">
            <video controls controlsList="nodownload" playsinline preload="metadata" src="video.php?id=<?= (int) $lesson['id'] ?>"></video>
        </div>
        <?php if (trim((string) $lesson['description']) !== ''): ?>
            <div class="lesson-desc"><?= e($lesson['description']) ?></div>
        <?php endif; ?>
    </section>
</main>
</div>
</div>
</body>
</html>
