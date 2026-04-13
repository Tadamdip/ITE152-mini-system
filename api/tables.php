<?php
require_once __DIR__ . "/utils.php";
ensure_dirs();

$db = $_GET["db"] ?? "";
if (!$db || !safe_name($db)) {
  json_response(false, ["error" => "Invalid or missing database name."]);
}

try {
  $tables = list_tables($db);
  json_response(true, ["tables" => $tables]);
} catch (Exception $e) {
  json_response(false, ["error" => "Failed to load tables: " . $e->getMessage()]);
}
