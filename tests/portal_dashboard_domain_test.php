<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/portal_dashboard.php';
$student = portal_dashboard_actions(['student']);
if (count($student) !== 1 || $student[0]['key'] !== 'learning') exit(1);
$admin = portal_dashboard_actions(['super_admin','student']);
if (!in_array('admin', array_column($admin,'key'), true) || !in_array('learning',array_column($admin,'key'),true)) exit(1);
$progress = portal_course_progress(['completed_lessons'=>7,'total_lessons'=>5,'status'=>'active']);
if ($progress['percent'] !== 100 || $progress['label'] !== 'Hampir selesai') exit(1);
$complete = portal_course_progress(['completed_lessons'=>5,'total_lessons'=>5,'status'=>'completed']);
if ($complete['label'] !== 'Selesai') exit(1);
echo "Portal dashboard domain validation passed.\n";
