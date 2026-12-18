# เอกสารออกแบบฐานข้อมูล (Database Design)
**ระบบจัดการงานส่วนตัว (To-do List)**  
**อ้างอิง:** [Dakanda-Requirements.md](docs/Dakanda-Requirements.md), [Dakanda-Design (1).md](docs/Dakanda-Design%20(1).md), [js/mock-data.js](js/mock-data.js)  
**ระบบจัดการฐานข้อมูล:** MySQL / MariaDB (XAMPP) | **Character Set:** `utf8mb4` (`utf8mb4_unicode_ci`)  
**ไฟล์สคริปต์ SQL:** [schema.sql](schema.sql)

---

## 1. วิเคราะห์ข้อมูลที่ระบบจำเป็นต้องจัดเก็บ

จากเอกสาร Requirements (FR-01 ถึง FR-10) และหน้าจอในระบบปัจจุบัน ข้อมูลที่ต้องจัดเก็บถาวรแบ่งออกเป็น 2 กลุ่มหลัก:

1. **ข้อมูลผู้ใช้งาน (Authentication & Profile):**
   - ระบบต้องรองรับการเข้าสู่ระบบด้วยบัญชีผู้ใช้และรหัสผ่าน (FR-01, NFR-03)
   - ต้องเก็บชื่อที่แสดง (`display_name`) และอักษรย่อ (`initials`) เพื่อแสดงผลบน Topbar และหน้าโปรไฟล์
2. **ข้อมูลรายการงาน (Task Management):**
   - ผู้ใช้แต่ละคนต้องสามารถเพิ่ม แก้ไข ลบ และติดตามงานของตนเองได้ (FR-02 ถึง FR-04)
   - แต่ละงานต้องเก็บชื่องาน, รายละเอียด, วันครบกำหนด, ระดับความสำคัญ, หมวดหมู่ และสถานะงาน (FR-05 ถึง FR-07)
   - ข้อมูลเหล่านี้ต้องสามารถนำไปค้นหา กรองตามวัน/สถานะ, คำนวณสรุปภาพรวม และตรวจสอบงานใกล้ครบกำหนดเพื่อแจ้งเตือนได้ (FR-08 ถึง FR-10)

---

## 2. สมมติฐานและขอบเขตการออกแบบ (Assumptions & Scope Control)

เพื่อให้ฐานข้อมูลมีขนาดกะทัดรัด เหมาะกับโปรเจกต์ขนาดเล็ก และไม่สร้างตารางเกินขอบเขต Requirements จึงกำหนดสมมติฐานดังนี้:

1. **ไม่มีฟีเจอร์จัดการหมวดหมู่/สถานะแบบกำหนดเอง:** ใน UI และ Requirements กำหนดค่าตัวเลือกไว้ชัดเจนและคงที่ (`priority` มี 3 ค่า, `category` มี 3 ค่า, `status` มี 3 ค่า) จึงใช้ `ENUM` ในตาราง `tasks` แทนการแยกตาราง Lookup (`categories`, `priorities`, `statuses`) เพื่อลดความซับซ้อนของการ `JOIN`
2. **ไม่สร้างตาราง `notifications` แยก:** การแจ้งเตือนกำหนดส่ง (FR-08) เป็นการแสดงรายการงานที่ยังไม่เสร็จและมี `due_date` ใกล้ถึงกำหนด (เช่น ภายใน 3 วัน) ซึ่งสามารถ `SELECT` คำนวณจากตาราง `tasks` ได้โดยตรง ไม่ต้องเก็บข้อมูลซ้ำซ้อน
3. **ไม่มีการลงทะเบียนผู้ใช้ใหม่หรือรีเซ็ตรหัสผ่าน:** หากในอนาคตเพิ่มระบบสมัครสมาชิก/อีเมล สามารถ `ALTER TABLE users` เพิ่มคอลัมน์ `email` ภายหลังได้
4. **ความปลอดภัยรหัสผ่าน:** แม้ข้อมูลจำลองเดิมใน JS จะเป็นข้อความธรรมดา (`123456`) แต่ในฐานข้อมูลจริงต้องเก็บในคอลัมน์ `password_hash` ด้วยอัลกอริทึม Bcrypt (`VARCHAR(255)`) เพื่อรองรับการตรวจสอบรหัสผ่านอย่างปลอดภัย

