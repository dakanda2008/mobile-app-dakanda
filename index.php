<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// ดึงข้อมูลผู้ใช้เริ่มต้น (ยังไม่พัฒนาระบบ Login/Authentication ในสัปดาห์นี้)
$userStmt = $pdo->prepare(
    'SELECT id, username, display_name, initials
     FROM users
     WHERE id = :id
     LIMIT 1'
);
$userStmt->execute([':id' => DEFAULT_USER_ID]);
$userRow = $userStmt->fetch();

$currentUser = $userRow ? [
    'id'          => (int) $userRow['id'],
    'username'    => (string) $userRow['username'],
    'displayName' => (string) $userRow['display_name'],
    'initials'    => (string) $userRow['initials'],
] : [
    'id'          => DEFAULT_USER_ID,
    'username'    => 'student01',
    'displayName' => 'นักศึกษา ทดสอบ',
    'initials'    => 'นศ',
];

// ดึงรายการงานทั้งหมดของผู้ใช้จากฐานข้อมูลจริงด้วย Prepared Statement
$taskStmt = $pdo->prepare(
    'SELECT id, title, description, due_date AS dueDate, priority, category, status
     FROM tasks
     WHERE user_id = :user_id
     ORDER BY due_date ASC, id DESC'
);
$taskStmt->execute([':user_id' => $currentUser['id']]);
$rawTasks = $taskStmt->fetchAll();

$tasks = array_map(static function (array $row): array {
    return [
        'id'          => (string) $row['id'],
        'title'       => (string) $row['title'],
        'description' => (string) ($row['description'] ?? ''),
        'dueDate'     => (string) $row['dueDate'],
        'priority'    => (string) $row['priority'],
        'category'    => (string) $row['category'],
        'status'      => (string) $row['status'],
    ];
}, $rawTasks);

// คำนวณสรุปภาพรวมและรายการแจ้งเตือนฝั่ง Server
$totalCount = count($tasks);
$doneCount = count(array_filter($tasks, static fn(array $t): bool => $t['status'] === 'เสร็จแล้ว'));
$pendingCount = $totalCount - $doneCount;

$followupTasks = array_slice(
    array_values(array_filter($tasks, static fn(array $t): bool => $t['status'] !== 'เสร็จแล้ว')),
    0,
    3
);

$upcomingTasks = array_values(array_filter($tasks, static function (array $t): bool {
    return $t['status'] !== 'เสร็จแล้ว' && getDiffDaysFromToday($t['dueDate']) <= 3;
}));
$upcomingCount = count($upcomingTasks);

$allowedViews = ['dashboard', 'tasks', 'task-form', 'notifications', 'profile'];
$requestedView = (string) ($_GET['view'] ?? 'dashboard');
$initialView = in_array($requestedView, $allowedViews, true) ? $requestedView : 'dashboard';
$isSaved = ($_GET['saved'] ?? '') === '1';

$initialPayload = [
    'currentUser' => $currentUser,
    'tasks'       => $tasks,
    'initialView' => $initialView,
    'saved'       => $isSaved,
];
$initialJson = json_encode(
    $initialPayload,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);

/**
 * ช่วยแสดงผลการ์ดงานฝั่ง Server พร้อม Escape ข้อมูลผู้ใช้ทุกจุด
 */
