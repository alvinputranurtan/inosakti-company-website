<?php
declare(strict_types=1);

function admin_dashboard_table_exists(mysqli $db,string $table):bool{$s=$db->prepare('SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$s->bind_param('s',$table);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['c']>0;$s->close();return $ok;}
function admin_dashboard_count(mysqli $db,string $sql):int{$r=$db->query($sql);return $r?(int)($r->fetch_row()[0]??0):0;}
function admin_dashboard_attention_counts(mysqli $db):array
{
    $counts=['awaiting_upload'=>0,'proof_submitted'=>0,'low_stock'=>0,'unpriced'=>0,'draft_posts'=>0,'active_products'=>0,'active_orders'=>0,'published_posts'=>0,'active_users'=>0];
    if(admin_dashboard_table_exists($db,'orders'))$counts['active_orders']=admin_dashboard_count($db,"SELECT COUNT(*) FROM orders WHERE status IN ('pending','paid','processing','shipped')");
    if(admin_dashboard_table_exists($db,'qris_payment_proofs')){
        $counts['awaiting_upload']=admin_dashboard_count($db,"SELECT COUNT(*) FROM qris_payment_proofs q JOIN payments p ON p.id=q.payment_id JOIN orders o ON o.id=p.order_id WHERE q.review_status='awaiting_upload' AND o.status='pending'");
        $counts['proof_submitted']=admin_dashboard_count($db,"SELECT COUNT(*) FROM qris_payment_proofs q JOIN payments p ON p.id=q.payment_id JOIN orders o ON o.id=p.order_id WHERE q.review_status='submitted' AND o.status='pending'");
    }
    if(admin_dashboard_table_exists($db,'products')){
        $counts['active_products']=admin_dashboard_count($db,'SELECT COUNT(*) FROM products WHERE is_active=1');
        $counts['low_stock']=admin_dashboard_count($db,'SELECT COUNT(*) FROM products WHERE is_active=1 AND stock BETWEEN 0 AND 2');
        $counts['unpriced']=admin_dashboard_count($db,'SELECT COUNT(*) FROM products WHERE is_active=1 AND price<=0');
    }
    if(admin_dashboard_table_exists($db,'posts')){
        $counts['draft_posts']=admin_dashboard_count($db,"SELECT COUNT(*) FROM posts WHERE status='draft' AND deleted_at IS NULL");
        $counts['published_posts']=admin_dashboard_count($db,"SELECT COUNT(*) FROM posts WHERE status='published' AND deleted_at IS NULL");
    }
    if(admin_dashboard_table_exists($db,'users'))$counts['active_users']=admin_dashboard_count($db,'SELECT COUNT(*) FROM users WHERE is_active=1 AND deleted_at IS NULL');
    return $counts;
}
