<?php

// CLI-only preflight, backup and optional first-install import. No HTTP endpoint.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\DB::connection();
$pdo = $db->getPdo();
$backup = $argv[1] ?? '';
if (!is_dir($backup) || !str_starts_with(realpath($backup), '/home/pssautor/pssauto/backups/')) {
    throw new RuntimeException('Invalid backup directory.');
}
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$dump = fopen($backup.'/database.sql', 'xb');
fwrite($dump, "SET FOREIGN_KEY_CHECKS=0;\n");
foreach ($tables as $table) {
    $identifier = '`'.str_replace('`', '``', $table).'`';
    $ddl = $pdo->query('SHOW CREATE TABLE '.$identifier)->fetch(PDO::FETCH_NUM)[1];
    fwrite($dump, 'DROP TABLE IF EXISTS '.$identifier.";\n".$ddl.";\n");
    $rows = $pdo->query('SELECT * FROM '.$identifier);
    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
        $values = array_map(fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value), array_values($row));
        fwrite($dump, 'INSERT INTO '.$identifier.' VALUES ('.implode(',', $values).");\n");
    }
}
fwrite($dump, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($dump);
chmod($backup.'/database.sql', 0600);
$initial = '/home/pssautor/aima-initial-data.sql';
if (is_file($initial)) {
    if ($tables !== []) { throw new RuntimeException('Initial import refused: database is not empty.'); }
    $pdo->exec(file_get_contents($initial));
    rename($initial, $backup.'/initial-data.sql');
    chmod($backup.'/initial-data.sql', 0600);
    echo "Imported initial project data into the empty production database.\n";
}
echo 'Database connection and backup verified. Tables before import: '.count($tables)."\n";
