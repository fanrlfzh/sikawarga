/**
 * SIKAWARGA - Main JavaScript
 * Interaktivitas Bersih & Sederhana (Drawer, Modal, Pilihan Metode Bayar, File Upload)
 */

document.addEventListener('DOMContentLoaded', () => {
  // --- 1. SIDEBAR & MOBILE DRAWER ---
  const btnHamburger = document.getElementById('btnHamburger');
  const adminSidebar = document.getElementById('adminSidebar');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');
  const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

  function openSidebar() {
    if (adminSidebar) adminSidebar.classList.add('is-open');
    if (sidebarBackdrop) sidebarBackdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (adminSidebar) adminSidebar.classList.remove('is-open');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('is-open');
    document.body.style.overflow = '';
  }

  if (btnHamburger) btnHamburger.addEventListener('click', openSidebar);
  if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);
  if (sidebarCloseBtn) sidebarCloseBtn.addEventListener('click', closeSidebar);

  // --- 2. MODAL KONFIRMASI ---
  function openModal(modalId) {
    const modal = document.querySelector(modalId);
    if (modal) {
      modal.classList.add('is-active');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeModal(modalElement) {
    if (modalElement) {
      modalElement.classList.remove('is-active');
      document.body.style.overflow = '';
    }
  }

  document.querySelectorAll('[data-modal-target]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const target = btn.getAttribute('data-modal-target');
      openModal(target);
    });
  });

  document.querySelectorAll('[data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const modal = btn.closest('.modal-backdrop');
      closeModal(modal);
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) {
        closeModal(backdrop);
      }
    });
  });

  // Tombol Escape keyboard
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const activeModal = document.querySelector('.modal-backdrop.is-active');
      if (activeModal) closeModal(activeModal);
      closeSidebar();
    }
  });

  // --- 3. PILIHAN DUA TOMBOL METODE PEMBAYARAN (DANA / BANK) ---
  const paymentToggleBtns = document.querySelectorAll('.payment-toggle-btn');
  const infoDana = document.getElementById('rekeningDanaInfo');
  const infoBank = document.getElementById('rekeningBankInfo');
  const inputMetodeHidden = document.getElementById('selectedMetode');

  if (paymentToggleBtns.length > 0) {
    paymentToggleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        paymentToggleBtns.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');

        const metode = btn.getAttribute('data-metode');
        if (inputMetodeHidden) {
          inputMetodeHidden.value = metode;
        }

        if (metode === 'DANA') {
          if (infoDana) infoDana.style.display = 'block';
          if (infoBank) infoBank.style.display = 'none';
        } else {
          if (infoDana) infoDana.style.display = 'none';
          if (infoBank) infoBank.style.display = 'block';
        }
      });
    });
  }

  // --- 4. UNGGAH BUKTI FILE ---
  document.querySelectorAll('.file-upload-box').forEach((box) => {
    const fileInput = box.querySelector('input[type="file"]');
    const labelText = box.querySelector('.file-text-indicator');

    if (fileInput) {
      box.addEventListener('click', () => fileInput.click());

      fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files.length > 0) {
          const f = fileInput.files[0];
          if (labelText) {
            labelText.textContent = `Berkas dipilih: ${f.name} (${(f.size / 1024).toFixed(0)} KB)`;
            labelText.style.color = 'var(--color-primary)';
            labelText.style.fontWeight = '600';
          }
        }
      });
    }
  });

  // --- 5. TUTUP ALERT ---
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const alert = btn.closest('.alert');
      if (alert) alert.remove();
    });
  });
});
