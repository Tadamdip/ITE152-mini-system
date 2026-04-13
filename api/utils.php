<?php
require_once __DIR__ . "/config.php";

function json_response($ok, $payload = []) {
  header("Content-Type: application/json; charset=utf-8");
  echo json_encode(array_merge(["ok" => $ok], $payload), JSON_PRETTY_PRINT);
  exit;
}

function ensure_dirs() {
  if (!is_dir(BACKUP_DIR)) mkdir(BACKUP_DIR, 0777, true);
  if (!is_dir(LOG_DIR)) mkdir(LOG_DIR, 0777, true);
  if (!file_exists(RESTORE_LOG_FILE)) file_put_contents(RESTORE_LOG_FILE, json_encode(new stdClass()));
}

function db_connect($database = null) {
  $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
  if ($database) $dsn .= ";dbname=" . $database;

  try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    return $pdo;
  } catch (Exception $e) {
    json_response(false, ["error" => "DB connection failed: " . $e->getMessage()]);
  }
}

function list_primary_databases() {
  $pdo = db_connect();
  $stmt = $pdo->query("SHOW DATABASES");
  $dbs = $stmt->fetchAll(PDO::FETCH_COLUMN);

  $system = ["information_schema", "mysql", "performance_schema", "sys"];
  $filtered = array_values(array_filter($dbs, function($d) use ($system) {
    return !in_array($d, $system);
  }));

  return $filtered;
}

function list_tables($db) {
  $pdo = db_connect($db);
  $stmt = $pdo->query("SHOW TABLES");
  return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function human_size($bytes) {
  $units = ["B","KB","MB","GB","TB"];
  $i = 0;
  while ($bytes >= 1024 && $i < count($units)-1) {
    $bytes /= 1024;
    $i++;
  }
  return number_format($bytes, 2) . " " . $units[$i];
}

function load_restore_log() {
  ensure_dirs();
  $raw = file_get_contents(RESTORE_LOG_FILE);
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

function save_restore_log($data) {
  ensure_dirs();
  file_put_contents(RESTORE_LOG_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function safe_name($name) {
  // allow letters, digits, underscore only (for DB/table names)
  return preg_match("/^[A-Za-z0-9_]+$/", $name);
}
