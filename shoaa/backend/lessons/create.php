<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('teacher');
$role = 'teacher';
$active = 'classes';

$classId = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
if (!$classId) {
    http_response_code(400);
    exit('رقم الفصل غير صحيح.');
}

$s = $pdo->prepare('SELECT id, class_name FROM classrooms WHERE id = :id AND teacher_id = :t');
$s->execute(['id' => $classId, 't' => $_SESSION['user']['id']]);
$class = $s->fetch();
if (!$class) {
    http_response_code(404);
    exit('الفصل غير موجود أو ليس تابعاً لك.');
}

$error = '';
$title = '';
$desc = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $desc = trim((string) ($_POST['description'] ?? ''));
    $f = $_FILES['video'] ?? null;
    $allowed = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/ogg' => 'ogv'];

    if ($title === '') {
        $error = 'اكتب عنوان المحاضرة.';
    } elseif ($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        $error = 'حجم الملف أكبر من المسموح به على الخادم.';
    } elseif (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        $error = 'اختر ملف فيديو صالحاً.';
    } elseif ($f['size'] > 300 * 1024 * 1024) {
        $error = 'الحد الأقصى لحجم الفيديو 300 ميجابايت.';
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($allowed[$mime])) {
            $error = 'الصيغ المدعومة حالياً MP4 وWEBM وOGG.';
        } else {
            $dir = __DIR__ . '/../storage/videos/';
            if (!is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $dest = $dir . $filename;

            if (!move_uploaded_file($f['tmp_name'], $dest)) {
                $error = 'تعذر حفظ الفيديو.';
            } else {
                try {
                    $q = $pdo->prepare('INSERT INTO lessons(classroom_id, title, description, video_filename) VALUES(:c, :t, :d, :v)');
                    $q->execute(['c' => $classId, 't' => $title, 'd' => $desc, 'v' => $filename]);
                    header('Location: list.php?class_id=' . $classId);
                    exit;
                } catch (Throwable $e) {
                    @unlink($dest); // لا نترك فيديو يتيمًا بدون سجل
                    error_log('SHOAA lesson create: ' . $e->getMessage());
                    $error = 'تعذر حفظ المحاضرة. حاول مرة أخرى.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="../assets/dashboard.css">
<title>إضافة محاضرة | شعاع</title>
<style>
.lesson-form{display:grid;gap:14px;max-width:720px}
.lesson-form input,.lesson-form textarea{width:100%;padding:11px;border:1px solid #d8dce5;border-radius:9px;font:inherit;box-sizing:border-box}
.lesson-form label{display:grid;gap:6px;font-weight:600}
.form-error{padding:12px;border-radius:9px;margin:0 0 14px;background:#fdecea;color:#a12b24}
</style>
</head>
<body>
<div class="app">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="main">
<header class="top">
    <div class="top-actions"><button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="فتح القائمة">☰</button><b>إضافة محاضرة</b></div>
    <span class="user"><?= e($_SESSION['user']['name'] ?? '') ?></span>
</header>
<main class="container">
    <div class="page-head">
        <div>
            <h1>رفع محاضرة</h1>
            <p class="muted">الفصل: <?= e($class['class_name']) ?></p>
        </div>
        <a class="btn secondary" href="list.php?class_id=<?= (int) $classId ?>">العودة للمحاضرات</a>
    </div>

    <section class="panel">
        <?php if ($error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form class="lesson-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>عنوان المحاضرة<input name="title" value="<?= e($title) ?>" required></label>
            <label>الوصف<textarea name="description" rows="3"><?= e($desc) ?></textarea></label>
            <label>ملف الفيديو (MP4 / WEBM / OGG، حتى 300MB)
                <input type="file" name="video" accept="video/mp4,video/webm,video/ogg" required>
            </label>
            <div><button class="btn" type="submit">رفع المحاضرة</button></div>
        </form>
    </section>
</main>
</div>
</div>
</body>
</html>
