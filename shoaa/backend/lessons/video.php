<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit;
}

$s = $pdo->prepare('SELECT l.video_filename, l.classroom_id, c.teacher_id FROM lessons l JOIN classrooms c ON c.id = l.classroom_id WHERE l.id = :id');
$s->execute(['id' => $id]);
$l = $s->fetch();
if (!$l) {
    http_response_code(404);
    exit;
}

$u = $_SESSION['user'];
$allowed = false;
if (($u['role'] ?? '') === 'teacher') {
    $allowed = (int) $l['teacher_id'] === (int) $u['id'];
} elseif (($u['role'] ?? '') === 'student') {
    $a = $pdo->prepare('SELECT 1 FROM classroom_students WHERE classroom_id = :c AND student_id = :s');
    $a->execute(['c' => $l['classroom_id'], 's' => $u['id']]);
    $allowed = (bool) $a->fetch();
}
if (!$allowed) {
    http_response_code(403);
    exit;
}

$path = __DIR__ . '/../storage/videos/' . basename((string) $l['video_filename']);
if (!is_file($path) || ($size = filesize($path)) === 0) {
    http_response_code(404);
    exit;
}

// نفك قفل الجلسة قبل البث حتى لا يتجمد باقي الموقع أثناء مشاهدة الفيديو.
session_write_close();

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
$start = 0;
$end = $size - 1;

// دعم Range: ضروري لتقديم/تأخير الفيديو، وSafari لا يشغّل الفيديو بدونه.
if (isset($_SERVER['HTTP_RANGE'])) {
    if (!preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $m) || ($m[1] === '' && $m[2] === '')) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    if ($m[1] === '') {
        $start = max(0, $size - (int) $m[2]);
    } else {
        $start = (int) $m[1];
        if ($m[2] !== '') {
            $end = min((int) $m[2], $size - 1);
        }
    }
    if ($start > $end || $start >= $size) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes {$start}-{$end}/{$size}");
}

$length = $end - $start + 1;
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $mime);
header('Accept-Ranges: bytes');
header('Content-Length: ' . $length);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0');

$fh = fopen($path, 'rb');
fseek($fh, $start);
$left = $length;
while ($left > 0 && !feof($fh) && !connection_aborted()) {
    $chunk = fread($fh, min(131072, $left));
    if ($chunk === false) {
        break;
    }
    echo $chunk;
    $left -= strlen($chunk);
    flush();
}
fclose($fh);
