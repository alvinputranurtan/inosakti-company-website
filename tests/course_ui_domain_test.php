<?php
declare(strict_types=1);
require_once __DIR__ . '/../admin/inc/courses/ui.php';

$step = courses_ui_step('bad', 12);
if ($step['key'] !== 'basic' || $step['course_id'] !== 12 || count($step['steps']) !== 5) {
    fwrite(STDERR, "Course editor step normalization failed.\n"); exit(1);
}
$complete = courses_ui_completeness(['title'=>'Kursus','slug'=>'kursus','chapter_count'=>1,'lesson_count'=>2,'material_count'=>1,'evaluation_count'=>0,'status'=>'draft']);
if ($complete['complete'] !== 3 || $complete['total'] !== 5 || $complete['ready'] !== false || $complete['percent'] !== 60) {
    fwrite(STDERR, "Course completeness calculation failed.\n"); exit(1);
}
$ready = courses_ui_completeness(['title'=>'Kursus','slug'=>'kursus','chapter_count'=>1,'lesson_count'=>2,'material_count'=>1,'evaluation_count'=>1,'status'=>'published']);
if (!$ready['ready'] || $ready['percent'] !== 100) {
    fwrite(STDERR, "Ready course calculation failed.\n"); exit(1);
}
echo "Course UI domain validation passed.\n";
