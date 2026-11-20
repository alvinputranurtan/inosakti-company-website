<?php
declare(strict_types=1);require_once __DIR__.'/../inc/learning_ui.php';
if(learning_status_label('locked')!=='Terkunci'||learning_status_label('passed')!=='Lulus')exit(1);
$p=learning_progress(8,5);if($p!==['completed'=>5,'total'=>5,'percent'=>100])exit(1);
if(learning_next_action(['locked'=>true])['enabled']!==false||learning_next_action(['progress'=>30])['label']!=='Lanjutkan belajar')exit(1);
echo "Learning UI domain validation passed.\n";
