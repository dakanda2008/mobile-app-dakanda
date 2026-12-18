/**
 * แอปพลิเคชันจัดการงานส่วนตัว (To-do List) - Frontend Demo
 * ใช้ข้อมูลจำลองในหน่วยความจำ (In-memory) ยังไม่เชื่อมต่อ PHP / Database
 */
(function () {
  'use strict';

  const THAI_MONTHS_SHORT = [
    'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
    'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'
  ];

  const THAI_MONTHS_FULL = [
    'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
  ];

  const initialData = window.__INITIAL_DATA__ || {};

  const state = {
    currentUser: initialData.currentUser || null,
    tasks: Array.isArray(initialData.tasks) ? initialData.tasks : [],
    currentView: initialData.initialView || 'dashboard',
    previousView: 'dashboard',
    selectedTaskId: null,
    editingTaskId: null,
    filters: {
      search: '',
      status: 'all',
      dateRange: 'all',
      customDate: ''
    }
  };

  // Cache DOM Elements
  const els = {
    viewLogin: document.getElementById('view-login'),
    appMain: document.getElementById('app-main'),
    views: {
      dashboard: document.getElementById('view-dashboard'),
      tasks: document.getElementById('view-tasks'),
      'task-form': document.getElementById('view-task-form'),
      'task-detail': document.getElementById('view-task-detail'),
      notifications: document.getElementById('view-notifications'),
      profile: document.getElementById('view-profile')
    },

    // Login
    loginForm: document.getElementById('login-form'),
    loginUsername: document.getElementById('login-username'),
    loginPassword: document.getElementById('login-password'),
    loginUsernameError: document.getElementById('login-username-error'),
    loginPasswordError: document.getElementById('login-password-error'),
    loginFormError: document.getElementById('login-form-error'),
    btnFillDemo: document.getElementById('btn-fill-demo'),

    // Topbar & Profile
    topbarAvatar: document.getElementById('topbar-avatar'),
    topbarUsername: document.getElementById('topbar-username'),
    btnOpenProfile: document.getElementById('btn-open-profile'),
    profileAvatar: document.getElementById('profile-avatar'),
    profileDisplayName: document.getElementById('profile-display-name'),
    profileUsername: document.getElementById('profile-username'),
    btnLogout: document.getElementById('btn-logout'),

    // Dashboard
    statTotal: document.getElementById('stat-total-count'),
    statDone: document.getElementById('stat-done-count'),
    statPending: document.getElementById('stat-pending-count'),
    dashboardFollowups: document.getElementById('dashboard-followups'),
    btnDashAdd: document.getElementById('btn-dash-add'),

    // Task List
    taskSearchInput: document.getElementById('task-search-input'),
    statusChips: document.querySelectorAll('[data-status-filter]'),
    dateRangeSelect: document.getElementById('task-date-range'),
    dateCustomInput: document.getElementById('task-date-custom'),
    taskListContainer: document.getElementById('task-list-container'),
    btnListAdd: document.getElementById('btn-list-add'),

    // Add/Edit Form
    taskFormHeading: document.getElementById('task-form-heading'),
    taskForm: document.getElementById('task-form'),
    taskIdInput: document.getElementById('task-id'),
    taskTitleInput: document.getElementById('task-title'),
    taskTitleError: document.getElementById('task-title-error'),
    taskDescInput: document.getElementById('task-description'),
    taskDueDateInput: document.getElementById('task-due-date'),
    taskDueDateError: document.getElementById('task-due-date-error'),
    priorityBtns: document.querySelectorAll('.priority-btn'),
    taskPriorityInput: document.getElementById('task-priority'),
    taskCategorySelect: document.getElementById('task-category'),
    taskStatusSelect: document.getElementById('task-status'),
    btnTaskSubmit: document.getElementById('btn-task-submit'),
    btnTaskCancel: document.getElementById('btn-task-cancel'),
    btnFormBack: document.getElementById('btn-form-back'),

    // Task Detail
    btnDetailBack: document.getElementById('btn-detail-back'),
    detailTitle: document.getElementById('detail-title'),
    detailPriorityBadge: document.getElementById('detail-priority-badge'),
    detailDescription: document.getElementById('detail-description'),
    detailDueDate: document.getElementById('detail-due-date'),
    detailCategory: document.getElementById('detail-category'),
    detailStatusText: document.getElementById('detail-status-text'),
    detailStatusSelect: document.getElementById('detail-status-select'),
    btnDetailEdit: document.getElementById('btn-detail-edit'),
    btnDetailDelete: document.getElementById('btn-detail-delete'),

    // Notifications
    notificationsList: document.getElementById('notifications-list'),
    desktopNotifBadge: document.getElementById('desktop-notif-badge'),
    mobileNotifBadge: document.getElementById('mobile-notif-badge'),

    // Delete Modal & Toast
    deleteModal: document.getElementById('delete-modal'),
    modalMessage: document.getElementById('modal-message'),
    btnConfirmDelete: document.getElementById('btn-confirm-delete'),
    btnCancelDelete: document.getElementById('btn-cancel-delete'),
    toastContainer: document.getElementById('toast-container')
  };

  /* =========================================================
     Utilities
     ========================================================= */
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  function getTodayIso() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  function getDiffDaysFromToday(isoDate) {
    const today = new Date(getTodayIso() + 'T00:00:00');
    const target = new Date(isoDate + 'T00:00:00');
    return Math.round((target - today) / (1000 * 60 * 60 * 24));
  }

  function formatThaiDate(isoDate, fullMonth) {
    if (!isoDate) return '-';
    const parts = isoDate.split('-');
    if (parts.length !== 3) return isoDate;
    const yearBE = Number(parts[0]) + 543;
    const monthIdx = Number(parts[1]) - 1;
    const day = Number(parts[2]);
    const monthName = fullMonth ? THAI_MONTHS_FULL[monthIdx] : THAI_MONTHS_SHORT[monthIdx];
    return fullMonth ? `${day} ${monthName} ${yearBE}` : `${day} ${monthName}`;
  }

  function getPriorityBadgeClass(priority) {
    if (priority === 'สูง') return 'badge-high';
    if (priority === 'ต่ำ') return 'badge-low';
    return 'badge-medium';
  }

  function getStatusBadgeClass(status) {
    if (status === 'เสร็จแล้ว') return 'badge-status-done';
    if (status === 'กำลังทำ') return 'badge-status-doing';
    return 'badge-status';
  }

  function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    els.toastContainer.appendChild(toast);
    setTimeout(() => {
      toast.remove();
    }, 3200);
  }

  /* =========================================================
     Navigation & View Rendering
     ========================================================= */
  function navigateTo(viewName) {
    if (viewName === 'login' && !els.viewLogin) {
      viewName = 'dashboard';
    }

    if (viewName === 'login') {
      els.viewLogin.classList.add('active');
      els.appMain.hidden = true;
      state.currentView = 'login';
      return;
    }

    if (els.viewLogin) {
      els.viewLogin.classList.remove('active');
    }
    els.appMain.hidden = false;

    if (state.currentView !== viewName && state.currentView !== 'task-form') {
      state.previousView = state.currentView;
    }

    Object.keys(els.views).forEach((key) => {
      els.views[key].classList.toggle('active', key === viewName);
    });

    state.currentView = viewName;

    // Update active state on bottom nav & desktop nav
    document.querySelectorAll('[data-nav]').forEach((btn) => {
      const target = btn.getAttribute('data-nav');
      if (btn.classList.contains('nav-item') || btn.classList.contains('bottom-nav-item')) {
        btn.classList.toggle('active', target === viewName);
      }
    });

    renderCurrentView();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function renderCurrentView() {
    updateNotificationBadges();

    switch (state.currentView) {
      case 'dashboard':
        renderDashboard();
        break;
      case 'tasks':
        renderTaskList();
        break;
      case 'task-detail':
        renderTaskDetail();
        break;
      case 'notifications':
        renderNotifications();
        break;
      case 'profile':
        renderProfile();
        break;
      default:
        break;
    }
  }

  /* =========================================================
     Task Card Component
     ========================================================= */
  function createTaskCardElement(task) {
    const isDone = task.status === 'เสร็จแล้ว';
    const diffDays = getDiffDaysFromToday(task.dueDate);
    const isUrgent = !isDone && diffDays <= 3;

    const card = document.createElement('article');
    card.className = `task-card${isDone ? ' is-done' : ''}`;

    const dueLabel = diffDays < 0 && !isDone
      ? `${formatThaiDate(task.dueDate, false)} (เลยกำหนด)`
      : formatThaiDate(task.dueDate, false);

    card.innerHTML = `
      <input
        type="checkbox"
        class="task-check"
        aria-label="เปลี่ยนสถานะงาน ${escapeHtml(task.title)}"
        ${isDone ? 'checked' : ''}
      >
      <div class="task-card-body" role="button" tabindex="0">
        <div class="task-card-top">
          <h3 class="task-card-title">${escapeHtml(task.title)}</h3>
          <span class="badge ${getPriorityBadgeClass(task.priority)}">${escapeHtml(task.priority)}</span>
        </div>
        <div class="task-card-meta">
          <span class="${isUrgent ? 'due-urgent' : ''}">📅 ${escapeHtml(dueLabel)}</span>
          <span>• หมวด: ${escapeHtml(task.category)}</span>
          <span class="badge ${getStatusBadgeClass(task.status)}">${escapeHtml(task.status)}</span>
        </div>
      </div>
    `;

    const checkbox = card.querySelector('.task-check');
    checkbox.addEventListener('change', () => {
      checkbox.checked = isDone;
      showToast('ยังไม่เปิดใช้งานการแก้ไขสถานะงาน (UPDATE) ในสัปดาห์นี้');
    });

    const body = card.querySelector('.task-card-body');
    const openDetail = () => {
      state.selectedTaskId = task.id;
      navigateTo('task-detail');
    };
    body.addEventListener('click', openDetail);
    body.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openDetail();
      }
    });

    return card;
  }

  /* =========================================================
     View Renderers
     ========================================================= */
  function renderDashboard() {
    const total = state.tasks.length;
    const done = state.tasks.filter((t) => t.status === 'เสร็จแล้ว').length;
    const pending = total - done;

    els.statTotal.textContent = String(total);
    els.statDone.textContent = String(done);
    els.statPending.textContent = String(pending);

    const followups = state.tasks
      .filter((t) => t.status !== 'เสร็จแล้ว')
      .sort((a, b) => a.dueDate.localeCompare(b.dueDate))
      .slice(0, 3);

    els.dashboardFollowups.innerHTML = '';
    if (followups.length === 0) {
      els.dashboardFollowups.innerHTML = '<div class="empty-state">ไม่มีงานค้างที่ต้องติดตามในขณะนี้ 🎉</div>';
      return;
    }

    followups.forEach((task) => {
      els.dashboardFollowups.appendChild(createTaskCardElement(task));
    });
  }

  function getFilteredTasks() {
    const keyword = state.filters.search.trim().toLowerCase();
    const todayIso = getTodayIso();

    return state.tasks
      .filter((task) => {
        if (keyword && !task.title.toLowerCase().includes(keyword)) {
          return false;
        }
        if (state.filters.status !== 'all' && task.status !== state.filters.status) {
          return false;
        }
        if (state.filters.dateRange === 'today') {
          return task.dueDate === todayIso;
        }
        if (state.filters.dateRange === 'week') {
          const diff = getDiffDaysFromToday(task.dueDate);
          return diff >= 0 && diff <= 7;
        }
        if (state.filters.dateRange === 'custom' && state.filters.customDate) {
          return task.dueDate === state.filters.customDate;
        }
        return true;
      })
      .sort((a, b) => a.dueDate.localeCompare(b.dueDate));
  }

  function renderTaskList() {
    const filtered = getFilteredTasks();
    els.taskListContainer.innerHTML = '';

    if (filtered.length === 0) {
      els.taskListContainer.innerHTML = '<div class="empty-state">ไม่พบรายการงานที่ตรงกับเงื่อนไขการค้นหา</div>';
      return;
    }

    filtered.forEach((task) => {
      els.taskListContainer.appendChild(createTaskCardElement(task));
    });
  }

  function renderTaskDetail() {
    const task = state.tasks.find((t) => t.id === state.selectedTaskId);
    if (!task) {
      navigateTo('tasks');
      return;
    }

    els.detailTitle.textContent = task.title;
    els.detailPriorityBadge.textContent = `ความสำคัญ: ${task.priority}`;
    els.detailPriorityBadge.className = `badge ${getPriorityBadgeClass(task.priority)}`;
    els.detailDescription.textContent = task.description || 'ไม่มีรายละเอียดเพิ่มเติม';
    els.detailDueDate.textContent = formatThaiDate(task.dueDate, true);
    els.detailCategory.textContent = task.category;
    els.detailStatusText.textContent = task.status;
    els.detailStatusSelect.value = task.status;
  }

  function getUpcomingTasks() {
    return state.tasks
      .filter((t) => t.status !== 'เสร็จแล้ว' && getDiffDaysFromToday(t.dueDate) <= 3)
      .sort((a, b) => a.dueDate.localeCompare(b.dueDate));
  }

  function updateNotificationBadges() {
    const count = getUpcomingTasks().length;
    [els.desktopNotifBadge, els.mobileNotifBadge].forEach((badge) => {
      badge.textContent = String(count);
      badge.hidden = count === 0;
    });
  }

  function renderNotifications() {
    const upcoming = getUpcomingTasks();
    els.notificationsList.innerHTML = '';

    if (upcoming.length === 0) {
      els.notificationsList.innerHTML = '<div class="empty-state">ไม่มีงานที่ใกล้ถึงกำหนดภายใน 3 วัน</div>';
      return;
    }

    upcoming.forEach((task) => {
      const diff = getDiffDaysFromToday(task.dueDate);
      const isOverdue = diff < 0;
      const alertText = isOverdue
        ? `เลยกำหนดส่งมาแล้ว ${Math.abs(diff)} วัน`
        : diff === 0
          ? 'ครบกำหนดส่งวันนี้'
          : `ใกล้ถึงวันครบกำหนดในอีก ${diff} วัน`;

      const card = document.createElement('article');
      card.className = `task-card notif-card${isOverdue ? ' notif-overdue' : ''}`;
      card.innerHTML = `
        <div class="task-card-body" role="button" tabindex="0">
          <div class="task-card-top">
            <h3 class="task-card-title">! ${escapeHtml(task.title)}</h3>
            <span class="badge ${getPriorityBadgeClass(task.priority)}">${escapeHtml(task.priority)}</span>
          </div>
          <div class="task-card-meta">
            <span class="due-urgent">${escapeHtml(alertText)}</span>
            <span>• ครบกำหนด: ${escapeHtml(formatThaiDate(task.dueDate, false))}</span>
          </div>
        </div>
      `;

      const openTask = () => {
        state.selectedTaskId = task.id;
        navigateTo('task-detail');
      };
      card.querySelector('.task-card-body').addEventListener('click', openTask);
      els.notificationsList.appendChild(card);
    });
  }

  function renderProfile() {
    if (!state.currentUser) return;
    els.profileAvatar.textContent = state.currentUser.initials;
    els.profileDisplayName.textContent = state.currentUser.displayName;
    els.profileUsername.textContent = `@${state.currentUser.username}`;
  }

  /* =========================================================
     Add / Edit Form Helpers
     ========================================================= */
  function setPrioritySelection(priority) {
    els.taskPriorityInput.value = priority;
    els.priorityBtns.forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.priority === priority);
    });
  }

  function openTaskForm(taskToEdit) {
    FormValidator.setFieldError(els.taskTitleInput, els.taskTitleError, '');
    FormValidator.setFieldError(els.taskDueDateInput, els.taskDueDateError, '');

    if (taskToEdit) {
      state.editingTaskId = taskToEdit.id;
      els.taskFormHeading.textContent = 'แก้ไขรายการงาน';
      els.btnTaskSubmit.textContent = 'บันทึกการแก้ไข (จำลอง)';
      els.taskIdInput.value = taskToEdit.id;
      els.taskTitleInput.value = taskToEdit.title;
      els.taskDescInput.value = taskToEdit.description;
      els.taskDueDateInput.value = taskToEdit.dueDate;
      setPrioritySelection(taskToEdit.priority);
      els.taskCategorySelect.value = taskToEdit.category;
      els.taskStatusSelect.value = taskToEdit.status;
    } else {
      state.editingTaskId = null;
      els.taskFormHeading.textContent = 'เพิ่มรายการงาน';
      els.btnTaskSubmit.textContent = 'บันทึก';
      els.taskForm.reset();
      els.taskIdInput.value = '';
      els.taskDueDateInput.value = getTodayIso();
      setPrioritySelection('ปานกลาง');
      els.taskCategorySelect.value = 'การเรียน';
      els.taskStatusSelect.value = 'ยังไม่เริ่ม';
    }

    navigateTo('task-form');
  }

  /* =========================================================
     Event Listeners
     ========================================================= */
  function bindEvents() {
    // Auto-fill demo credentials (ถ้ามีหน้า Login)
    if (els.btnFillDemo) {
      els.btnFillDemo.addEventListener('click', () => {
        els.loginUsername.value = 'student01';
        els.loginPassword.value = '123456';
        FormValidator.setFieldError(els.loginUsername, els.loginUsernameError, '');
        FormValidator.setFieldError(els.loginPassword, els.loginPasswordError, '');
        els.loginFormError.hidden = true;
      });
    }

    // Navigation buttons
    document.querySelectorAll('[data-nav]').forEach((btn) => {
      btn.addEventListener('click', () => {
        navigateTo(btn.getAttribute('data-nav'));
      });
    });

    if (els.btnOpenProfile) {
      els.btnOpenProfile.addEventListener('click', () => navigateTo('profile'));
    }

    // Logout (ยังไม่เปิดใช้ Authentication ในสัปดาห์นี้)
    if (els.btnLogout) {
      els.btnLogout.addEventListener('click', () => {
        showToast('ยังไม่เปิดใช้งานระบบเข้าสู่ระบบ/ออกจากระบบในสัปดาห์นี้');
      });
    }

    // Add Task buttons
    els.btnDashAdd.addEventListener('click', () => openTaskForm(null));
    els.btnListAdd.addEventListener('click', () => openTaskForm(null));

    // Search & Filters
    els.taskSearchInput.addEventListener('input', (e) => {
      state.filters.search = e.target.value;
      renderTaskList();
    });

    els.statusChips.forEach((chip) => {
      chip.addEventListener('click', () => {
        els.statusChips.forEach((c) => c.classList.remove('active'));
        chip.classList.add('active');
        state.filters.status = chip.dataset.statusFilter;
        renderTaskList();
      });
    });

    els.dateRangeSelect.addEventListener('change', (e) => {
      state.filters.dateRange = e.target.value;
      els.dateCustomInput.hidden = e.target.value !== 'custom';
      if (e.target.value === 'custom' && !els.dateCustomInput.value) {
        els.dateCustomInput.value = getTodayIso();
        state.filters.customDate = els.dateCustomInput.value;
      }
      renderTaskList();
    });

    els.dateCustomInput.addEventListener('change', (e) => {
      state.filters.customDate = e.target.value;
      renderTaskList();
    });

    // Priority Selector
    els.priorityBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        setPrioritySelection(btn.dataset.priority);
      });
    });

    // Task Form Submit (Add / Edit)
    els.taskForm.addEventListener('submit', (e) => {
      const title = els.taskTitleInput.value.trim();
      const dueDate = els.taskDueDateInput.value;

      const validation = FormValidator.validateTaskFields(title, dueDate);
      FormValidator.setFieldError(els.taskTitleInput, els.taskTitleError, validation.errors.title);
      FormValidator.setFieldError(els.taskDueDateInput, els.taskDueDateError, validation.errors.dueDate);

      if (!validation.isValid) {
        e.preventDefault();
        return;
      }

      // เมื่อข้อมูลฝั่ง Client ผ่านการตรวจสอบแล้ว ปล่อยให้ฟอร์มส่งข้อมูลแบบ POST ไปยัง process-task.php
    });

    const cancelForm = () => {
      navigateTo(state.editingTaskId ? 'task-detail' : (state.previousView || 'dashboard'));
    };
    els.btnTaskCancel.addEventListener('click', cancelForm);
    els.btnFormBack.addEventListener('click', cancelForm);

    // Task Detail Actions
    els.btnDetailBack.addEventListener('click', () => {
      navigateTo(state.previousView === 'notifications' ? 'notifications' : 'tasks');
    });

    els.detailStatusSelect.addEventListener('change', (e) => {
      const task = state.tasks.find((t) => t.id === state.selectedTaskId);
      if (!task) return;
      e.target.value = task.status;
      showToast('ยังไม่เปิดใช้งานการแก้ไขสถานะงาน (UPDATE) ในสัปดาห์นี้');
    });

    els.btnDetailEdit.addEventListener('click', () => {
      showToast('ยังไม่เปิดใช้งานการแก้ไขงาน (UPDATE) ในสัปดาห์นี้');
    });

    // Delete Action (ยังไม่เปิดใช้ DELETE ในสัปดาห์นี้)
    els.btnDetailDelete.addEventListener('click', () => {
      showToast('ยังไม่เปิดใช้งานการลบงาน (DELETE) ในสัปดาห์นี้');
    });
  }

  /* =========================================================
     Initialize App
     ========================================================= */
  bindEvents();
  navigateTo(state.currentView);
  if (initialData.saved) {
    showToast('บันทึกงานใหม่ลงฐานข้อมูลเรียบร้อยแล้ว');
    if (window.history && window.history.replaceState) {
      const url = new URL(window.location.href);
      url.searchParams.delete('saved');
      window.history.replaceState({}, '', url.toString());
    }
  }
})();
