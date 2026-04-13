<?php
// MySQL connection (XAMPP defaults)
define("DB_HOST", "127.0.0.1");
define("DB_PORT", 3306);
define("DB_USER", "root");
define("DB_PASS", ""); // change if you have password

// Paths to XAMPP mysql tools
define("MYSQL_EXE", "C:\\xampp\\mysql\\bin\\mysql.exe");
define("MYSQLDUMP_EXE", "C:\\xampp\\mysql\\bin\\mysqldump.exe");

// Folders
define("BACKUP_DIR", __DIR__ . "\\..\\backups");
define("LOG_DIR", __DIR__ . "\\..\\logs");
define("RESTORE_LOG_FILE", LOG_DIR . "\\restores.json");
