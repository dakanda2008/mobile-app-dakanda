<?php
declare(strict_types=1);

/**
 * ฟังก์ชันช่วยเหลือกลางสำหรับ Escape HTML, ตรวจสอบวันที่ และจัดรูปแบบการแสดงผล
 */

/**
 * ป้องกัน XSS ก่อนแสดงข้อความของผู้ใช้ใน HTML
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * ตรวจสอบรูปแบบวันที่แบบ YYYY-MM-DD
 */
function isValidDateYmd(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * คำนวณจำนวนวันต่างจากวันนี้ (ผลลัพธ์เป็นจำนวนเต็มวัน)
 */
function getDiffDaysFromToday(string $isoDate): int
{
    $today = new DateTimeImmutable('today');
    $target = DateTimeImmutable::createFromFormat('Y-m-d', $isoDate);
    if ($target === false) {
        return 0;
    }
    return (int) $today->diff($target->setTime(0, 0, 0))->format('%r%a');
}

/**
 * แปลงวันที่ YYYY-MM-DD เป็นรูปแบบภาษาไทย (พ.ศ.)
 */
function formatThaiDate(string $isoDate, bool $fullMonth = false): string
{
    $monthsShort = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
    ];
    $monthsFull = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];

    $parts = explode('-', $isoDate);
    if (count($parts) !== 3) {
        return $isoDate;
    }

    $yearBE = (int) $parts[0] + 543;
    $month = (int) $parts[1];
    $day = (int) $parts[2];

    if (!isset($monthsShort[$month])) {
        return $isoDate;
    }

    return $fullMonth
        ? sprintf('%d %s %d', $day, $monthsFull[$month], $yearBE)
        : sprintf('%d %s', $day, $monthsShort[$month]);
}

function getPriorityBadgeClass(string $priority): string
{
    return match ($priority) {
        'สูง' => 'badge-high',
        'ต่ำ' => 'badge-low',
        default => 'badge-medium',
    };
}

function getStatusBadgeClass(string $status): string
{
    return match ($status) {
        'เสร็จแล้ว' => 'badge-status-done',
        'กำลังทำ' => 'badge-status-doing',
        default => 'badge-status',
    };
}
