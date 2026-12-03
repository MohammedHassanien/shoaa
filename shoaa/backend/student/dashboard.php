<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('student');
$role = 'student';
$active = 'home';
$s = $pdo->prepare('SELECT c.id,c.class_name,c.description,u.name teacher_name FROM classrooms c JOIN classroom_students cs ON cs.classroom_id=c.id JOIN users u ON u.id=c.teacher_id WHERE cs.student_id=:id ORDER BY cs.joined_at DESC');
$s->execute(['id' => $_SESSION['user']['id']]);
$classes = $s->fetchAll();
?>
<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="../assets/dashboard.css">
    <title>لوحة الطالب | شعاع</title>
</head>

<body>
    <div class="app">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?><div class="main">
            <header class="top">
                <div class="top-actions"><button class="menu-btn" onclick="toggleSidebar()" aria-label="فتح القائمة">☰</button><b>لوحة الطالب</b></div><a class="btn secondary small" href="../notifications/index.php">🔔 الإشعارات</a><span class="user"><?= e($_SESSION['user']['name']) ?></span>
            </header>
            <main class="container">
                <div class="page-head">
                    <div>
                        <h1>أهلاً <?= e($_SESSION['user']['name']) ?></h1>
                        <p class="muted">تابع فصولك ومحاضراتك التعليمية.</p>
                    </div><a class="btn" href="../classrooms/join.php">＋ الانضمام إلى فصل</a>
                </div>
                <section class="panel" id="classes">
                    <h2>فصولي</h2><?php if (!$classes): ?><p class="muted">لم تنضم لأي فصل بعد. اطلب كود الانضمام من مدرسك.</p><?php else: ?><div class="grid"><?php foreach ($classes as $c): ?><article class="item">
                                    <h3><?= e($c['class_name']) ?></h3>
                                    <p>المدرس: <?= e($c['teacher_name']) ?></p>
                                    <p class="muted"><?= e($c['description'] ?? '') ?></p><a class="btn" href="../lessons/list.php?class_id=<?= (int)$c['id'] ?>">عرض المحاضرات</a>
                                </article><?php endforeach; ?></div><?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</body>

</html>