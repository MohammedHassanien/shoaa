<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
require_once __DIR__ . '/../includes/admin_tools.php';

const SHOAA_ROLES = ['student', 'teacher', 'admin'];
const SHOAA_ACTIONS = ['create', 'update', 'toggle', 'reset_password', 'delete', 'restore'];
const SHOAA_PASSWORD_MSG = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل ولا تتجاوز 72 بايت (الحرف العربي = بايتان).';

/* bcrypt يتجاهل ما بعد 72 بايت، فنرفض الأطول بدل أن نقصّه بصمت. */
function shoaa_password_ok(string $p): bool
{
    return mb_strlen($p) >= 8 && strlen($p) <= 72;
}

function shoaa_fail(PDO $pdo, string $message, string $to = 'users.php'): void
{
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    shoaa_admin_flash_redirect($to, 'error', $message);
    exit;
}

function shoaa_done(PDO $pdo, string $message, string $to = 'users.php'): void
{
    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
    shoaa_admin_flash_redirect($to, 'success', $message);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('طريقة الطلب غير مسموحة.');
}
verify_csrf();

$action = (string) ($_POST['action'] ?? '');
$currentAdminId = (int) ($_SESSION['user']['id'] ?? 0);
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if (!in_array($action, SHOAA_ACTIONS, true)) {
    shoaa_fail($pdo, 'الإجراء غير معروف.');
}

try {
    // العملية وتسجيلها في transaction واحدة: إما الاثنان أو لا شيء.
    $pdo->beginTransaction();

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $role = (string) ($_POST['role'] ?? 'student');
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || mb_strlen($name) > 120 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 ||
            !in_array($role, SHOAA_ROLES, true)) {
            shoaa_fail($pdo, 'راجع الاسم والبريد والدور.');
        }
        if (!shoaa_password_ok($password)) {
            shoaa_fail($pdo, SHOAA_PASSWORD_MSG);
        }

        $passwordColumn = shoaa_user_password_column($pdo);
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, role, ' . $passwordColumn . ', is_active)
             VALUES (:name, :email, :role, :password, TRUE)
             RETURNING id'
        );
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':role' => $role,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $newId = (int) $stmt->fetchColumn();
        shoaa_admin_log($pdo, 'user_created', $newId, ['role' => $role]);
        shoaa_done($pdo, 'تم إنشاء الحساب بنجاح.');
    }

    if (!$userId || $userId < 1) {
        shoaa_fail($pdo, 'رقم الحساب غير صحيح.');
    }

    if ($action === 'update') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $role = (string) ($_POST['role'] ?? '');

        if ($name === '' || mb_strlen($name) > 120 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 ||
            !in_array($role, SHOAA_ROLES, true)) {
            shoaa_fail($pdo, 'بيانات التعديل غير صحيحة.');
        }
        // يمنع بقاء النظام بدون أي أدمن: المسؤول لا يخفّض نفسه.
        if ($userId === $currentAdminId && $role !== 'admin') {
            shoaa_fail($pdo, 'لا يمكنك تغيير دور حسابك الحالي.');
        }

        $stmt = $pdo->prepare(
            'UPDATE users SET name=:name, email=:email, role=:role
             WHERE id=:id AND deleted_at IS NULL'
        );
        $stmt->execute([':name' => $name, ':email' => $email, ':role' => $role, ':id' => $userId]);
        if ($stmt->rowCount() === 0) {
            shoaa_fail($pdo, 'الحساب غير موجود أو مؤرشف.');
        }
        shoaa_admin_log($pdo, 'user_updated', $userId, ['role' => $role]);
        shoaa_done($pdo, 'تم تحديث الحساب.');
    }

    if ($action === 'toggle') {
        if ($userId === $currentAdminId) {
            shoaa_fail($pdo, 'لا يمكنك إيقاف حساب المسؤول الذي تستخدمه حاليًا.');
        }
        $stmt = $pdo->prepare(
            'UPDATE users SET is_active = NOT is_active
             WHERE id=:id AND deleted_at IS NULL
             RETURNING is_active'
        );
        $stmt->execute([':id' => $userId]);
        // لا نستخدم fetchColumn() هنا: القيمة false (موقوف) كانت تُفسَّر خطأً كأن الحساب غير موجود.
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            shoaa_fail($pdo, 'الحساب غير موجود أو مؤرشف.');
        }
        $newState = filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN);
        shoaa_admin_log($pdo, $newState ? 'user_activated' : 'user_deactivated', $userId);
        shoaa_done($pdo, $newState ? 'تم تفعيل الحساب.' : 'تم إيقاف الحساب.');
    }

    if ($action === 'reset_password') {
        $password = (string) ($_POST['password'] ?? '');
        if (!shoaa_password_ok($password)) {
            shoaa_fail($pdo, SHOAA_PASSWORD_MSG);
        }
        $passwordColumn = shoaa_user_password_column($pdo);
        $stmt = $pdo->prepare(
            'UPDATE users SET ' . $passwordColumn . '=:password WHERE id=:id AND deleted_at IS NULL'
        );
        $stmt->execute([':password' => password_hash($password, PASSWORD_DEFAULT), ':id' => $userId]);
        if ($stmt->rowCount() === 0) {
            shoaa_fail($pdo, 'الحساب غير موجود أو مؤرشف.');
        }
        shoaa_admin_log($pdo, 'password_reset', $userId);
        shoaa_done($pdo, 'تم تغيير كلمة المرور. أخبر المستخدم بكلمة المرور الجديدة بطريقة آمنة.');
    }

    if ($action === 'delete') {
        if ($userId === $currentAdminId) {
            shoaa_fail($pdo, 'لا يمكنك أرشفة حساب المسؤول الذي تستخدمه حاليًا.');
        }
        $stmt = $pdo->prepare(
            'UPDATE users SET deleted_at=CURRENT_TIMESTAMP, is_active=FALSE
             WHERE id=:id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $userId]);
        if ($stmt->rowCount() === 0) {
            shoaa_fail($pdo, 'الحساب غير موجود أو مؤرشف بالفعل.');
        }
        shoaa_admin_log($pdo, 'user_archived', $userId);
        shoaa_done($pdo, 'تم نقل الحساب إلى الأرشيف وتعطيله مع الاحتفاظ بسجلاته.');
    }

    if ($action === 'restore') {
        $stmt = $pdo->prepare(
            'UPDATE users SET deleted_at=NULL, is_active=TRUE
             WHERE id=:id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $userId]);
        if ($stmt->rowCount() === 0) {
            shoaa_fail($pdo, 'الحساب غير موجود في الأرشيف.', 'users.php?status=deleted');
        }
        shoaa_admin_log($pdo, 'user_restored', $userId);
        shoaa_done($pdo, 'تمت استعادة الحساب وتفعيله.', 'users.php?status=deleted');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('SHOAA admin user action: ' . $e->getMessage());
    // 23505 = unique_violation (بريد مكرر)
    $msg = $e->getCode() === '23505'
        ? 'هذا البريد الإلكتروني مستخدم بالفعل.'
        : 'تعذر تنفيذ العملية. راجع قاعدة البيانات.';
    shoaa_admin_flash_redirect('users.php', 'error', $msg);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('SHOAA admin user action: ' . $e->getMessage());
    shoaa_admin_flash_redirect('users.php', 'error', 'حدث خطأ أثناء تنفيذ العملية. راجع إعدادات قاعدة البيانات.');
}