---

## 3. Entity และ Attribute

### Entity 1: `users` (ผู้ใช้งาน)
- `id` — รหัสผู้ใช้ (PK)
- `username` — บัญชีผู้ใช้สำหรับเข้าสู่ระบบ (Unique)
- `password_hash` — รหัสผ่านที่เข้ารหัสแบบแฮช
- `display_name` — ชื่อที่แสดงในระบบ
- `initials` — อักษรย่อสำหรับ Avatar
- `created_at` — วันเวลาที่สร้างบัญชี
- `updated_at` — วันเวลาที่แก้ไขล่าสุด

### Entity 2: `tasks` (รายการงาน)
- `id` — รหัสงาน (PK)
- `user_id` — รหัสผู้ใช้เจ้าของงาน (FK อ้างอิง `users.id`)
- `title` — ชื่องาน
- `description` — รายละเอียดงาน
- `due_date` — วันครบกำหนด
- `priority` — ระดับความสำคัญ (`สูง`, `ปานกลาง`, `ต่ำ`)
- `category` — หมวดหมู่งาน (`การเรียน`, `งานส่วนตัว`, `กิจกรรม`)
- `status` — สถานะงาน (`ยังไม่เริ่ม`, `กำลังทำ`, `เสร็จแล้ว`)
- `created_at` — วันเวลาที่สร้างงาน
- `updated_at` — วันเวลาที่อัปเดตล่าสุด

---

## 4. Database Schema, Data Type, Key และ Index

### ตาราง `users`

| คอลัมน์ | Data Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | รหัสผู้ใช้ |
| `username` | `VARCHAR(50)` | NO | - | `UNIQUE (uq_users_username)` | ชื่อบัญชีผู้ใช้ ห้ามซ้ำ |
| `password_hash` | `VARCHAR(255)` | NO | - | - | รหัสผ่านแบบ Bcrypt Hash |
| `display_name` | `VARCHAR(100)` | NO | - | - | ชื่อที่แสดงบนโปรไฟล์ |
| `initials` | `VARCHAR(10)` | NO | `''` | - | อักษรย่อ Avatar (เช่น `นศ`) |
| `created_at` | `TIMESTAMP` | NO | `CURRENT_TIMESTAMP` | - | เวลาที่สร้างบัญชี |
| `updated_at` | `TIMESTAMP` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | - | เวลาที่แก้ไขล่าสุด |

### ตาราง `tasks`

| คอลัมน์ | Data Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | รหัสงาน |
| `user_id` | `INT UNSIGNED` | NO | - | `FOREIGN KEY -> users(id)` (`ON DELETE CASCADE`, `ON UPDATE CASCADE`) | เจ้าของงาน |
| `title` | `VARCHAR(120)` | NO | - | - | ชื่องาน (ตรงกับ `maxlength="120"` ใน UI) |
| `description` | `TEXT` | YES | `NULL` | - | รายละเอียดเพิ่มเติม (ไม่บังคับกรอก) |
| `due_date` | `DATE` | NO | - | `INDEX (idx_tasks_user_due_date)` | วันครบกำหนด (`YYYY-MM-DD`) |
| `priority` | `ENUM('สูง','ปานกลาง','ต่ำ')` | NO | `'ปานกลาง'` | - | ระดับความสำคัญ |
| `category` | `ENUM('การเรียน','งานส่วนตัว','กิจกรรม')` | NO | `'การเรียน'` | - | หมวดหมู่งาน |
| `status` | `ENUM('ยังไม่เริ่ม','กำลังทำ','เสร็จแล้ว')` | NO | `'ยังไม่เริ่ม'` | `INDEX (idx_tasks_user_status)` | สถานะงาน |
| `created_at` | `TIMESTAMP` | NO | `CURRENT_TIMESTAMP` | - | เวลาที่สร้างงาน |
| `updated_at` | `TIMESTAMP` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | - | เวลาที่อัปเดตล่าสุด |

