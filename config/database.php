<?php
declare(strict_types=1);

/**
 * ไฟล์ตั้งค่าและเชื่อมต่อฐานข้อมูล MySQL / MariaDB ด้วย PDO
 * ลำดับการอ่านค่า:
 * 1. Environment Variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
 * 2. ไฟล์ config/database.local.php (ถ้ามี)
 * 3. ค่าเริ่มต้นสำหรับสภาพแวดล้อมพัฒนา XAMPP ในเครื่อง
 */

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
if (!is_array($localConfig)) {
    $localConfig = [];
}

$dbHost = getenv('DB_HOST') ?: ($localConfig['host'] ?? '127.0.0.1');
$dbPort = getenv('DB_PORT') ?: ($localConfig['port'] ?? '3306');
$dbName = getenv('DB_NAME') ?: ($localConfig['dbname'] ?? 'dakanda_todo');
$dbUser = getenv('DB_USER') ?: ($localConfig['username'] ?? 'root');
$dbPass = getenv('DB_PASS');
if ($dbPass === false) {
    $dbPass = $localConfig['password'] ?? '';
}
$dbCharset = $localConfig['charset'] ?? 'utf8mb4';

if (!defined('DEFAULT_USER_ID')) {
    define('DEFAULT_USER_ID', 1);
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $dbHost,
    $dbPort,
    $dbName,
    $dbCharset
);

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, (string) $dbUser, (string) $dbPass, $pdoOptions);
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาตรวจสอบการตั้งค่าหรือสถานะ MySQL ใน XAMPP');
}