function renderServerTaskCard(array $task): string
{
    $isDone = $task['status'] === 'เสร็จแล้ว';
    $diffDays = getDiffDaysFromToday($task['dueDate']);
    $isUrgent = !$isDone && $diffDays <= 3;
    $dueLabel = ($diffDays < 0 && !$isDone)
        ? formatThaiDate($task['dueDate'], false) . ' (เลยกำหนด)'
        : formatThaiDate($task['dueDate'], false);

    $cardClass = 'task-card' . ($isDone ? ' is-done' : '');
    $checkedAttr = $isDone ? ' checked' : '';
    $dueClass = $isUrgent ? 'due-urgent' : '';
    $priorityClass = getPriorityBadgeClass($task['priority']);
    $statusClass = getStatusBadgeClass($task['status']);

    return '<article class="' . e($cardClass) . '">'
        . '<input type="checkbox" class="task-check" aria-label="เปลี่ยนสถานะงาน ' . e($task['title']) . '"' . $checkedAttr . '>'
        . '<div class="task-card-body" role="button" tabindex="0">'
        . '<div class="task-card-top">'
        . '<h3 class="task-card-title">' . e($task['title']) . '</h3>'
        . '<span class="badge ' . e($priorityClass) . '">' . e($task['priority']) . '</span>'
        . '</div>'
        . '<div class="task-card-meta">'
        . '<span class="' . e($dueClass) . '">📅 ' . e($dueLabel) . '</span>'
        . '<span>• หมวด: ' . e($task['category']) . '</span>'
        . '<span class="badge ' . e($statusClass) . '">' . e($task['status']) . '</span>'
        . '</div>'
        . '</div>'
        . '</article>';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>To-do List — ระบบจัดการงานส่วนตัว</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="app-shell">
    <!-- Database Connection Banner -->
    <div class="demo-banner" role="status" aria-live="polite">
      <span class="demo-badge">PHP + PDO</span>
      <span>เชื่อมต่อฐานข้อมูล MySQL/MariaDB แล้ว — แสดงและบันทึกข้อมูลจริง (ยังไม่เปิดใช้ Login/UPDATE/DELETE)</span>
    </div>

    <!-- =====================================================
         พื้นที่หลัก (Main App Layout)
         ===================================================== -->
    <div id="app-main" class="app-main">
      <!-- Desktop / Tablet Top Navigation -->
      <header class="app-topbar">
        <div class="topbar-brand">
          <span class="brand-icon" aria-hidden="true">✓</span>
          <span class="brand-text">TO-DO LIST</span>
        </div>

        <nav class="desktop-nav" aria-label="เมนูหลัก">
          <button type="button" class="nav-item<?= $initialView === 'dashboard' ? ' active' : '' ?>" data-nav="dashboard">
            <span class="nav-label">ภาพรวม</span>
          </button>
          <button type="button" class="nav-item<?= $initialView === 'tasks' ? ' active' : '' ?>" data-nav="tasks">
            <span class="nav-label">รายการงาน</span>
          </button>
          <button type="button" class="nav-item<?= $initialView === 'notifications' ? ' active' : '' ?>" data-nav="notifications">
            <span class="nav-label">แจ้งเตือน</span>
            <span id="desktop-notif-badge" class="nav-badge"<?= $upcomingCount === 0 ? ' hidden' : '' ?>><?= e((string) $upcomingCount) ?></span>
          </button>
        </nav>

        <button type="button" id="btn-open-profile" class="profile-trigger" aria-label="เปิดหน้าโปรไฟล์">
          <span id="topbar-avatar" class="avatar-circle"><?= e($currentUser['initials']) ?></span>
          <span id="topbar-username" class="topbar-username"><?= e($currentUser['displayName']) ?></span>
        </button>
      </header>

      <div class="app-content">
        <!-- =================================================
             2. หน้าภาพรวม (Dashboard View)
             ================================================= -->
        <section id="view-dashboard" class="view<?= $initialView === 'dashboard' ? ' active' : '' ?>" aria-labelledby="dashboard-greeting">
          <div class="page-header-simple">
            <p id="dashboard-greeting" class="greeting-text">สวัสดี! วันนี้มีงานอะไรบ้าง</p>
          </div>

          <div class="stats-grid" aria-label="สรุปจำนวนงาน">
            <article class="stat-card stat-total">
              <span class="stat-label">งานทั้งหมด</span>
              <strong id="stat-total-count" class="stat-value"><?= e((string) $totalCount) ?></strong>
            </article>
            <article class="stat-card stat-done">
              <span class="stat-label">งานเสร็จแล้ว</span>
              <strong id="stat-done-count" class="stat-value"><?= e((string) $doneCount) ?></strong>
            </article>
            <article class="stat-card stat-pending stat-wide">
              <span class="stat-label">งานที่ยังค้างอยู่</span>
              <strong id="stat-pending-count" class="stat-value"><?= e((string) $pendingCount) ?></strong>
            </article>
          </div>

          <div class="section-header">
            <h2 class="section-title">งานที่ต้องติดตาม</h2>
            <button type="button" class="btn-link" data-nav="tasks">ดูทั้งหมด →</button>
          </div>

          <div id="dashboard-followups" class="task-list" aria-live="polite">
            <?php if (count($followupTasks) === 0): ?>
              <div class="empty-state">ไม่มีงานค้างที่ต้องติดตามในขณะนี้ 🎉</div>
            <?php else: ?>
              <?php foreach ($followupTasks as $task): ?>
                <?= renderServerTaskCard($task) ?>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div class="floating-cta-wrap">
            <button type="button" id="btn-dash-add" class="btn btn-primary btn-fab">
              <span aria-hidden="true">+</span> เพิ่มงาน
            </button>
          </div>
        </section>

        <!-- =================================================
             3. หน้ารายการงาน (Task List View)
             ================================================= -->
        <section id="view-tasks" class="view<?= $initialView === 'tasks' ? ' active' : '' ?>" aria-labelledby="tasks-heading">
          <div class="subpage-header">
            <button type="button" class="btn-back" data-nav="dashboard" aria-label="กลับไปหน้าภาพรวม">←</button>
            <h1 id="tasks-heading" class="subpage-title">รายการงาน</h1>
          </div>

          <div class="search-box">
            <label for="task-search-input" class="sr-only">ค้นหาชื่องาน</label>
            <span class="search-icon" aria-hidden="true">🔍</span>
            <input
              type="search"
              id="task-search-input"
              class="search-input"
              placeholder="ค้นหาชื่องาน..."
            >
          </div>

          <div class="filter-chips" role="group" aria-label="กรองตามสถานะ">
            <button type="button" class="chip active" data-status-filter="all">ทั้งหมด</button>
            <button type="button" class="chip" data-status-filter="ยังไม่เริ่ม">ยังไม่เริ่ม</button>
            <button type="button" class="chip" data-status-filter="กำลังทำ">กำลังทำ</button>
            <button type="button" class="chip" data-status-filter="เสร็จแล้ว">เสร็จแล้ว</button>
          </div>

          <div class="date-filter-row">
            <label for="task-date-range" class="date-filter-label">กรองตามวัน:</label>
            <div class="date-filter-controls">
              <select id="task-date-range" class="form-select form-select-sm" aria-label="เลือกช่วงวัน">
                <option value="all">ทุกวัน</option>
                <option value="today">วันนี้</option>
                <option value="week">สัปดาห์นี้ (7 วัน)</option>
                <option value="custom">เลือกวันที่เฉพาะ</option>
              </select>
              <input type="date" id="task-date-custom" class="form-input form-input-sm" hidden aria-label="ระบุวันที่">
            </div>
          </div>

          <div id="task-list-container" class="task-list" aria-live="polite">
            <?php if (count($tasks) === 0): ?>
              <div class="empty-state">ยังไม่มีรายการงานในฐานข้อมูล</div>
            <?php else: ?>
              <?php foreach ($tasks as $task): ?>
                <?= renderServerTaskCard($task) ?>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div class="floating-cta-wrap">
            <button type="button" id="btn-list-add" class="btn btn-primary btn-fab">
              <span aria-hidden="true">+</span> เพิ่มงาน
            </button>
          </div>
        </section>

        <!-- =================================================
             4. หน้าเพิ่มงาน (Add Task View)
             ================================================= -->
        <section id="view-task-form" class="view<?= $initialView === 'task-form' ? ' active' : '' ?>" aria-labelledby="task-form-heading">
          <div class="subpage-header">
            <button type="button" id="btn-form-back" class="btn-back" aria-label="ย้อนกลับ">←</button>
            <h1 id="task-form-heading" class="subpage-title">เพิ่มรายการงาน</h1>
          </div>

          <form id="task-form" class="card form" action="process-task.php" method="POST" novalidate>
            <input type="hidden" id="task-id" name="taskId" value="">

            <div class="form-group">
              <label for="task-title" class="form-label">ชื่องาน <span class="required">*</span></label>
              <input
                type="text"
                id="task-title"
                name="title"
                class="form-input"
                placeholder="กรอกชื่องาน"
                maxlength="120"
                required
              >
              <p id="task-title-error" class="form-error" role="alert"></p>
            </div>

            <div class="form-group">
              <label for="task-description" class="form-label">รายละเอียด</label>
              <textarea
                id="task-description"
                name="description"
                class="form-textarea"
                rows="3"
                placeholder="รายละเอียดเพิ่มเติม"
              ></textarea>
            </div>

            <div class="form-group">
              <label for="task-due-date" class="form-label">วันครบกำหนด <span class="required">*</span></label>
              <input
                type="date"
                id="task-due-date"
                name="dueDate"
                class="form-input"
                value="<?= e(date('Y-m-d')) ?>"
                required
              >
              <p id="task-due-date-error" class="form-error" role="alert"></p>
            </div>

            <div class="form-group">
              <span class="form-label">ระดับความสำคัญ</span>
              <div class="priority-selector" role="radiogroup" aria-label="ระดับความสำคัญ">
                <button type="button" class="priority-btn" data-priority="สูง">สูง</button>
                <button type="button" class="priority-btn active" data-priority="ปานกลาง">ปานกลาง</button>
                <button type="button" class="priority-btn" data-priority="ต่ำ">ต่ำ</button>
              </div>
              <input type="hidden" id="task-priority" name="priority" value="ปานกลาง">
            </div>

            <div class="form-row-2">
              <div class="form-group">
                <label for="task-category" class="form-label">หมวดหมู่</label>
                <select id="task-category" name="category" class="form-select">
                  <option value="การเรียน">การเรียน</option>
                  <option value="งานส่วนตัว">งานส่วนตัว</option>
                  <option value="กิจกรรม">กิจกรรม</option>
                </select>
              </div>

              <div class="form-group">
                <label for="task-status" class="form-label">สถานะงาน</label>
                <select id="task-status" name="status" class="form-select">
                  <option value="ยังไม่เริ่ม">ยังไม่เริ่ม</option>
                  <option value="กำลังทำ">กำลังทำ</option>
                  <option value="เสร็จแล้ว">เสร็จแล้ว</option>
                </select>
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" id="btn-task-submit" class="btn btn-primary btn-block">บันทึก</button>
              <button type="button" id="btn-task-cancel" class="btn btn-ghost btn-block">ยกเลิก</button>
            </div>
          </form>
        </section>

        <!-- =================================================
             6. หน้ารายละเอียดงาน (Task Detail View)
             ================================================= -->
        <section id="view-task-detail" class="view" aria-labelledby="detail-heading">
          <div class="subpage-header">
            <button type="button" id="btn-detail-back" class="btn-back" aria-label="กลับไปรายการงาน">←</button>
            <h1 id="detail-heading" class="subpage-title">รายละเอียดงาน</h1>
          </div>

          <article class="card detail-card">
            <div class="detail-top">
              <h2 id="detail-title" class="detail-title">-</h2>
              <span id="detail-priority-badge" class="badge">-</span>
            </div>

            <div class="detail-section">
              <h3 class="detail-label">รายละเอียด</h3>
              <p id="detail-description" class="detail-text">-</p>
            </div>

            <div class="detail-meta-grid">
              <div class="detail-meta-item">
                <span class="detail-label">วันครบกำหนด</span>
                <strong id="detail-due-date" class="detail-value">-</strong>
              </div>
              <div class="detail-meta-item">
                <span class="detail-label">หมวดหมู่</span>
                <strong id="detail-category" class="detail-value">-</strong>
              </div>
              <div class="detail-meta-item">
                <span class="detail-label">สถานะปัจจุบัน</span>
                <strong id="detail-status-text" class="detail-value">-</strong>
              </div>
            </div>

            <div class="detail-section">
              <label for="detail-status-select" class="form-label">เปลี่ยนสถานะ</label>
              <select id="detail-status-select" class="form-select">
                <option value="ยังไม่เริ่ม">ยังไม่เริ่ม</option>
                <option value="กำลังทำ">กำลังทำ</option>
                <option value="เสร็จแล้ว">เสร็จแล้ว</option>
              </select>
            </div>

            <div class="form-actions">
              <button type="button" id="btn-detail-edit" class="btn btn-primary btn-block">แก้ไขงาน</button>
              <button type="button" id="btn-detail-delete" class="btn btn-danger-outline btn-block">ลบงาน</button>
            </div>
          </article>
        </section>

        <!-- =================================================
             7. หน้าแจ้งเตือน (Notifications View)
             ================================================= -->
        <section id="view-notifications" class="view<?= $initialView === 'notifications' ? ' active' : '' ?>" aria-labelledby="notif-heading">
          <div class="subpage-header">
            <button type="button" class="btn-back" data-nav="dashboard" aria-label="กลับไปหน้าภาพรวม">←</button>
            <h1 id="notif-heading" class="subpage-title">การแจ้งเตือน</h1>
          </div>

          <div class="section-header">
            <h2 class="section-title">งานใกล้ถึงกำหนด (ภายใน 3 วัน)</h2>
          </div>

          <div id="notifications-list" class="task-list" aria-live="polite">
            <?php if ($upcomingCount === 0): ?>
              <div class="empty-state">ไม่มีงานที่ใกล้ถึงกำหนดภายใน 3 วัน</div>
            <?php else: ?>
              <?php foreach ($upcomingTasks as $task): ?>
                <?php
                $diff = getDiffDaysFromToday($task['dueDate']);
                $isOverdue = $diff < 0;
                $alertText = $isOverdue
                    ? 'เลยกำหนดส่งมาแล้ว ' . abs($diff) . ' วัน'
                    : ($diff === 0 ? 'ครบกำหนดส่งวันนี้' : 'ใกล้ถึงวันครบกำหนดในอีก ' . $diff . ' วัน');
                ?>
                <article class="task-card notif-card<?= $isOverdue ? ' notif-overdue' : '' ?>">
                  <div class="task-card-body" role="button" tabindex="0">
                    <div class="task-card-top">
                      <h3 class="task-card-title">! <?= e($task['title']) ?></h3>
                      <span class="badge <?= e(getPriorityBadgeClass($task['priority'])) ?>"><?= e($task['priority']) ?></span>
                    </div>
                    <div class="task-card-meta">
                      <span class="due-urgent"><?= e($alertText) ?></span>
                      <span>• ครบกำหนด: <?= e(formatThaiDate($task['dueDate'], false)) ?></span>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>

        <!-- =================================================
             8. หน้าโปรไฟล์ (Profile View)
             ================================================= -->
        <section id="view-profile" class="view<?= $initialView === 'profile' ? ' active' : '' ?>" aria-labelledby="profile-heading">
          <div class="subpage-header">
            <button type="button" class="btn-back" data-nav="dashboard" aria-label="กลับไปหน้าภาพรวม">←</button>
            <h1 id="profile-heading" class="subpage-title">โปรไฟล์</h1>
          </div>

          <article class="card profile-card">
            <div id="profile-avatar" class="profile-avatar-lg"><?= e($currentUser['initials']) ?></div>
            <h2 id="profile-display-name" class="profile-name"><?= e($currentUser['displayName']) ?></h2>
            <p id="profile-username" class="profile-handle">@<?= e($currentUser['username']) ?></p>
            <p class="profile-note">ข้อมูลบัญชีจากฐานข้อมูล MySQL/MariaDB (ยังไม่เปิดใช้ระบบเข้าสู่ระบบในสัปดาห์นี้)</p>
          </article>
        </section>
      </div>

      <!-- Mobile Bottom Navigation -->
      <nav class="bottom-nav" aria-label="เมนูนำทางมือถือ">
        <button type="button" class="bottom-nav-item<?= $initialView === 'dashboard' ? ' active' : '' ?>" data-nav="dashboard">
          <span class="bottom-nav-icon" aria-hidden="true">🏠</span>
          <span class="bottom-nav-label">ภาพรวม</span>
        </button>
        <button type="button" class="bottom-nav-item<?= $initialView === 'tasks' ? ' active' : '' ?>" data-nav="tasks">
          <span class="bottom-nav-icon" aria-hidden="true">📋</span>
          <span class="bottom-nav-label">รายการ</span>
        </button>
        <button type="button" class="bottom-nav-item<?= $initialView === 'notifications' ? ' active' : '' ?>" data-nav="notifications">
          <span class="bottom-nav-icon" aria-hidden="true">🔔</span>
          <span class="bottom-nav-label">แจ้งเตือน</span>
          <span id="mobile-notif-badge" class="nav-badge nav-badge-mobile"<?= $upcomingCount === 0 ? ' hidden' : '' ?>><?= e((string) $upcomingCount) ?></span>
        </button>
      </nav>
    </div>
  </div>

  <!-- Toast Notification -->
  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <script>
    window.__INITIAL_DATA__ = <?= $initialJson ?: '{}' ?>;
  </script>
  <script src="js/validation.js"></script>
  <script src="js/app.js"></script>
</body>
</html>