---

## 5. ER Diagram

ความสัมพันธ์ระหว่าง `users` และ `tasks` เป็นแบบ **One-to-Many (1 : N)** คือ ผู้ใช้ 1 คนสามารถมีรายการงานได้ 0 หรือหลายงาน และงาน 1 ชิ้นต้องเป็นของผู้ใช้เพียง 1 คนเท่านั้น

```mermaid
erDiagram
    users ||--o{ tasks : "owns (1:N)"
    users {
        INT_UNSIGNED id PK
        VARCHAR(50) username UK
        VARCHAR(255) password_hash
        VARCHAR(100) display_name
        VARCHAR(10) initials
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    tasks {
        INT_UNSIGNED id PK
        INT_UNSIGNED user_id FK
        VARCHAR(120) title
        TEXT description
        DATE due_date
        ENUM priority
        ENUM category
        ENUM status
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
```

---

## 6. เหตุผลของการออกแบบ

1. **ใช้ Storage Engine `InnoDB` และ `utf8mb4_unicode_ci`**:
   - `InnoDB` รองรับ Foreign Key Constraint (`fk_tasks_user`) และ Transaction ทำให้ข้อมูลสอดคล้องกัน
   - `utf8mb4_unicode_ci` รองรับอักขระภาษาไทย วรรณยุกต์ และ Emoji ได้ครบถ้วนโดยไม่เกิดปัญหาอักษรเพี้ยน
2. **กำหนด `ON DELETE CASCADE` ที่ Foreign Key**:
   - หากลบบัญชีผู้ใช้ใน `users` งานทั้งหมดของผู้ใช้คนนั้นใน `tasks` จะถูกลบตามอัตโนมัติ ไม่ทิ้งข้อมูลกำพร้า (Orphan Records)
3. **เลือก Data Type ให้พอดีกับข้อมูล**:
   - `title` ใช้ `VARCHAR(120)` ตรงกับข้อจำกัดความยาวใน Frontend (`maxlength="120"`) และ Validation
   - `due_date` ใช้ `DATE` แทน `DATETIME` เพราะระบบจัดการงานอิงตามวันที่ (ไม่มีเวลาครบกำหนด) ทำให้ง่ายต่อการเปรียบเทียบ `CURDATE()`
4. **สร้าง Composite Index (`idx_tasks_user_status`, `idx_tasks_user_due_date`)**:
   - ทุก Query หลักต้องกรอง `user_id` ก่อนเสมอ การมี Composite Index ช่วยให้การนับภาพรวม (Dashboard), การกรองสถานะ และการค้นหางานใกล้ครบกำหนดทำงานเร็วตาม NFR-05

---

## 7. ข้อมูลจำลองสำหรับทดสอบ (Seed Data)

ไฟล์ [schema.sql](schema.sql) ได้เตรียมข้อมูลทดสอบที่ตรงกับ `js/mock-data.js` ไว้แล้ว:
- **บัญชีผู้ใช้ทดสอบ:** `username = 'student01'`, รหัสผ่านเดิมคือ `'123456'` (เก็บในรูป Bcrypt Hash), `display_name = 'นักศึกษา ทดสอบ'`, `initials = 'นศ'`
- **รายการงานทดสอบ 6 รายการ:** ครอบคลุมครบทุกสถานะ (`ยังไม่เริ่ม`, `กำลังทำ`, `เสร็จแล้ว`), ครบทุกระดับความสำคัญ (`สูง`, `ปานกลาง`, `ต่ำ`), ครบทุกหมวดหมู่ (`การเรียน`, `งานส่วนตัว`, `กิจกรรม`) และใช้วันที่สัมพัทธ์กับ `CURDATE()` เพื่อทดสอบตัวกรองวันและการแจ้งเตือนได้ทันที

