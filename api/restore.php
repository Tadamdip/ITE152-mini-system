<?php
require_once __DIR__ . "/utils.php";
ensure_dirs();

$input = json_decode(file_get_contents("php://input"), true);
$filename = trim($input["filename"] ?? "");
$mode = trim($input["mode"] ?? "new");
$targetDb = trim($input["targetDb"] ?? "");

if (!$filename || !preg_match("/^[A-Za-z0-9_.-]+\.sql$/", $filename)) {
  json_response(false, ["error" => "Invalid backup filename."]);
}
if (!$targetDb || !safe_name($targetDb)) {
  json_response(false, ["error" => "Invalid target database name."]);
}

$fullpath = BACKUP_DIR . "\\" . $filename;
if (!file_exists($fullpath)) {
  json_response(false, ["error" => "Backup file not found."]);
}

// Create DB if mode is new
if ($mode === "new") {
  $pdo = db_connect();
  $pdo->exec("CREATE DATABASE IF NOT EXISTS `$targetDb`");
} else {
  // Verify DB exists
  $dbs = list_primary_databases();
  if (!in_array($targetDb, $dbs)) {
    json_response(false, ["error" => "Target DB does not exist."]);
  }
}

// Restore using mysql < file
$cmd = '"' . MYSQL_EXE . '" '
     . '-h ' . escapeshellarg(DB_HOST) . ' '
     . '-P ' . escapeshellarg((string)DB_PORT) . ' '
     . '-u ' . escapeshellarg(DB_USER) . ' '
     . (DB_PASS !== "" ? ('-p' . escapeshellarg(DB_PASS) . ' ') : '')
     . escapeshellarg($targetDb) . ' '
     . '< ' . escapeshellarg($fullpath) . ' 2>&1';

$output = [];
$return = 0;
exec($cmd, $output, $return);

if ($return !== 0) {
  json_response(false, ["error" => "Restore failed.\n" . implode("\n", $output)]);
}

// Log restore details
$log = load_restore_log();
$log[$filename] = [
  "last_restore" => date("Y-m-d H:i:s"),
  "restored_to" => $targetDb
];
save_restore_log($log);

json_response(true, [
  "message" => "Restore complete into database '{$targetDb}'."
]);
