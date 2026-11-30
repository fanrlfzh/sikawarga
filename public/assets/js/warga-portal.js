/**
 * SIKAWARGA - Warga Portal JavaScript
 * 4-Step Wizard, 3D Bank Card Tilt, Copy Pop, Staggered Search, Pastel Confetti
 */

document.addEventListener('DOMContentLoaded', () => {
  // --- 1. STATE & ELEMENTS ---
  let currentStep = 1;
  const totalSteps = 4;

  const form = document.getElementById('iuranForm');
  const inputIdWarga = document.getElementById('id_warga');
  const inputBulan = document.getElementById('bulan_iuran');
  const inputTahun = document.getElementById('tahun_iuran');
  const inputMetode = document.getElementById('metode_pembayaran');
  const inputFile = document.getElementById('bukti_pembayaran');

  const progressFill = document.getElementById('progressFill');
  const stepDots = document.querySelectorAll('.step-dot-item');
  const stepSlides = document.querySelectorAll('.step-slide');
  const wizardCard = document.getElementById('stepWizardCard');

  // Rekening Bank Data
  const rekeningData = {
    DANA: {
      title: 'DANA Kas RT 10',
      numberDisplay: '0812 9876 5432',
      numberClean: '081298765432',
      holder: 'Kas RT 10 Mega Regency',
      sub: 'Aplikasi Dompet Digital DANA'
    },
    Bank: {
      title: 'Bank Mandiri Kas RT 10',
      numberDisplay: '1560 0192 8374 1',
      numberClean: '1560019283741',
      holder: 'Siti Aminah (Bendahara RT)',
      sub: 'Transfer Rekening Bank Mandiri'
    }
  };

  // --- 2. WIZARD STEP NAVIGATION ---
  window.goToStep = function (stepNumber) {
    if (stepNumber < 1 || stepNumber > totalSteps) return;

    // Validasi saat maju ke langkah berikutnya
    if (stepNumber > currentStep) {
      if (currentStep === 1 && (!inputIdWarga.value || inputIdWarga.value === '0')) {
        triggerShake(document.getElementById('step1Container'));
        return;
      }
      if (currentStep === 2 && !inputBulan.value) {
        triggerShake(document.getElementById('step2Container'));
        return;
      }
    }

    currentStep = stepNumber;

    // Update Progress Bar
    const progressPercents = [25, 50, 75, 100];
    if (progressFill) {
      progressFill.style.width = progressPercents[currentStep - 1] + '%';
    }

    // Update Step Dots
    stepDots.forEach((dot, idx) => {
      const stepIdx = idx + 1;
      dot.classList.remove('active', 'completed');
      if (stepIdx === currentStep) {
        dot.classList.add('active');
      } else if (stepIdx < currentStep) {
        dot.classList.add('completed');
      }
    });

    // Update Step Slides
    stepSlides.forEach((slide) => {
      slide.classList.remove('active');
      if (parseInt(slide.getAttribute('data-step')) === currentStep) {
        slide.classList.add('active');
      }
    });

    // Jika masuk ke Langkah 3, update kartu rekening
    if (currentStep === 3) {
      updateBankCardUI();
    }

    // Jika masuk ke Langkah 4, update ringkasan
    if (currentStep === 4) {
      updateSummaryRecap();
    }

    // Scroll halus ke kartu langkah bila di layar kecil
    if (window.innerWidth < 768 && wizardCard) {
      wizardCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  };

  function triggerShake(element) {
    if (!element) element = wizardCard;
    element.classList.remove('shake-animation');
    void element.offsetWidth; // Force reflow
    element.classList.add('shake-animation');
    setTimeout(() => {
      element.classList.remove('shake-animation');
    }, 450);
  }

  // --- 3. STEP 1: PENCARIAN & PEMILIHAN WARGA ---
  const searchInput = document.getElementById('wargaSearch');
  const wargaCards = document.querySelectorAll('.warga-item-card');
  const btnNextStep1 = document.getElementById('btnNextStep1');

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      const query = searchInput.value.toLowerCase().trim();
      let matchedCount = 0;

      wargaCards.forEach((card) => {
        const nama = card.getAttribute('data-nama').toLowerCase();
        const alamat = card.getAttribute('data-alamat').toLowerCase();

        if (nama.includes(query) || alamat.includes(query)) {
          card.style.display = 'flex';
          // Stagger animation delay
          card.style.animationDelay = (matchedCount * 40) + 'ms';
          matchedCount++;
        } else {
          card.style.display = 'none';
        }
      });
    });
  }

  wargaCards.forEach((card) => {
    card.addEventListener('click', () => {
      wargaCards.forEach((c) => c.classList.remove('selected'));
      card.classList.add('selected');

      const id = card.getAttribute('data-id');
      const nama = card.getAttribute('data-nama');
      const alamat = card.getAttribute('data-alamat');

      inputIdWarga.value = id;
      inputIdWarga.setAttribute('data-nama', nama);
      inputIdWarga.setAttribute('data-alamat', alamat);

      if (btnNextStep1) {
        btnNextStep1.removeAttribute('disabled');
      }

      // Berpindah halus ke langkah 2 setelah jeda mikro
      setTimeout(() => {
        goToStep(2);
      }, 200);
    });
  });

  // --- 4. STEP 2: BULAN & METODE PEMBAYARAN ---
  const monthBtns = document.querySelectorAll('.month-chip-btn');
  const methodCards = document.querySelectorAll('.method-card-btn');

  monthBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      monthBtns.forEach((b) => b.classList.remove('selected'));
      btn.classList.add('selected');

      const bulan = btn.getAttribute('data-bulan');
      const namaBulan = btn.getAttribute('data-nama-bulan');
      inputBulan.value = bulan;
      inputBulan.setAttribute('data-nama-bulan', namaBulan);
    });
  });

  methodCards.forEach((card) => {
    card.addEventListener('click', () => {
      methodCards.forEach((c) => c.classList.remove('selected'));
      card.classList.add('selected');

      const metode = card.getAttribute('data-metode');
      inputMetode.value = metode;
    });
  });

  // --- 5. STEP 3: KARTU BANK 3D TILT & COPY REKENING ---
  const bankCard = document.getElementById('bankCardSurface');
  const cardTypeEl = document.getElementById('cardTypeBadge');
  const cardNumberEl = document.getElementById('cardNumberDisplay');
  const cardHolderEl = document.getElementById('cardHolderName');
  const btnCopyAccount = document.getElementById('btnCopyAccount');

  function updateBankCardUI() {
    const curMetode = inputMetode.value || 'DANA';
    const data = rekeningData[curMetode] || rekeningData.DANA;

    if (cardTypeEl) cardTypeEl.textContent = data.title;
    if (cardNumberEl) cardNumberEl.textContent = data.numberDisplay;
    if (cardHolderEl) cardHolderEl.textContent = data.holder;
  }

  // Efek Miring 3D Tipis Mengikuti Kursor (Maks 6 Derajat)
  if (bankCard) {
    bankCard.addEventListener('mousemove', (e) => {
      const rect = bankCard.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;

      const centerX = rect.width / 2;
      const centerY = rect.height / 2;

      const rotateX = ((y - centerY) / centerY) * -6; // maks 6 derajat
      const rotateY = ((x - centerX) / centerX) * 6;  // maks 6 derajat

      bankCard.style.transform = `perspective(800px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg)`;
    });

    bankCard.addEventListener('mouseleave', () => {
      bankCard.style.transform = 'perspective(800px) rotateX(0deg) rotateY(0deg)';
    });
  }

  // Tombol Salin Nomor Rekening
  if (btnCopyAccount) {
    btnCopyAccount.addEventListener('click', () => {
      const curMetode = inputMetode.value || 'DANA';
      const cleanNum = (rekeningData[curMetode] || rekeningData.DANA).numberClean;

      navigator.clipboard.writeText(cleanNum).then(() => {
        btnCopyAccount.classList.add('copied');
        btnCopyAccount.innerHTML = `
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          <span>Nomor Tersalin!</span>
        `;

        setTimeout(() => {
          btnCopyAccount.classList.remove('copied');
          btnCopyAccount.innerHTML = `
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            <span>Salin Nomor Rekening</span>
          `;
        }, 2500);
      }).catch(() => {
        prompt('Silakan salin nomor rekening:', cleanNum);
      });
    });
  }

  // --- 6. STEP 4: UPLOAD BUKTI & RINGKASAN RECAP ---
  const dropzone = document.getElementById('uploadDropzone');
  const fileBanner = document.getElementById('fileChosenBanner');
  const fileNameText = document.getElementById('fileNameText');

  if (dropzone && inputFile) {
    dropzone.addEventListener('click', () => inputFile.click());

    inputFile.addEventListener('change', () => {
      if (inputFile.files && inputFile.files.length > 0) {
        showFileDetails(inputFile.files[0]);
      }
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
      dropzone.addEventListener(eventName, (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
      });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
      dropzone.addEventListener(eventName, (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
      });
    });

    dropzone.addEventListener('drop', (e) => {
      if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        inputFile.files = e.dataTransfer.files;
        showFileDetails(e.dataTransfer.files[0]);
      }
    });
  }

  function showFileDetails(file) {
    if (fileBanner && fileNameText) {
      const sizeKB = (file.size / 1024).toFixed(0);
      fileNameText.textContent = `${file.name} (${sizeKB} KB)`;
      fileBanner.style.display = 'flex';
    }
  }

  function updateSummaryRecap() {
    const recapNama = document.getElementById('recapNamaWarga');
    const recapPeriode = document.getElementById('recapPeriode');
    const recapMetode = document.getElementById('recapMetode');

    const nama = inputIdWarga.getAttribute('data-nama') || 'Warga Blok C';
    const alamat = inputIdWarga.getAttribute('data-alamat') || '';
    const namaBulan = inputBulan.getAttribute('data-nama-bulan') || 'Bulan Terpilih';
    const tahun = inputTahun ? inputTahun.value : '2026';
    const metode = inputMetode.value || 'DANA';

    if (recapNama) recapNama.textContent = `${nama} (${alamat})`;
    if (recapPeriode) recapPeriode.textContent = `${namaBulan} ${tahun}`;
    if (recapMetode) recapMetode.textContent = metode === 'Bank' ? 'Transfer Bank Mandiri' : 'DANA Kas RT';
  }

  // --- 7. SUBMIT FORM VALIDATION ---
  if (form) {
    form.addEventListener('submit', (e) => {
      if (!inputFile.files || inputFile.files.length === 0) {
        e.preventDefault();
        triggerShake(dropzone);
        alert('Mohon lampirkan foto struk atau bukti transfer terlebih dahulu.');
      }
    });
  }

  // --- 8. ANIMASI KONFETI PASTEL PADA LAYAR SUKSES ---
  const successBox = document.getElementById('successScreenBox');
  if (successBox) {
    launchPastelConfetti(successBox);
  }

  function launchPastelConfetti(container) {
    const confettiColors = ['#6C8EEF', '#8FA9F3', '#F8B49A', '#FCE9B8', '#EAF0FF', '#B8E4E1'];
    const canvasWrap = document.createElement('div');
    canvasWrap.className = 'confetti-canvas-container';
    container.appendChild(canvasWrap);

    for (let i = 0; i < 40; i++) {
      const piece = document.createElement('div');
      piece.className = 'confetti-piece';

      const color = confettiColors[Math.floor(Math.random() * confettiColors.length)];
      const left = Math.random() * 100; // 0% to 100%
      const size = Math.random() * 6 + 6; // 6px to 12px
      const delay = Math.random() * 0.8; // 0 to 0.8s
      const duration = Math.random() * 1 + 1.8; // 1.8s to 2.8s

      piece.style.backgroundColor = color;
      piece.style.left = left + '%';
      piece.style.width = size + 'px';
      piece.style.height = (size * 0.8) + 'px';
      piece.style.animationDelay = delay + 's';
      piece.style.animationDuration = duration + 's';

      canvasWrap.appendChild(piece);
    }

    // Bersihkan elemen konfeti setelah 3 detik
    setTimeout(() => {
      canvasWrap.remove();
    }, 3200);
  }
});