---

## 8. ตรวจสอบความสอดคล้องกับ Functional Requirements

| รหัส | ความต้องการของระบบ | ตาราง / คอลัมน์ที่รองรับ | แนวทาง SQL Query ที่ใช้งานจริง |
|---|---|---|---|
| **FR-01** | เข้าสู่ระบบด้วยบัญชีผู้ใช้และรหัสผ่าน | `users` (`username`, `password_hash`) | `SELECT id, password_hash, display_name, initials FROM users WHERE username = ?` |
| **FR-02** | เพิ่มรายการงาน (ชื่อ, รายละเอียด, วันครบกำหนด) | `tasks` (`user_id`, `title`, `description`, `due_date`) | `INSERT INTO tasks (user_id, title, description, due_date, priority, category, status) VALUES (...)` |
| **FR-03** | แก้ไขรายการงาน | `tasks` (ทุกคอลัมน์ข้อมูล + `updated_at`) | `UPDATE tasks SET title = ?, ... WHERE id = ? AND user_id = ?` |
| **FR-04** | ลบรายการงาน | `tasks` (`id`, `user_id`) | `DELETE FROM tasks WHERE id = ? AND user_id = ?` |
| **FR-05** | กำหนดความสำคัญ | `tasks.priority` (`ENUM('สูง','ปานกลาง','ต่ำ')`) | เก็บและแก้ไขผ่าน `INSERT` / `UPDATE` |
| **FR-06** | จัดหมวดหมู่งาน | `tasks.category` (`ENUM('การเรียน','งานส่วนตัว','กิจกรรม')`) | เก็บและแก้ไขผ่าน `INSERT` / `UPDATE` |
| **FR-07** | กำหนดสถานะงาน | `tasks.status` (`ENUM('ยังไม่เริ่ม','กำลังทำ','เสร็จแล้ว')`) | `UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?` |
| **FR-08** | แจ้งเตือนกำหนดส่ง (ภายใน 3 วัน) | `tasks` (`due_date`, `status`, `user_id`) | `SELECT * FROM tasks WHERE user_id = ? AND status != 'เสร็จแล้ว' AND due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) ORDER BY due_date ASC` |
| **FR-09** | ค้นหาชื่อ และกรองตามวันหรือสถานะ | `tasks` (`title`, `due_date`, `status`, `user_id`) | `SELECT * FROM tasks WHERE user_id = ? AND title LIKE CONCAT('%', ?, '%') AND status = ? AND due_date = ?` |
| **FR-10** | แสดงภาพรวมงาน (ทั้งหมด, เสร็จแล้ว, ค้างอยู่) | `tasks` (`user_id`, `status`) | `SELECT COUNT(*) AS total, SUM(status = 'เสร็จแล้ว') AS done, SUM(status != 'เสร็จแล้ว') AS pending FROM tasks WHERE user_id = ?` |

---

## 9. วิธีนำเข้าฐานข้อมูลใน XAMPP
1. เปิด **XAMPP Control Panel** แล้วกด **Start** ทั้ง **Apache** และ **MySQL**
2. เปิดเบราว์เซอร์ไปที่ `http://localhost/phpmyadmin`
3. คลิกแท็บ **Import** (นำเข้า) ด้านบน
4. เลือกไฟล์ `schema.sql` จากโฟลเดอร์ `C:\xampp\htdocs\dakanda-mba\schema.sql` แล้วกด **Go** (ลงมือ)
5. ตรวจสอบทางซ้ายมือ จะพบฐานข้อมูล `dakanda_todo` พร้อมตาราง `users` (1 แถว) และ `tasks` (6 แถว)
