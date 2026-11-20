<?php
declare(strict_types=1);

function courses_ui_steps(): array
{
    return [
        'basic'=>['label'=>'Informasi dasar','icon'=>'edit_note'],
        'structure'=>['label'=>'Struktur kursus','icon'=>'account_tree'],
        'media'=>['label'=>'Materi & media','icon'=>'video_library'],
        'evaluation'=>['label'=>'Evaluasi','icon'=>'quiz'],
        'publish'=>['label'=>'Publikasi','icon'=>'publish'],
    ];
}

function courses_ui_step(string $step, int $courseId): array
{
    $steps = courses_ui_steps();
    if (!isset($steps[$step])) $step = 'basic';
    return ['key'=>$step,'course_id'=>max(0,$courseId),'label'=>$steps[$step]['label'],'steps'=>$steps];
}

function courses_ui_completeness(array $course): array
{
    $checks = [
        'basic' => trim((string)($course['title'] ?? '')) !== '' && trim((string)($course['slug'] ?? '')) !== '',
        'structure' => (int)($course['chapter_count'] ?? 0) > 0 && (int)($course['lesson_count'] ?? 0) > 0,
        'media' => (int)($course['material_count'] ?? 0) > 0,
        'evaluation' => (int)($course['evaluation_count'] ?? 0) > 0,
        'publish' => (string)($course['status'] ?? '') === 'published',
    ];
    $complete = count(array_filter($checks));
    $total = count($checks);
    return ['checks'=>$checks,'complete'=>$complete,'total'=>$total,'percent'=>(int)round($complete/$total*100),'ready'=>$complete===$total];
}

function courses_ui_step_url(int $courseId, string $step, array $extra = []): string
{
    $query = array_merge(['course_id'=>max(0,$courseId),'step'=>courses_ui_step($step,$courseId)['key']],$extra);
    return admin_url('/admin/courses?' . http_build_query(array_filter($query, static fn($value)=>$value!==''&&$value!==null)));
}
