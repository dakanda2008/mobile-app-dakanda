<?php
declare(strict_types=1);

/**
 * ตัวอย่างไฟล์ตั้งค่าการเชื่อมต่อฐานข้อมูล (Template)
 * คัดลอกไฟล์นี้เป็น config/database.local.php เพื่อกำหนดค่าเฉพาะเครื่องหรือ Production
 * ห้ามนำไฟล์ที่มีรหัสผ่านจริงขึ้น Git Repository
 */

return [
    'host'     => '127.0.0.1',
    'port'     => '3306',
    'dbname'   => 'dakanda_todo',
    'username' => 'your_db_username',
    'password' => 'your_db_password',
    'charset'  => 'utf8mb4',
];
