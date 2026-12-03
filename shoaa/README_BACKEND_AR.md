# تشغيل Backend منصة شعاع (PHP + PostgreSQL)

## المتطلبات
- PHP 8.1 أو أحدث مع الإضافات `pdo_pgsql` و`fileinfo`.
- PostgreSQL 14 أو أحدث.
- تفعيل استقبال ملفات حتى 300MB في إعدادات PHP (`upload_max_filesize` و`post_max_size`).

## الإعداد
1. أنشئ قاعدة بيانات باسم `shoaa` في PostgreSQL.
2. نفّذ الملف `database/schema.sql` على قاعدة البيانات.
3. افتح `backend/config/database.php` وعدّل اسم المستخدم وكلمة مرور PostgreSQL.
4. شغّل المشروع من مجلد `shoaa` عبر خادم PHP، وليس بفتح HTML مباشرة:
   `php -S localhost:8000`
5. افتح `http://localhost:8000`.

## حساب الإدارة الأول
التسجيل العام يسمح للطالب والمدرس فقط. بعد إنشاء حسابك الأول، نفّذ في PostgreSQL (استبدل البريد ببريدك):
`UPDATE users SET role='admin' WHERE email='your-email@example.com';`
ثم سجّل الخروج والدخول مرة أخرى. لا تترك التسجيل العام يتيح اختيار admin.

## مسارات مهمة
- تسجيل الدخول: `/backend/auth/login.php`
- إنشاء حساب: `/backend/auth/register.php`
- لوحة المدرس: `/backend/teacher/dashboard.php`
- لوحة الطالب: `/backend/student/dashboard.php`
- لوحة الإدارة: `/backend/admin/dashboard.php`

## ملاحظات قبل النشر
هذه نسخة تأسيسية قابلة للتجربة محلياً. قبل نشرها على الإنترنت يلزم إضافة حماية إدارية لإدارة الحسابات، حدود رفع حسب الاستضافة، بث فيديو يدعم HTTP Range للملفات الكبيرة، سجل تدقيق، وسياسة خصوصية ونسخ احتياطي. الفيديوهات محفوظة خارج المسار العام وتُقدّم بعد التحقق من عضوية الطالب. تأكد من إعداد الخادم لمنع الوصول إلى `backend/storage` مباشرة.
