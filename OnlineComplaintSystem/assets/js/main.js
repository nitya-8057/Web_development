/**
 * =====================================================================
 * Online Complaint Management System (ResolveNow)
 * JavaScript Interactivity & Client-Side Validation Engine
 * =====================================================================
 */

document.addEventListener('DOMContentLoaded', () => {
  initMobileNav();
  initPasswordToggles();
  initPasswordStrength();
  initPasswordMatching();
  initFileDropzone();
  initAutoDismissAlerts();
});

function initMobileNav() {
  const toggleBtn = document.getElementById('navToggleBtn');
  const navLinks = document.getElementById('navLinks');
  if (toggleBtn && navLinks) {
    toggleBtn.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });
  }
}

function initPasswordToggles() {
  const btns = document.querySelectorAll('.toggle-password-btn');
  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (input) {
        if (input.type === 'password') {
          input.type = 'text';
          btn.innerHTML = '👁️‍🗨️';
        } else {
          input.type = 'password';
          btn.innerHTML = '👁️';
        }
      }
    });
  });
}

function initPasswordStrength() {
  const pw = document.getElementById('password');
  const fill = document.getElementById('pwStrengthFill');
  const text = document.getElementById('pwStrengthText');
  if (!pw || !fill || !text) return;

  pw.addEventListener('input', () => {
    const val = pw.value;
    let score = 0;
    if (val.length >= 8) score += 25;
    if (/[A-Z]/.test(val)) score += 25;
    if (/[0-9]/.test(val)) score += 25;
    if (/[^A-Za-z0-9]/.test(val)) score += 25;

    fill.style.width = score + '%';
    if (score === 0) {
      fill.style.backgroundColor = 'transparent';
      text.textContent = '';
    } else if (score <= 25) {
      fill.style.backgroundColor = '#ef4444';
      text.textContent = 'Weak password';
      text.style.color = '#ef4444';
    } else if (score <= 50) {
      fill.style.backgroundColor = '#f59e0b';
      text.textContent = 'Moderate';
      text.style.color = '#f59e0b';
    } else if (score <= 75) {
      fill.style.backgroundColor = '#3b82f6';
      text.textContent = 'Good';
      text.style.color = '#3b82f6';
    } else {
      fill.style.backgroundColor = '#10b981';
      text.textContent = 'Strong password';
      text.style.color = '#10b981';
    }
  });
}

function initPasswordMatching() {
  const pw = document.getElementById('password');
  const confirmPw = document.getElementById('confirm_password');
  const msg = document.getElementById('pwMatchMsg');
  if (!pw || !confirmPw || !msg) return;

  function verify() {
    if (!confirmPw.value) {
      msg.textContent = '';
      return;
    }
    if (pw.value === confirmPw.value) {
      msg.textContent = '✓ Passwords match';
      msg.style.color = '#10b981';
    } else {
      msg.textContent = '✗ Passwords do not match';
      msg.style.color = '#ef4444';
    }
  }

  pw.addEventListener('input', verify);
  confirmPw.addEventListener('input', verify);
}

function initFileDropzone() {
  const dropzone = document.getElementById('fileDropzone');
  const fileInput = document.getElementById('complaint_file');
  const fileInfo = document.getElementById('fileSelectedInfo');
  if (!dropzone || !fileInput) return;

  ['dragenter', 'dragover'].forEach(name => {
    dropzone.addEventListener(name, (e) => {
      e.preventDefault();
      dropzone.classList.add('dragover');
    });
  });

  ['dragleave', 'drop'].forEach(name => {
    dropzone.addEventListener(name, (e) => {
      e.preventDefault();
      dropzone.classList.remove('dragover');
    });
  });

  dropzone.addEventListener('drop', (e) => {
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      fileInput.files = e.dataTransfer.files;
      renderFileInfo();
    }
  });

  fileInput.addEventListener('change', renderFileInfo);

  function renderFileInfo() {
    if (fileInput.files && fileInput.files[0]) {
      const file = fileInput.files[0];
      const ext = file.name.split('.').pop().toLowerCase();
      const valid = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];

      if (!valid.includes(ext)) {
        alert('Invalid file format. Please upload PDF, JPG, PNG, or DOC documents.');
        fileInput.value = '';
        if (fileInfo) fileInfo.innerHTML = '';
        return;
      }

      if (file.size > 5 * 1024 * 1024) {
        alert('File size exceeds the 5 MB limit.');
        fileInput.value = '';
        if (fileInfo) fileInfo.innerHTML = '';
        return;
      }

      const sizeMb = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
      if (fileInfo) {
        fileInfo.innerHTML = `
          <div style="margin-top: 10px; padding: 10px; background: #ecfdf5; border-radius: 6px; color: #065f46; font-size: 0.9rem;">
            📎 <strong>Evidence Attachment:</strong> ${file.name} (${sizeMb})
          </div>
        `;
      }
    }
  }
}

function initAutoDismissAlerts() {
  const alerts = document.querySelectorAll('.alert');
  alerts.forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.4s ease';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 400);
    }, 6000);
  });
}

function confirmAction(message) {
  return confirm(message || 'Are you sure you want to perform this action?');
}
