<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$errors = [];
$formData = [
    'taskId'      => '',
    'title'       => '',
    'description' => '',
    'dueDate'     => '',
    'priority'    => 'ปานกลาง',
    'category'    => 'การเรียน',
    'status'      => 'ยังไม่เริ่ม',
];

$allowedPriorities = ['สูง', 'ปานกลาง', 'ต่ำ'];
$allowedCategories = ['การเรียน', 'งานส่วนตัว', 'กิจกรรม'];
$allowedStatuses   = ['ยังไม่เริ่ม', 'กำลังทำ', 'เสร็จแล้ว'];

if ($isPost) {
    // 1. รับค่าและตัดช่องว่างหัว-ท้าย
    $formData['taskId']      = trim((string) ($_POST['taskId'] ?? ''));
    $formData['title']       = trim((string) ($_POST['title'] ?? ''));
    $formData['description'] = trim((string) ($_POST['description'] ?? ''));
    $formData['dueDate']     = trim((string) ($_POST['dueDate'] ?? ''));
    $formData['priority']    = trim((string) ($_POST['priority'] ?? ''));
    $formData['category']    = trim((string) ($_POST['category'] ?? ''));
    $formData['status']      = trim((string) ($_POST['status'] ?? ''));

    // 2. ตรวจสอบขอบเขตสัปดาห์นี้ (ยังไม่รองรับ UPDATE)
    if ($formData['taskId'] !== '') {
        $errors[] = 'ยังไม่รองรับการแก้ไขรายการงาน (UPDATE) ในสัปดาห์นี้';
    }

    // 3. ตรวจสอบข้อมูลฝั่ง Server (Server-side Validation)
    if ($formData['title'] === '') {
        $errors[] = 'กรุณากรอกชื่องาน';
    } elseif (mb_strlen($formData['title'], 'UTF-8') > 120) {
        $errors[] = 'ชื่องานต้องไม่เกิน 120 ตัวอักษร';
    }

    if (mb_strlen($formData['description'], 'UTF-8') > 2000) {
        $errors[] = 'รายละเอียดงานต้องไม่เกิน 2,000 ตัวอักษร';
    }

    if ($formData['dueDate'] === '') {
        $errors[] = 'กรุณาเลือกวันครบกำหนด';
    } elseif (!isValidDateYmd($formData['dueDate'])) {
        $errors[] = 'รูปแบบวันครบกำหนดไม่ถูกต้อง (ต้องเป็น YYYY-MM-DD)';
    }

    if (!in_array($formData['priority'], $allowedPriorities, true)) {
        $errors[] = 'ระดับความสำคัญไม่ถูกต้อง';
    }

    if (!in_array($formData['category'], $allowedCategories, true)) {
        $errors[] = 'หมวดหมู่ไม่ถูกต้อง';
    }

    if (!in_array($formData['status'], $allowedStatuses, true)) {
        $errors[] = 'สถานะงานไม่ถูกต้อง';
    }

    // 4. บันทึกลงฐานข้อมูลด้วย Prepared Statement เมื่อข้อมูลถูกต้องครบถ้วน
    if (count($errors) === 0) {
        try {
            $sql = 'INSERT INTO tasks (user_id, title, description, due_date, priority, category, status)
                    VALUES (:user_id, :title, :description, :due_date, :priority, :category, :status)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id'     => DEFAULT_USER_ID,
                ':title'       => $formData['title'],
                ':description' => $formData['description'] !== '' ? $formData['description'] : null,
                ':due_date'    => $formData['dueDate'],
                ':priority'    => $formData['priority'],
                ':category'    => $formData['category'],
                ':status'      => $formData['status'],
            ]);

            header('Location: index.php?view=tasks&saved=1');
            exit;
        } catch (PDOException $exception) {
            error_log('Insert task failed: ' . $exception->getMessage());
            http_response_code(500);
            $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูลลงฐานข้อมูล กรุณาลองใหม่อีกครั้ง';
        }
    } else {
        http_response_code(422);
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ผลการบันทึกข้อมูลงาน — To-do List</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="app-shell">
    <div class="demo-banner" role="status" aria-live="polite">
      <span class="demo-badge">PHP + PDO</span>
      <span>ประมวลผลฟอร์มฝั่ง Server และเชื่อมต่อ MySQL/MariaDB ด้วย Prepared Statements</span>
    </div>

    <div class="app-main">
      <div class="app-content">
        <section class="view active" aria-labelledby="result-heading">
          <div class="subpage-header">
            <a href="index.php" class="btn-back" aria-label="กลับหน้าหลัก" style="text-decoration: none;">←</a>
            <h1 id="result-heading" class="subpage-title">ผลการบันทึกข้อมูลงาน</h1>
          </div>

          <?php if (!$isPost): ?>
            <article class="card detail-card">
              <h2 class="detail-title">ยังไม่มีข้อมูลที่ส่งเข้ามา</h2>
              <p class="detail-text">กรุณาส่งข้อมูลผ่านหน้าแบบฟอร์มเพิ่มรายการงาน (POST Request) จากหน้าหลัก</p>
              <div class="form-actions">
                <a href="index.php" class="btn btn-primary btn-block" style="text-decoration: none;">กลับไปหน้าหลัก</a>
              </div>
            </article>

          <?php elseif (count($errors) > 0): ?>
            <article class="card detail-card">
              <h2 class="detail-title">พบข้อผิดพลาดในการตรวจสอบข้อมูล</h2>
              <div class="form-alert-error" role="alert">
                <ul style="margin: 0; padding-left: 1.25rem;">
                  <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <div class="form-actions" style="margin-top: 1rem;">
                <a href="index.php?view=task-form" class="btn btn-primary btn-block" style="text-decoration: none;">กลับไปกรอกข้อมูลใหม่</a>
                <a href="index.php" class="btn btn-ghost btn-block" style="text-decoration: none;">กลับหน้าหลัก</a>
              </div>
            </article>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</body>
</html>
