<?php
require_once __DIR__ . "/utils.php";
ensure_dirs();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  json_response(false, ["error" => "Invalid request method. Use POST."]);
}

$input = json_decode(file_get_contents("php://input"), true);
$filename = trim($input["filename"] ?? "");
// DEBUG (temporary)
//json_response(true, ["received" => $filename]);

if (!$filename || !preg_match("/^[A-Za-z0-9_.-]+\.sql$/", $filename)) {
  json_response(false, ["error" => "Invalid backup filename."]);
}

// Build full path safely
$backupDir = realpath(BACKUP_DIR);
$filePath = realpath(BACKUP_DIR . DIRECTORY_SEPARATOR . $filename);

// realpath() returns false if file doesn't exist
if ($filePath === false || $backupDir === false) {
  json_response(false, ["error" => "Backup file not found."]);
}

// Prevent path traversal: file must be inside backupDir
if (strpos($filePath, $backupDir) !== 0) {
  json_response(false, ["error" => "Security check failed (invalid file path)."]);
}

if (!unlink($filePath)) {
  json_response(false, ["error" => "Failed to delete backup file (permission issue)."]);
}

// Remove from restore log if exists
$log = load_restore_log();
if (isset($log[$filename])) {
  unset($log[$filename]);
  save_restore_log($log);
}

json_response(true, ["message" => "Backup deleted successfully."]);
