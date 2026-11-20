<?php
declare(strict_types=1);require_once __DIR__.'/../admin/inc/courses/completeness.php';
$r=courses_completeness(['title'=>'K','slug'=>'k','chapter_count'=>1,'lesson_count'=>1,'material_count'=>0,'evaluation_count'=>0,'status'=>'draft']);
if($r['ready']||$r['checks']['media']||$r['checks']['evaluation']||$r['checks']['publish'])exit(1);echo "Course publication readiness validation passed.\n";
