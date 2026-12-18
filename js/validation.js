/**
 * ระบบตรวจสอบความถูกต้องของแบบฟอร์ม (Form Validation)
 */
(function (global) {
  function setFieldError(inputEl, errorEl, message) {
    if (!inputEl || !errorEl) return;
    if (message) {
      inputEl.classList.add('input-invalid');
      inputEl.setAttribute('aria-invalid', 'true');
      errorEl.textContent = message;
    } else {
      inputEl.classList.remove('input-invalid');
      inputEl.removeAttribute('aria-invalid');
      errorEl.textContent = '';
    }
  }

  function validateLoginFields(username, password) {
    const errors = {};
    if (!username || !username.trim()) {
      errors.username = 'กรุณากรอกบัญชีผู้ใช้';
    }
    if (!password || !password.trim()) {
      errors.password = 'กรุณากรอกรหัสผ่าน';
    } else if (password.trim().length < 4) {
      errors.password = 'รหัสผ่านต้องมีอย่างน้อย 4 ตัวอักษร';
    }
    return {
      isValid: Object.keys(errors).length === 0,
      errors
    };
  }

  function validateTaskFields(title, dueDate) {
    const errors = {};
    const cleanTitle = (title || '').trim();
    if (!cleanTitle) {
      errors.title = 'กรุณากรอกชื่องาน';
    } else if (cleanTitle.length > 120) {
      errors.title = 'ชื่องานต้องไม่เกิน 120 ตัวอักษร';
    }

    if (!dueDate) {
      errors.dueDate = 'กรุณาเลือกวันครบกำหนด';
    } else if (Number.isNaN(Date.parse(dueDate))) {
      errors.dueDate = 'รูปแบบวันที่ไม่ถูกต้อง';
    }

    return {
      isValid: Object.keys(errors).length === 0,
      errors
    };
  }

  global.FormValidator = {
    setFieldError,
    validateLoginFields,
    validateTaskFields
  };
})(window);
