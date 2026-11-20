<?php
declare(strict_types=1);
require_once __DIR__.'/../inc/config.php';require_once __DIR__.'/../admin/inc/dashboard.php';
$db=new mysqli((string)$dbConfig['host'],(string)$dbConfig['user'],(string)$dbConfig['pass'],(string)$dbConfig['name'],(int)$dbConfig['port']);inosakti_init_db_connection($db);
$counts=admin_dashboard_attention_counts($db);$expected=['awaiting_upload','proof_submitted','low_stock','unpriced','draft_posts','active_products','active_orders','published_posts','active_users'];
foreach($expected as $key)if(!array_key_exists($key,$counts)||$counts[$key]<0){fwrite(STDERR,"Dashboard count missing: $key\n");exit(1);}echo "Admin dashboard domain validation passed.\n";
