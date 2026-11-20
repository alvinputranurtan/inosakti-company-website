<?php
declare(strict_types=1);
require_once __DIR__.'/ui.php';
function courses_completeness(array $course):array{return courses_ui_completeness($course);}
