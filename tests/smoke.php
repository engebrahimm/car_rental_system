<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];
$phpFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($phpFiles as $file) {
    if ($file->getExtension() !== 'php' || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR)) continue;
    $command = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file->getPathname());
    exec($command, $output, $code);
    if ($code !== 0) $failures[] = 'Syntax: '.$file->getPathname();
    $output = [];
}

require $root.'/config/database.php';
$requiredTables = ['users','customer_profiles','cars','bookings','payments','customer_documents','settings'];
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($requiredTables as $table) if (!in_array($table, $tables, true)) $failures[] = 'Missing table: '.$table;

$requiredFiles = ['app/bootstrap/session.php','app/helpers/settings.php','app/helpers/private_files.php','storage/private/.htaccess'];
foreach ($requiredFiles as $file) if (!is_file($root.'/'.$file)) $failures[] = 'Missing file: '.$file;

if ($failures) {
    fwrite(STDERR, implode(PHP_EOL, $failures).PHP_EOL);
    exit(1);
}
echo "Smoke checks passed.\n";
