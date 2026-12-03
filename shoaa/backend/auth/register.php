<?php

require_once __DIR__ . '/../includes/bootstrap.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8 ||
        !in_array($role, ['student', 'teacher'], true)
    ) {
        $error = 'راجع البيانات المدخلة.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password, role)
                 VALUES (:name, :email, :password, :role)
                 RETURNING id, name, email, role'
            );

            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            session_regenerate_id(true);
            $_SESSION['user'] = $user;

            redirect_dashboard();
            exit;

        } catch (PDOException $ex) {
            error_log('SHOAA REGISTER ERROR: ' . $ex->getMessage());

            if ($ex->getCode() === '23505') {
                $error = 'البريد الإلكتروني مستخدم بالفعل.';
            } else {
                $error = 'حدث خطأ أثناء إنشاء الحساب.';
            }
        }
    }
}
?>


<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>إنشاء حساب | شعاع</title><link rel="stylesheet" href="../../Pagesshooa/style.css"></head><body><main class="auth"><section class="auth-form"><a class="brand" href="../../index.html">شعاع</a><h1>إنشاء حساب جديد</h1><p class="sub">اختر نوع الحساب وأكمل بياناتك.</p><?php if($error):?><div class="msg err"><?=e($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><div class="seg"><label><input type="radio" name="role" value="student" checked><span>طالب</span></label><label><input type="radio" name="role" value="teacher"><span>معلم</span></label></div><label>الاسم بالكامل</label><input name="name" required maxlength="120"><label>البريد الإلكتروني</label><input name="email" type="email" required><label>رقم الهاتف</label><input name="phone" required><label>كلمة المرور (8 أحرف على الأقل)</label><input name="password" type="password" minlength="8" required><div id="gradeBox"><label>المرحلة الدراسية</label><select name="grade"><option value="prep">الإعدادية</option><option value="secondary">الثانوية</option></select></div><button class="btn btn-blue" type="submit">إنشاء الحساب</button></form><p class="alt">لديك حساب؟ <a href="login.php">سجّل الدخول</a></p></section><aside class="auth-side" style="--img:url(../../Pagesshooa/imgs/teacher.jpg)"><p>انضم إلى مجتمع شعاع التعليمي.</p></aside></main><script>document.querySelectorAll('[name=role]').forEach(x=>x.addEventListener('change',()=>document.getElementById('gradeBox').hidden=document.querySelector('[name=role]:checked').value!=='student'));</script></body></html>
