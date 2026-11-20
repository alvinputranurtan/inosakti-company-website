<?php
declare(strict_types=1);
function learning_status_label(string $status):string{return ['current'=>'Sedang dipelajari','completed'=>'Selesai','locked'=>'Terkunci','active'=>'Aktif','draft'=>'Draft','published'=>'Terbit','passed'=>'Lulus','failed'=>'Belum lulus'][$status]??ucwords(str_replace('_',' ',$status));}
function learning_progress(int $completed,int $total):array{$total=max(0,$total);$completed=max(0,min($completed,$total));$percent=$total>0?(int)round($completed/$total*100):0;return ['completed'=>$completed,'total'=>$total,'percent'=>$percent];}
function learning_next_action(array $state):array
{
    if(($state['locked']??false)===true)return ['label'=>'Selesaikan materi sebelumnya','enabled'=>false,'icon'=>'lock'];
    if(($state['completed']??false)===true)return ['label'=>'Tinjau kembali','enabled'=>true,'icon'=>'replay'];
    if((int)($state['progress']??0)>0)return ['label'=>'Lanjutkan belajar','enabled'=>true,'icon'=>'play_circle'];
    return ['label'=>'Mulai belajar','enabled'=>true,'icon'=>'rocket_launch'];
}
