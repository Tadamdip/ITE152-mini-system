<?php
require_once __DIR__ . "/utils.php";
ensure_dirs();

$mode = $_GET["mode"] ?? "primary";

if ($mode === "backups") {
  $files = glob(BACKUP_DIR . "\\*.sql");
  $log = load_restore_log();

  $backups = [];
  foreach ($files as $path) {
    $filename = basename($path);
    $size = filesize($path);
    $modified = date("Y-m-d H:i:s", filemtime($path));

    $meta = $log[$filename] ?? null;

    $backups[] = [
      "filename" => $filename,
      "size_bytes" => $size,
      "size_human" => human_size($size),
      "modified" => $modified,
      "last_restore" => $meta["last_restore"] ?? null,
      "restored_to" => $meta["restored_to"] ?? null
    ];
  }

  // sort newest first
  usort($backups, function($a, $b) {
    return strcmp($b["modified"], $a["modified"]);
  });

  json_response(true, ["backups" => $backups]);
}

$dbs = list_primary_databases();
json_response(true, ["databases" => $dbs]);
