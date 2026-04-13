<?php
require_once __DIR__ . "/utils.php";
ensure_dirs();

$input = json_decode(file_get_contents("php://input"), true);
$db = trim($input["db"] ?? "");
$table = trim($input["table"] ?? "");

if (!$db || !safe_name($db)) {
  json_response(false, ["error" => "Invalid database name."]);
}
if ($table && !safe_name($table)) {
  json_response(false, ["error" => "Invalid table name."]);
}

// ensure DB exists
$dbs = list_primary_databases();
if (!in_array($db, $dbs)) {
  json_response(false, ["error" => "Database not found on server."]);
}

$timestamp = date("Ymd_His");
$filename = $table ? "{$db}_{$table}_{$timestamp}.sql" : "{$db}_{$timestamp}.sql";
$fullpath = BACKUP_DIR . "\\" . $filename;

// Build mysqldump command
// Note: password may be empty; still works.
$cmd = '"' . MYSQLDUMP_EXE . '" '
     . '-h ' . escapeshellarg(DB_HOST) . ' '
     . '-P ' . escapeshellarg((string)DB_PORT) . ' '
     . '-u ' . escapeshellarg(DB_USER) . ' '
     . (DB_PASS !== "" ? ('-p' . escapeshellarg(DB_PASS) . ' ') : '')
     . escapeshellarg($db) . ' '
     . ($table ? escapeshellarg($table) . ' ' : '')
     . '> ' . escapeshellarg($fullpath) . ' 2>&1';

$output = [];
$return = 0;
exec($cmd, $output, $return);

if ($return !== 0) {
  json_response(false, ["error" => "Backup failed.\n" . implode("\n", $output)]);
}

json_response(true, [
  "filename" => $filename,
  "path" => $fullpath
]);
