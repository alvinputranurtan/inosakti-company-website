<?php
declare(strict_types=1);

function portal_dashboard_actions(array $roles): array
{
    $actions = [];
    if (array_intersect($roles,['super_admin','admin','editor','blogger','hr_admin'])) $actions[]=['key'=>'admin','label'=>'Panel Administrasi','description'=>'Kelola operasional dan konten InoSakti.','href'=>'/admin/','icon'=>'admin_panel_settings'];
    if (array_intersect($roles,['student','instructor','teacher'])) $actions[]=['key'=>'learning','label'=>'Pusat Pembelajaran','description'=>'Lanjutkan kursus, materi, dan evaluasi.','href'=>'/pages/learning','icon'=>'school'];
    if (array_intersect($roles,['employee','hr_admin'])) $actions[]=['key'=>'company','label'=>'Informasi Perusahaan','description'=>'Akses informasi dan layanan tim.','href'=>'/pages/company/about','icon'=>'apartment'];
    return $actions;
}

function portal_course_progress(array $row): array
{
    $total=max(0,(int)($row['total_lessons']??0));$done=max(0,(int)($row['completed_lessons']??0));
    $percent=$total>0?(int)round(min($done,$total)/$total*100):0;
    $label=(string)($row['status']??'')==='completed'?'Selesai':($percent===0?'Belum dimulai':($percent<100?'Sedang dipelajari':'Hampir selesai'));
    return ['percent'=>$percent,'label'=>$label,'completed_lessons'=>$done,'total_lessons'=>$total];
}

function portal_dashboard_courses(mysqli $db,string $email): array
{
    if (!function_exists('admin_table_exists') || !admin_table_exists('enrollments') || !admin_table_exists('courses')) return [];
    $hasTranslations=admin_table_exists('course_translations')&&admin_table_exists('languages');
    $hasProgress=admin_table_exists('lesson_progress');
    $hasLessons=admin_table_exists('course_lessons')&&admin_table_exists('course_modules');
    $title=$hasTranslations?"COALESCE(ct.title,CONCAT('Kursus #',c.id))":"CONCAT('Kursus #',c.id)";
    $slug=$hasTranslations?"COALESCE(ct.slug,'')":"''";
    $joinTranslation=$hasTranslations?"LEFT JOIN course_translations ct ON ct.course_id=c.id AND ct.language_id=(SELECT id FROM languages WHERE code='id' ORDER BY id LIMIT 1)":"";
    $done=$hasProgress?"(SELECT COUNT(*) FROM lesson_progress lp WHERE lp.enrollment_id=e.id AND lp.is_completed=1)":"0";
    $total=$hasLessons?"(SELECT COUNT(*) FROM course_lessons cl JOIN course_modules cm ON cm.id=cl.module_id WHERE cm.course_id=c.id)":"0";
    $sql="SELECT e.id enrollment_id,e.status,e.enrolled_at,e.completed_at,c.id course_id,$title title,$slug slug,$done completed_lessons,$total total_lessons FROM enrollments e JOIN courses c ON c.id=e.course_id $joinTranslation WHERE LOWER(e.learner_email)=LOWER(?) AND e.status IN ('active','completed') ORDER BY (e.status='active') DESC,e.updated_at DESC";
    $stmt=$db->prepare($sql);if(!$stmt)return[];$stmt->bind_param('s',$email);$stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    foreach($rows as &$row)$row['progress']=portal_course_progress($row);unset($row);return $rows;
}
