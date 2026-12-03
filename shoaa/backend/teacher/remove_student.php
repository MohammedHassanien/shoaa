<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('teacher');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('طريقة الطلب غير مسموحة.');}
verify_csrf();
$classId=filter_input(INPUT_POST,'class_id',FILTER_VALIDATE_INT);
$studentId=filter_input(INPUT_POST,'student_id',FILTER_VALIDATE_INT);
if(!$classId||!$studentId){http_response_code(400);exit('بيانات غير صحيحة.');}
$check=$pdo->prepare('SELECT id FROM classrooms WHERE id=:cid AND teacher_id=:tid');
$check->execute(['cid'=>$classId,'tid'=>$_SESSION['user']['id']]);
if(!$check->fetchColumn()){http_response_code(403);exit('ليس لديك صلاحية لإدارة هذا الفصل.');}
$del=$pdo->prepare('DELETE FROM classroom_students WHERE classroom_id=:cid AND student_id=:sid');
$del->execute(['cid'=>$classId,'sid'=>$studentId]);
header('Location: students.php?class_id='.$classId);exit;
