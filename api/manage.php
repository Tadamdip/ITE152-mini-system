<?php
require_once __DIR__ . "/utils.php";
ensure_dirs();

$input = json_decode(file_get_contents("php://input"), true);
$action = $input["action"] ?? "";

$db = trim($input["db"] ?? "");
$table = trim($input["table"] ?? "");

if ($db && !safe_name($db)) json_response(false, ["error" => "Invalid database name."]);
if ($table && !safe_name($table)) json_response(false, ["error" => "Invalid table name."]);

try {
  if ($action === "create_db") {
    if (!$db) json_response(false, ["error" => "Database name required."]);
    $pdo = db_connect();
    $pdo->exec("CREATE DATABASE `$db`");
    json_response(true, ["message" => "Database '$db' created."]);
  }

  if ($action === "drop_db") {
    if (!$db) json_response(false, ["error" => "Database name required."]);
    $pdo = db_connect();
    $pdo->exec("DROP DATABASE `$db`");
    json_response(true, ["message" => "Database '$db' dropped."]);
  }

  if ($action === "create_table") {
    if (!$db || !$table) json_response(false, ["error" => "Database and table name required."]);
    $pdo = db_connect($db);
    $sql = "CREATE TABLE IF NOT EXISTS `$table` (
              id INT AUTO_INCREMENT PRIMARY KEY,
              name VARCHAR(100),
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
    $pdo->exec($sql);
    json_response(true, ["message" => "Table '$db.$table' created."]);
  }

  if ($action === "drop_table") {
    if (!$db || !$table) json_response(false, ["error" => "Database and table name required."]);
    $pdo = db_connect($db);
    $pdo->exec("DROP TABLE `$table`");
    json_response(true, ["message" => "Table '$db.$table' dropped."]);
  }

  json_response(false, ["error" => "Unknown action."]);
} catch (Exception $e) {
  json_response(false, ["error" => $e->getMessage()]);
}
