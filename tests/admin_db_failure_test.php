<?php
declare(strict_types=1);

$bootstrapDb = realpath(__DIR__ . '/../admin/inc/bootstrap/db.php');
if ($bootstrapDb === false) {
    fwrite(STDERR, "Admin database bootstrap was not found.\n");
    exit(1);
}

$code = '$dbConfig=["host"=>"127.0.0.1","user"=>"invalid","pass"=>"invalid","name"=>"invalid","port"=>1];require ' . var_export($bootstrapDb, true) . ';admin_db();';
$process = proc_open([PHP_BINARY, '-d', 'display_errors=1', '-r', $code], [1=>['pipe','w'], 2=>['pipe','w']], $pipes);
if (!is_resource($process)) {
    fwrite(STDERR, "Could not start admin database failure probe.\n");
    exit(1);
}
$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
fclose($pipes[1]); fclose($pipes[2]);
proc_close($process);

if (trim($output) !== 'Database connection failed.') {
    fwrite(STDERR, "Admin database failure exposed unexpected output:\n" . $output . "\n");
    exit(1);
}

echo "Admin database failure handling validation passed.\n";
