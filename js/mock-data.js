/**
 * ข้อมูลจำลองสำหรับทดสอบ Frontend (ยังไม่มี Backend / Database)
 */
(function (global) {
  function formatDateOffset(daysOffset) {
    const date = new Date();
    date.setDate(date.getDate() + daysOffset);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  const DEMO_USERS = [
    {
      username: 'student01',
      password: '123456',
      displayName: 'นักศึกษา ทดสอบ',
      initials: 'นศ'
    }
  ];

  function createInitialTasks() {
    return [
      {
        id: 'task-1',
        title: 'ทำรายงานวิชาออกแบบระบบ',
        description: 'สรุป Use Case, Sitemap และ Wireframe ส่งอาจารย์ประจำวิชา',
        dueDate: formatDateOffset(1),
        priority: 'สูง',
        category: 'การเรียน',
        status: 'กำลังทำ'
      },
      {
        id: 'task-2',
        title: 'ส่งการบ้านคณิตศาสตร์',
        description: 'ทำแบบฝึกหัดบทที่ 4 ข้อ 1-10 ลงสมุด',
        dueDate: formatDateOffset(2),
        priority: 'สูง',
        category: 'การเรียน',
        status: 'ยังไม่เริ่ม'
      },
      {
        id: 'task-3',
        title: 'อ่านหนังสือเตรียมสอบกลางภาค',
        description: 'ทบทวนบทที่ 1 ถึงบทที่ 3 และทำโน้ตสรุป',
        dueDate: formatDateOffset(4),
        priority: 'ปานกลาง',
        category: 'การเรียน',
        status: 'ยังไม่เริ่ม'
      },
      {
        id: 'task-4',
        title: 'จัดตารางอ่านหนังสือประจำสัปดาห์',
        description: 'แบ่งเวลาอ่านหนังสือช่วงเย็นวันละ 1 ชั่วโมง',
        dueDate: formatDateOffset(0),
        priority: 'ปานกลาง',
        category: 'งานส่วนตัว',
        status: 'กำลังทำ'
      },
      {
        id: 'task-5',
        title: 'ประชุมชมรมคอมพิวเตอร์',
        description: 'วางแผนกิจกรรมต้อนรับน้องใหม่ประจำภาคเรียน',
        dueDate: formatDateOffset(6),
        priority: 'ต่ำ',
        category: 'กิจกรรม',
        status: 'ยังไม่เริ่ม'
      },
      {
        id: 'task-6',
        title: 'ส่งแบบฟอร์มลงทะเบียนกิจกรรม',
        description: 'ยื่นเอกสารที่ห้องกิจการนักศึกษาเรียบร้อยแล้ว',
        dueDate: formatDateOffset(-1),
        priority: 'ต่ำ',
        category: 'กิจกรรม',
        status: 'เสร็จแล้ว'
      }
    ];
  }

  global.MockData = {
    DEMO_USERS,
    createInitialTasks,
    formatDateOffset
  };
})(window);
