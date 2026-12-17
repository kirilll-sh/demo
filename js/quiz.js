(() => {
  const form = document.getElementById('kitchenQuiz');
  if (!form) return;

  const STORAGE_KEY = 'monolit_kitchen_config_v1';

  const PRICING = {
    basePerMeter: 44000,
    islandPerMeter: 54000,
    cornerModuleFee: 12000,
    heightCoeff: {
      standard: 1.0,
      ceiling: 1.18,
    },
    facadeCoeff: {
      mdf: 1.0,
      fenix: 1.14,
      veneer: 1.28,
      consult: 1.07,
    },
    countertopCoeff: {
      hpl: 1.0,
      compact: 1.16,
      acrylic: 1.26,
      quartz: 1.42,
    },
    hardwareCoeff: {
      standard: 1.0,
      blum: 1.15,
      gola: 1.22,
    },
    extras: {
      led: 14000,
      tall: 28000,
      cornerMech: 24000,
      appliances: 12000,
    },
    spread: 0.075,
    installmentMonths: 6,
  };

  const LABELS = {
    layout: {
      straight: 'Прямая',
      corner: 'Угловая',
      u: 'П-образная',
      island: 'С островом',
    },
    height: {
      standard: 'Стандарт',
      ceiling: 'В потолок',
    },
    facade: {
      mdf: 'МДФ эмаль',
      fenix: 'Пластик Fenix / HPL',
      veneer: 'Шпон / массив дуба',
      consult: 'Эмаль или Fenix (2 сметы)',
    },
    countertop: {
      hpl: 'Пластик HPL 38 мм',
      compact: 'Компакт-плита 12 мм',
      acrylic: 'Акриловый камень',
      quartz: 'Кварцевый агломерат',
    },
    hardware: {
      standard: 'Базовая с доводчиками',
      blum: 'Blum / Hettich',
      gola: 'Профиль Gola + Blum',
    },
    extras: {
      led: 'LED-подсветка',
      tall: 'Пенал под технику',
      cornerMech: 'Волшебный уголок',
      appliances: 'Монтаж техники',
    },
    timeline: {
      soon: 'В ближайший месяц',
      rough: 'Через 1-3 месяца, сейчас идёт ремонт',
      estimate: 'Пока прицениваюсь',
    },
  };

  const steps = Array.from(form.querySelectorAll('.quiz-box__step'));
  const stepPills = Array.from(document.querySelectorAll('.quiz-box__step-pill'));
  const totalSteps = steps.length;
  const counterEl = document.getElementById('quizCounter');
  const progressEl = document.getElementById('quizProgress');
  const trackEl = document.getElementById('quizTrack');
  const prevBtn = document.getElementById('quizPrev');
  const nextBtn = document.getElementById('quizNext');
  const controlsEl = document.getElementById('quizControls');

  const wallGroups = {
    A: form.querySelector('[data-wall-group="A"]'),
    B: form.querySelector('[data-wall-group="B"]'),
    C: form.querySelector('[data-wall-group="C"]'),
    island: form.querySelector('[data-wall-group="island"]'),
  };
  const wallALabel = document.getElementById('wallALabel');
  const ranges = {
    wallA: document.getElementById('wallARange'),
    wallB: document.getElementById('wallBRange'),
    wallC: document.getElementById('wallCRange'),
    islandLen: document.getElementById('islandRange'),
  };
  const outputs = {
    wallA: document.getElementById('wallAOutput'),
    wallB: document.getElementById('wallBOutput'),
    wallC: document.getElementById('wallCOutput'),
    islandLen: document.getElementById('islandOutput'),
  };
  const cornerExtraCard = form.querySelector('[data-extra-corner]');

  const blueprintEl = document.getElementById('quizBlueprint');
  const specEls = {
    layout: document.getElementById('specLayout'),
    size: document.getElementById('specSize'),
    facade: document.getElementById('specFacade'),
    countertop: document.getElementById('specCountertop'),
    hardware: document.getElementById('specHardware'),
    extras: document.getElementById('specExtras'),
  };
  const tipTextEl = document.getElementById('quizTipText');
  const priceRangeEl = document.getElementById('quizPriceRange');
  const installmentEl = document.getElementById('quizInstallment');
  const mobilePriceEl = document.getElementById('quizMobilePrice');
  const bdBaseEl = document.getElementById('bdBase');
  const bdMaterialsEl = document.getElementById('bdMaterials');
  const bdExtrasEl = document.getElementById('bdExtras');
  const shareBtn = document.getElementById('quizShareBtn');

  const nameInput = document.getElementById('quizName');
  const phoneInput = document.getElementById('quizPhone');
  const honeypotInput = form.querySelector('input[name="website"]');
  const errorEl = document.getElementById('quizError');
  const successEl = document.getElementById('quizSuccess');
  const orderNumberEl = document.getElementById('quizOrderNumber');
  const summaryEl = document.getElementById('quizSummary');
  const finalSpecEl = document.getElementById('quizFinalSpec');
  const copyBtn = document.getElementById('quizCopyBtn');
  const printBtn = document.getElementById('quizPrintBtn');
  const resetBtn = document.getElementById('quizReset');

  let currentStep = 1;
  let isSubmitting = false;
  let lastOrderCode = '';

  const utmKeys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
  const urlParams = new URLSearchParams(window.location.search);
  utmKeys.forEach((key) => {
    const val = urlParams.get(key);
    if (val) sessionStorage.setItem(key, val);
  });

  function getUtmParams() {
    const utm = {};
    utmKeys.forEach((key) => {
      const saved = sessionStorage.getItem(key);
      if (saved) utm[key] = saved;
    });
    return utm;
  }

  function formatRub(num) {
    return `${Math.round(num).toLocaleString('ru-RU')} ₽`;
  }

  function roundTo5k(num) {
    return Math.round(num / 5000) * 5000;
  }

  function formatPhone(raw) {
    let digits = raw.replace(/\D/g, '');
    if (!digits) return '';
    if (digits[0] === '8') digits = '7' + digits.slice(1);
    if (digits[0] !== '7') digits = '7' + digits;
    digits = digits.slice(0, 11);

    let formatted = '+7';
    if (digits.length > 1) formatted += ` (${digits.slice(1, 4)}`;
    if (digits.length > 4) formatted += `) ${digits.slice(4, 7)}`;
    if (digits.length > 7) formatted += `-${digits.slice(7, 9)}`;
    if (digits.length > 9) formatted += `-${digits.slice(9, 11)}`;
    return formatted;
  }

  function countDigitsBefore(str, pos) {
    let count = 0;
    for (let i = 0; i < Math.min(pos, str.length); i++) {
      if (str[i] >= '0' && str[i] <= '9') count++;
    }
    return count;
  }

  function caretPosForDigitCount(formatted, digitCount) {
    if (digitCount <= 0) return 0;
    let seen = 0;
    for (let i = 0; i < formatted.length; i++) {
      if (formatted[i] >= '0' && formatted[i] <= '9') {
        seen++;
        if (seen === digitCount) return i + 1;
      }
    }
    return formatted.length;
  }

  function attachPhoneMask(input, onFormatted) {
    if (!input) return;

    input.addEventListener('keydown', (e) => {
      if (e.key !== 'Backspace' && e.key !== 'Delete') return;
      const start = input.selectionStart;
      const end = input.selectionEnd;
      if (start === null || end === null || start !== end) return;

      if (e.key === 'Backspace' && start > 0 && !/\d/.test(input.value[start - 1])) {
        e.preventDefault();
        const digitsBefore = countDigitsBefore(input.value, start);
        const allDigits = input.value.replace(/\D/g, '');
        if (allDigits.length <= 1) {
          input.value = '';
          onFormatted?.();
          return;
        }
        if (digitsBefore <= 1) {
          const pos = caretPosForDigitCount(input.value, 1);
          input.setSelectionRange(pos, pos);
          return;
        }
        const nextDigits = allDigits.slice(0, digitsBefore - 1) + allDigits.slice(digitsBefore);
        const nextFormatted = formatPhone(nextDigits);
        input.value = nextFormatted;
        const nextPos = caretPosForDigitCount(nextFormatted, digitsBefore - 1);
        input.setSelectionRange(nextPos, nextPos);
        onFormatted?.();
      } else if (e.key === 'Delete' && start < input.value.length && !/\d/.test(input.value[start])) {
        const digitsBefore = countDigitsBefore(input.value, start);
        const allDigits = input.value.replace(/\D/g, '');
        if (digitsBefore < allDigits.length) {
          e.preventDefault();
          const nextDigits = allDigits.slice(0, digitsBefore) + allDigits.slice(digitsBefore + 1);
          const nextFormatted = formatPhone(nextDigits);
          input.value = nextFormatted;
          const nextPos = caretPosForDigitCount(nextFormatted, digitsBefore);
          input.setSelectionRange(nextPos, nextPos);
          onFormatted?.();
        }
      }
    });

    input.addEventListener('input', () => {
      const raw = input.value;
      const sel = input.selectionStart ?? raw.length;
      const digitsBefore = countDigitsBefore(raw, sel);
      const rawDigits = raw.replace(/\D/g, '');
      const addedPrefix = rawDigits.length > 0 && rawDigits[0] !== '7' && rawDigits[0] !== '8';
      const formatted = formatPhone(raw);
      input.value = formatted;

      if (document.activeElement === input) {
        const targetDigits = addedPrefix ? digitsBefore + 1 : digitsBefore;
        const pos = caretPosForDigitCount(formatted, targetDigits);
        input.setSelectionRange(pos, pos);
      }
      onFormatted?.();
    });
  }

  async function postLead(payload) {
    const response = await fetch('api/create_lead.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await response.json();
    if (!response.ok || !result.ok) {
      throw new Error(result.error || 'Server error');
    }
    return result;
  }

  function getState() {
    const layout = form.querySelector('input[name="layout"]:checked')?.value || 'straight';
    const wallA = Number(ranges.wallA.value);
    const wallB = Number(ranges.wallB.value);
    const wallC = Number(ranges.wallC.value);
    const islandLen = Number(ranges.islandLen.value);
    const height = form.querySelector('input[name="height"]:checked')?.value || 'standard';
    const facade = form.querySelector('input[name="facade"]:checked')?.value || 'mdf';
    const countertop = form.querySelector('input[name="countertop"]:checked')?.value || 'hpl';
    const hardware = form.querySelector('input[name="hardware"]:checked')?.value || 'standard';
    const timeline = form.querySelector('input[name="timeline"]:checked')?.value || 'soon';
    const channel = form.querySelector('input[name="channel"]:checked')?.value || 'Telegram';
    const extras = Array.from(form.querySelectorAll('input[name="extras"]:checked')).map((el) => el.value);

    return {
      layout,
      wallA,
      wallB,
      wallC,
      islandLen,
      height,
      facade,
      countertop,
      hardware,
      extras,
      timeline,
      channel,
      name: nameInput.value.trim(),
      phone: phoneInput.value.trim(),
    };
  }

  function applyConfigToForm(cfg, { clamp = false } = {}) {
    if (!cfg || typeof cfg !== 'object') return;

    if (cfg.layout) {
      const el = form.querySelector(`input[name="layout"][value="${CSS.escape(cfg.layout)}"]`);
      if (el && !el.disabled) el.checked = true;
    }

    ['wallA', 'wallB', 'wallC', 'islandLen'].forEach((k) => {
      if (cfg[k] === undefined || cfg[k] === null || cfg[k] === '' || !ranges[k]) return;
      const num = Number(cfg[k]);
      if (Number.isNaN(num)) return;
      const val = clamp
        ? Math.min(Number(ranges[k].max), Math.max(Number(ranges[k].min), num))
        : num;
      ranges[k].value = String(val);
    });

    ['height', 'facade', 'countertop', 'hardware', 'timeline', 'channel'].forEach((field) => {
      if (cfg[field]) {
        const el = form.querySelector(`input[name="${field}"][value="${CSS.escape(cfg[field])}"]`);
        if (el && !el.disabled) el.checked = true;
      }
    });

    if (Array.isArray(cfg.extras)) {
      form.querySelectorAll('input[name="extras"]').forEach((cb) => {
        cb.checked = !cb.disabled && cfg.extras.includes(cb.value);
      });
    }
  }

  function syncBranching(layout) {
    wallGroups.A.hidden = false;
    wallGroups.B.hidden = layout !== 'corner' && layout !== 'u';
    wallGroups.C.hidden = layout !== 'u';
    wallGroups.island.hidden = layout !== 'island';

    if (layout === 'straight') {
      wallALabel.textContent = 'Длина гарнитура (A)';
    } else if (layout === 'corner') {
      wallALabel.textContent = 'Основная стена (A)';
    } else if (layout === 'u') {
      wallALabel.textContent = 'Левая стена (A)';
    } else if (layout === 'island') {
      wallALabel.textContent = 'Основная линия у стены (A)';
    }

    const hasCorner = layout === 'corner' || layout === 'u';
    if (cornerExtraCard && !cornerExtraCard.dataset.disabledByAdmin) {
      cornerExtraCard.hidden = !hasCorner;
      if (!hasCorner) {
        const cornerCheckbox = cornerExtraCard.querySelector('input');
        if (cornerCheckbox) cornerCheckbox.checked = false;
      }
    }

    outputs.wallA.textContent = `${Number(ranges.wallA.value).toFixed(1)} м`;
    outputs.wallB.textContent = `${Number(ranges.wallB.value).toFixed(1)} м`;
    outputs.wallC.textContent = `${Number(ranges.wallC.value).toFixed(1)} м`;
    outputs.islandLen.textContent = `${Number(ranges.islandLen.value).toFixed(1)} м`;
  }

  function calculateEstimate(state) {
    let linearMeters = state.wallA;
    let cornersCount = 0;
    let sizeSummary = `${state.wallA.toFixed(1)} м`;

    // -0.6 м на каждый угол (пересечение столешниц)
    if (state.layout === 'corner') {
      linearMeters = Math.max(2.4, state.wallA + state.wallB - 0.6);
      cornersCount = 1;
      sizeSummary = `${state.wallA.toFixed(1)} × ${state.wallB.toFixed(1)} м`;
    } else if (state.layout === 'u') {
      linearMeters = Math.max(3.6, state.wallA + state.wallB + state.wallC - 1.2);
      cornersCount = 2;
      sizeSummary = `${state.wallA.toFixed(1)} × ${state.wallB.toFixed(1)} × ${state.wallC.toFixed(1)} м`;
    } else if (state.layout === 'island') {
      linearMeters = state.wallA;
      sizeSummary = `${state.wallA.toFixed(1)} м + остров ${state.islandLen.toFixed(1)} м`;
    }

    let baseCost = linearMeters * (PRICING.basePerMeter ?? 44000);
    if (state.layout === 'island') {
      baseCost += state.islandLen * (PRICING.islandPerMeter ?? 54000);
    }
    baseCost += cornersCount * (PRICING.cornerModuleFee ?? 0);

    const materialMultiplier =
      (PRICING.heightCoeff[state.height] ?? 1) *
      (PRICING.facadeCoeff[state.facade] ?? 1) *
      (PRICING.countertopCoeff[state.countertop] ?? 1) *
      (PRICING.hardwareCoeff[state.hardware] ?? 1);

    const extrasCost = state.extras.reduce((sum, key) => sum + (PRICING.extras[key] ?? 0), 0);

    const spread = Math.min(0.5, Math.max(0, PRICING.spread ?? 0.075));
    const months = Math.max(1, Math.round(PRICING.installmentMonths ?? 6));

    const midPrice = baseCost * materialMultiplier + extrasCost;
    const materialsDelta = Math.round(baseCost * (materialMultiplier - 1));
    const minPrice = Math.max(0, roundTo5k(midPrice * (1 - spread)));
    const maxPrice = Math.max(minPrice, roundTo5k(midPrice * (1 + spread)));
    const monthly = Math.round(minPrice / months);

    return {
      linearMeters: Number(linearMeters.toFixed(1)),
      sizeSummary,
      baseCost: Math.round(baseCost),
      materialsDelta,
      extrasCost: Math.round(extrasCost),
      minPrice,
      maxPrice,
      monthly,
    };
  }

  function getEngineerTip(state, calc) {
    if (state.timeline === 'rough') return 'Пока идёт ремонт, отметьте на плане розетки, выводы воды и вентиляцию.';
    if (state.facade === 'consult') return 'Для предварительной оценки заложили среднюю стоимость фасадов. Сравните эмаль и пластик на шаге 3.';
    if (state.layout === 'island') return 'Остров считаем отдельно. Проверьте, хватит ли места для прохода при открытой посудомойке.';
    if (state.layout !== 'straight') return 'В расчёте ' + calc.linearMeters.toLocaleString('ru-RU') + ' пог. м. Общую часть столешницы в каждом углу учитываем один раз.';
    if (state.height === 'ceiling') return 'Для антресолей измерьте высоту потолка у обоих краёв кухни и посередине.';
    return 'Измерьте стену по плинтусу и на высоте столешницы. Для расчёта берите меньший размер.';
  }

  function renderBlueprint(state) {
    if (!blueprintEl) return;

    const hasLed = state.extras.includes('led');
    const hasTall = state.extras.includes('tall');
    const hasCornerMech = state.extras.includes('cornerMech');
    const isCeiling = state.height === 'ceiling';

    const gridLines = `
      <defs>
        <pattern id="bpGrid" width="20" height="20" patternUnits="userSpaceOnUse">
          <path d="M 20 0 L 0 0 0 20" fill="none" stroke="#1a1d22" stroke-width="1"/>
        </pattern>
        <filter id="ledGlow" x="-20%" y="-20%" width="140%" height="140%">
          <feGaussianBlur stdDeviation="2" result="blur"/>
          <feMerge>
            <feMergeNode in="blur"/>
            <feMergeNode in="SourceGraphic"/>
          </feMerge>
        </filter>
      </defs>
      <rect width="320" height="156" fill="url(#bpGrid)" />
    `;

    const metaBadges = `
      <text x="310" y="14" fill="${isCeiling ? '#d4a857' : '#98968f'}" font-size="9.5" font-family="inherit" text-anchor="end">H: ${isCeiling ? '2700' : '2150'} мм</text>
      ${hasLed ? '<text x="10" y="14" fill="#d4a857" font-size="9.5" font-family="inherit">● LED</text>' : ''}
    `;

    let shapeSvg = '';

    if (state.layout === 'straight') {
      const w = Math.round(130 + ((state.wallA - 1.8) / 4.2) * 130);
      const x = Math.round((320 - w) / 2);
      const y = 52;
      const h = 34;
      const tallSvg = hasTall
        ? `<rect x="${x + w - 26}" y="${y}" width="26" height="${h}" fill="#26292e" stroke="#d4a857" stroke-width="1.2"/>
           <text x="${x + w - 13}" y="${y + 21}" fill="#d4a857" font-size="9" font-family="inherit" text-anchor="middle">П</text>`
        : '';
      const ledSvg = hasLed
        ? `<line x1="${x + 2}" y1="${y + h + 2}" x2="${x + w - 2}" y2="${y + h + 2}" stroke="#e0b768" stroke-width="2" filter="url(#ledGlow)"/>`
        : '';
      shapeSvg = `
        <rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#1c1f24" stroke="#d4a857" stroke-width="1.5"/>
        <line x1="${x + Math.round(w * 0.33)}" y1="${y}" x2="${x + Math.round(w * 0.33)}" y2="${y + h}" stroke="#2e3238" stroke-width="1"/>
        <line x1="${x + Math.round(w * 0.66)}" y1="${y}" x2="${x + Math.round(w * 0.66)}" y2="${y + h}" stroke="#2e3238" stroke-width="1"/>
        <rect x="${x + 14}" y="${y + 8}" width="18" height="18" rx="1" fill="none" stroke="#98968f" stroke-width="1"/>
        ${hasTall ? '' : `<circle cx="${x + w - 24}" cy="${y + 17}" r="7" fill="none" stroke="#98968f" stroke-width="1"/>`}
        ${tallSvg}
        ${ledSvg}
        <line x1="${x}" y1="${y + h + 18}" x2="${x + w}" y2="${y + h + 18}" stroke="#98968f" stroke-width="1" stroke-dasharray="2 2"/>
        <text x="160" y="${y + h + 33}" fill="#d4a857" font-size="11" font-family="inherit" text-anchor="middle">A: ${state.wallA.toFixed(1)} м</text>
      `;
    } else if (state.layout === 'corner') {
      const wA = Math.round(135 + ((state.wallA - 1.8) / 4.2) * 105);
      const hB = Math.round(64 + ((state.wallB - 1.2) / 3.3) * 48);
      const x = Math.round((320 - wA) / 2);
      const y = 26;
      const d = 30;
      const tallSvg = hasTall
        ? `<rect x="${x + wA - 24}" y="${y}" width="24" height="${d}" fill="#26292e" stroke="#d4a857" stroke-width="1.2"/>
           <text x="${x + wA - 12}" y="${y + 19}" fill="#d4a857" font-size="9" font-family="inherit" text-anchor="middle">П</text>`
        : '';
      const ledSvg = hasLed
        ? `<path d="M ${x + d + 2} ${y + d + 2} H ${x + wA - 2} M ${x + d + 2} ${y + d + 2} V ${y + hB - 2}" fill="none" stroke="#e0b768" stroke-width="2" filter="url(#ledGlow)"/>`
        : '';
      const cornerSvg = hasCornerMech
        ? `<path d="M ${x + 6} ${y + d - 6} A 16 16 0 0 1 ${x + d - 6} ${y + 6}" fill="none" stroke="#d4a857" stroke-width="1.2" stroke-dasharray="3 2"/>`
        : '';
      shapeSvg = `
        <path d="M ${x} ${y} H ${x + wA} V ${y + d} H ${x + d} V ${y + hB} H ${x} Z" fill="#1c1f24" stroke="#d4a857" stroke-width="1.5"/>
        <rect x="${x + d + 18}" y="${y + 7}" width="16" height="16" fill="none" stroke="#98968f" stroke-width="1"/>
        <circle cx="${x + 15}" cy="${y + hB - 18}" r="6" fill="none" stroke="#98968f" stroke-width="1"/>
        ${tallSvg}
        ${cornerSvg}
        ${ledSvg}
        <text x="${x + d + Math.round((wA - d) / 2)}" y="${y + d + 18}" fill="#d4a857" font-size="11" font-family="inherit" text-anchor="middle">A: ${state.wallA.toFixed(1)} м</text>
        <text x="${x + d + 12}" y="${y + Math.round((hB + d) / 2) + 4}" fill="#f2f1ed" font-size="11" font-family="inherit">B: ${state.wallB.toFixed(1)} м</text>
      `;
    } else if (state.layout === 'u') {
      const wB = Math.round(116 + ((Math.min(4.5, Math.max(1.2, state.wallB)) - 1.2) / 3.3) * 80);
      const hA = Math.round(62 + ((Math.min(6.0, Math.max(1.8, state.wallA)) - 1.8) / 4.2) * 56);
      const hC = Math.round(62 + ((Math.min(4.5, Math.max(1.2, state.wallC)) - 1.2) / 3.3) * 56);
      const x = Math.round((320 - wB) / 2);
      const y = 24;
      const d = 26;
      const tallSvg = hasTall
        ? `<rect x="${x}" y="${y + hA - 22}" width="${d}" height="22" fill="#26292e" stroke="#d4a857" stroke-width="1.2"/>
           <text x="${x + Math.round(d / 2)}" y="${y + hA - 8}" fill="#d4a857" font-size="9" font-family="inherit" text-anchor="middle">П</text>`
        : '';
      const ledSvg = hasLed
        ? `<path d="M ${x + d + 2} ${y + hA - 2} V ${y + d + 2} H ${x + wB - d - 2} V ${y + hC - 2}" fill="none" stroke="#e0b768" stroke-width="2" filter="url(#ledGlow)"/>`
        : '';
      const cornerSvg = hasCornerMech
        ? `<circle cx="${x + Math.round(d / 2)}" cy="${y + Math.round(d / 2)}" r="6" fill="none" stroke="#d4a857" stroke-width="1" stroke-dasharray="2 2"/>
           <circle cx="${x + wB - Math.round(d / 2)}" cy="${y + Math.round(d / 2)}" r="6" fill="none" stroke="#d4a857" stroke-width="1" stroke-dasharray="2 2"/>`
        : '';
      shapeSvg = `
        <path d="M ${x} ${y + hA} V ${y} H ${x + wB} V ${y + hC} H ${x + wB - d} V ${y + d} H ${x + d} V ${y + hA} Z" fill="#1c1f24" stroke="#d4a857" stroke-width="1.5"/>
        <rect x="${x + Math.round(wB / 2) - 9}" y="${y + 6}" width="18" height="14" fill="none" stroke="#98968f" stroke-width="1"/>
        ${tallSvg}
        ${cornerSvg}
        ${ledSvg}
        <text x="160" y="${y + d + 18}" fill="#d4a857" font-size="11" font-family="inherit" text-anchor="middle">B: ${state.wallB.toFixed(1)} м</text>
        <text x="${x - 8}" y="${y + Math.round(hA / 2) + 8}" fill="#f2f1ed" font-size="10" font-family="inherit" text-anchor="end">A: ${state.wallA.toFixed(1)} м</text>
        <text x="${x + wB + 8}" y="${y + Math.round(hC / 2) + 8}" fill="#f2f1ed" font-size="10" font-family="inherit" text-anchor="start">C: ${state.wallC.toFixed(1)} м</text>
      `;
    } else if (state.layout === 'island') {
      const wA = Math.round(150 + ((state.wallA - 1.8) / 4.2) * 110);
      const wIsl = Math.round(84 + ((state.islandLen - 1.2) / 1.8) * 86);
      const xA = Math.round((320 - wA) / 2);
      const xIsl = Math.round((320 - wIsl) / 2);
      const tallSvg = hasTall
        ? `<rect x="${xA + wA - 24}" y="24" width="24" height="28" fill="#26292e" stroke="#d4a857" stroke-width="1.2"/>
           <text x="${xA + wA - 12}" y="41" fill="#d4a857" font-size="9" font-family="inherit" text-anchor="middle">П</text>`
        : '';
      const ledSvg = hasLed
        ? `<line x1="${xA + 2}" y1="54" x2="${xA + wA - 2}" y2="54" stroke="#e0b768" stroke-width="2" filter="url(#ledGlow)"/>`
        : '';
      shapeSvg = `
        <rect x="${xA}" y="24" width="${wA}" height="28" fill="#1c1f24" stroke="#d4a857" stroke-width="1.5"/>
        ${tallSvg}
        ${ledSvg}
        <text x="160" y="68" fill="#98968f" font-size="10.5" font-family="inherit" text-anchor="middle">Линия A: ${state.wallA.toFixed(1)} м</text>
        <rect x="${xIsl}" y="84" width="${wIsl}" height="30" fill="#1c1f24" stroke="#f2f1ed" stroke-width="1.5"/>
        <circle cx="${xIsl + Math.round(wIsl / 2)}" cy="99" r="6" fill="none" stroke="#d4a857" stroke-width="1"/>
        <text x="160" y="132" fill="#d4a857" font-size="11" font-family="inherit" text-anchor="middle">Остров: ${state.islandLen.toFixed(1)} м</text>
      `;
    }

    blueprintEl.innerHTML = gridLines + metaBadges + shapeSvg;
  }

  function updateAll() {
    syncBranching(getState().layout);
    const state = getState();

    const calc = calculateEstimate(state);

    specEls.layout.textContent = LABELS.layout[state.layout] || state.layout;
    specEls.size.textContent = `${calc.sizeSummary} · ${LABELS.height[state.height] || state.height}`;
    specEls.facade.textContent = LABELS.facade[state.facade] || state.facade;
    specEls.countertop.textContent = LABELS.countertop[state.countertop] || state.countertop;
    specEls.hardware.textContent = LABELS.hardware[state.hardware] || state.hardware;

    if (state.extras.length === 0) {
      specEls.extras.textContent = 'Без доп. модулей';
    } else if (state.extras.length <= 2) {
      specEls.extras.textContent = state.extras.map((k) => LABELS.extras[k] || k).join(', ');
    } else {
      specEls.extras.textContent = `${LABELS.extras[state.extras[0]] || state.extras[0]} и еще ${state.extras.length - 1}`;
    }

    const priceText = `${formatRub(calc.minPrice)} - ${formatRub(calc.maxPrice)}`;
    tipTextEl.textContent = getEngineerTip(state, calc);
    priceRangeEl.textContent = priceText;
    installmentEl.textContent = `Рассрочка 0%: от ${formatRub(calc.monthly)} / мес на ${PRICING.installmentMonths} мес.`;
    if (mobilePriceEl) mobilePriceEl.textContent = priceText;

    if (bdBaseEl) bdBaseEl.textContent = formatRub(calc.baseCost);
    if (bdMaterialsEl) {
      bdMaterialsEl.textContent = calc.materialsDelta > 0 ? `+${formatRub(calc.materialsDelta)}` : 'База';
    }
    if (bdExtrasEl) {
      bdExtrasEl.textContent = calc.extrasCost > 0 ? `+${formatRub(calc.extrasCost)}` : '0 ₽';
    }

    renderBlueprint(state);
    saveState(state);
  }

  function saveState(state) {
    try {
      const { name, phone, ...configOnly } = state;
      localStorage.setItem(STORAGE_KEY, JSON.stringify(configOnly));
    } catch {
    }
  }

  function restoreState() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return;
      applyConfigToForm(JSON.parse(raw));
    } catch {
    }
  }

  function renderStep() {
    steps.forEach((stepEl) => {
      const stepNum = Number(stepEl.dataset.step);
      stepEl.classList.toggle('is-active', stepNum === currentStep);
    });

    stepPills.forEach((pill) => {
      const target = Number(pill.dataset.stepTarget);
      pill.classList.toggle('is-active', target === currentStep);
      pill.classList.toggle('is-done', target < currentStep);
    });

    const percent = Math.round((currentStep / totalSteps) * 100);
    counterEl.textContent = `Шаг ${currentStep} из ${totalSteps}`;
    progressEl.style.width = `${percent}%`;
    trackEl.setAttribute('aria-valuenow', String(percent));

    prevBtn.disabled = currentStep === 1;
    nextBtn.textContent = currentStep === totalSteps ? 'Получить расчёт' : 'Далее';
    errorEl.textContent = '';

    if (currentStep === totalSteps && !phoneInput.value) {
      phoneInput.focus();
    }
  }

  function goToStep(stepNumber, shouldScroll = true) {
    if (stepNumber < 1 || stepNumber > totalSteps) return;

    if (!successEl.hidden) {
      successEl.hidden = true;
      controlsEl.hidden = false;
    }

    currentStep = stepNumber;
    renderStep();

    if (shouldScroll && window.innerWidth <= 980) {
      const boxTop = form.getBoundingClientRect().top;
      if (boxTop < 0 || boxTop > window.innerHeight * 0.4) {
        const targetY = boxTop + window.scrollY - 12;
        window.scrollTo({ top: Math.max(0, targetY), behavior: 'smooth' });
      }
    }
  }

  prevBtn.addEventListener('click', () => goToStep(currentStep - 1));

  nextBtn.addEventListener('click', () => {
    if (currentStep < totalSteps) {
      goToStep(currentStep + 1);
      return;
    }
    submitQuiz();
  });

  stepPills.forEach((pill) => {
    pill.addEventListener('click', () => {
      goToStep(Number(pill.dataset.stepTarget));
    });
  });

  document.querySelectorAll('#quizSpecList [data-goto-step]').forEach((row) => {
    const navigate = () => goToStep(Number(row.dataset.gotoStep));
    row.addEventListener('click', navigate);
    row.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        navigate();
      }
    });
  });

  attachPhoneMask(phoneInput, () => {
    errorEl.textContent = '';
  });

  form.addEventListener('input', (e) => {
    if (e.target === phoneInput || e.target === nameInput) return;
    updateAll();
  });

  form.addEventListener('change', () => {
    updateAll();
  });

  form.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
      e.preventDefault();
      if (currentStep < totalSteps) {
        goToStep(currentStep + 1);
      } else {
        submitQuiz();
      }
    }
  });

  function showToast(message) {
    let toast = document.querySelector('.quiz-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.className = 'quiz-toast';
      toast.setAttribute('role', 'status');
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    requestAnimationFrame(() => toast.classList.add('is-visible'));

    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => {
      toast.classList.remove('is-visible');
    }, 4500);
  }

  async function submitQuiz() {
    if (isSubmitting) return;

    const digits = phoneInput.value.replace(/\D/g, '');
    if (digits.length !== 11) {
      errorEl.textContent = 'Введите полный номер телефона из 11 цифр.';
      phoneInput.focus();
      return;
    }

    const state = getState();
    const calc = calculateEstimate(state);
    lastOrderCode = `МК-${Math.floor(1000 + Math.random() * 9000)}`;

    const payload = {
      orderCode: lastOrderCode,
      ...state,
      sizeSummary: calc.sizeSummary,
      priceMin: calc.minPrice,
      priceMax: calc.maxPrice,
      website: honeypotInput ? honeypotInput.value : '',
      utm: getUtmParams(),
    };

    isSubmitting = true;
    nextBtn.disabled = true;
    nextBtn.textContent = 'Формируем смету...';

    try {
      const result = await postLead(payload);
      if (result.orderCode) {
        lastOrderCode = result.orderCode;
      }
    } catch (err) {
      console.error('Ошибка отправки квиза:', err);
      errorEl.textContent =
        err.message && err.message !== 'Server error'
          ? err.message
          : 'Не удалось отправить заявку. Проверьте подключение или позвоните по номеру в шапке.';
      return;
    } finally {
      isSubmitting = false;
      nextBtn.disabled = false;
      nextBtn.textContent = 'Получить расчёт';
    }

    showSuccess(state, calc);
    showToast(`Расчет №${lastOrderCode} принят!`);
  }

  function buildReceiptText(state, calc) {
    const extrasText = state.extras.length
      ? state.extras.map((k) => LABELS.extras[k] || k).join(', ')
      : 'Без доп. модулей';

    return [
      `Спецификация ${lastOrderCode} | Монолит Кухни`,
      `Планировка: ${LABELS.layout[state.layout] || state.layout} (${calc.sizeSummary})`,
      `Высота модулей: ${LABELS.height[state.height] || state.height}`,
      `Фасады: ${LABELS.facade[state.facade] || state.facade}`,
      `Столешница: ${LABELS.countertop[state.countertop] || state.countertop}`,
      `Фурнитура: ${LABELS.hardware[state.hardware] || state.hardware}`,
      `Опции: ${extrasText}`,
      `Срок установки: ${LABELS.timeline[state.timeline] || state.timeline}`,
      `Примерная стоимость: ${formatRub(calc.minPrice)} - ${formatRub(calc.maxPrice)}`,
    ].join('\n');
  }

  function showSuccess(state, calc) {
    steps.forEach((s) => s.classList.remove('is-active'));
    if (controlsEl) controlsEl.hidden = true;
    if (successEl) successEl.hidden = false;
    if (counterEl) counterEl.textContent = 'Готово';
    if (progressEl) progressEl.style.width = '100%';
    if (orderNumberEl) orderNumberEl.textContent = `Спецификация №${lastOrderCode}`;

    const greeting = state.name ? `${state.name}, расчет` : 'Расчет';
    if (summaryEl) {
      summaryEl.textContent = `${greeting} закреплен за номером ${state.phone}. Свяжемся через ${state.channel} в рабочее время, чтобы уточнить размеры и стоимость.`;
    }

    if (finalSpecEl) {
      finalSpecEl.textContent = '';
      buildReceiptText(state, calc)
        .split('\n')
        .slice(1)
        .forEach((line) => {
          const row = document.createElement('div');
          row.textContent = line;
          finalSpecEl.appendChild(row);
        });
    }

    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  if (copyBtn) {
    copyBtn.addEventListener('click', async () => {
      const state = getState();
      const calc = calculateEstimate(state);
      const text = buildReceiptText(state, calc);
      try {
        await navigator.clipboard.writeText(text);
        const orig = copyBtn.textContent;
        copyBtn.textContent = 'Скопировано в буфер';
        setTimeout(() => {
          copyBtn.textContent = orig;
        }, 2000);
      } catch {
        window.prompt('Скопируйте смету', text);
      }
    });
  }

  if (printBtn) {
    printBtn.addEventListener('click', () => {
      window.print();
    });
  }

  resetBtn.addEventListener('click', () => {
    form.reset();
    applyServerOptions(currentOptions);
    localStorage.removeItem(STORAGE_KEY);
    currentStep = 1;
    controlsEl.hidden = false;
    successEl.hidden = true;
    updateAll();
    renderStep();
  });

  function applyServerPricing(serverPricing) {
    if (!serverPricing || typeof serverPricing !== 'object') return;

    const scalarKeys = ['basePerMeter', 'islandPerMeter', 'cornerModuleFee', 'spread', 'installmentMonths'];
    scalarKeys.forEach((k) => {
      if (typeof serverPricing[k] === 'number' && !Number.isNaN(serverPricing[k])) {
        PRICING[k] = serverPricing[k];
      }
    });

    const mapKeys = ['heightCoeff', 'facadeCoeff', 'countertopCoeff', 'hardwareCoeff', 'extras'];
    mapKeys.forEach((k) => {
      if (serverPricing[k] && typeof serverPricing[k] === 'object' && Object.keys(serverPricing[k]).length > 0) {
        PRICING[k] = { ...serverPricing[k] };
      }
    });
  }

  let currentOptions;
  function applyServerOptions(serverOptions) {
    currentOptions = serverOptions;
    if (!serverOptions || typeof serverOptions !== 'object') return;

    Object.entries(serverOptions).forEach(([category, items]) => {
      if (!Array.isArray(items)) return;

      const activeKeys = new Set();
      items.forEach((item) => {
        activeKeys.add(item.option_key);
        if (LABELS[category] && item.title) {
          LABELS[category][item.option_key] = item.title;
        }

        const input = form.querySelector(
          `input[name="${CSS.escape(category)}"][value="${CSS.escape(item.option_key)}"]`
        );
        const card = input?.closest('.quiz-box__option, .quiz-box__channel');
        if (!card) return;

        const titleEl = card.querySelector('.quiz-box__option-title') || card.querySelector('span');
        if (titleEl && item.title) titleEl.textContent = item.title;

        const badgeEl = card.querySelector('.quiz-box__badge:not(.quiz-box__badge--popular)');
        if (badgeEl && item.badge !== undefined) {
          badgeEl.textContent = item.badge;
          badgeEl.hidden = item.badge === '';
        }
      });

      const allInputs = Array.from(form.querySelectorAll(`input[name="${CSS.escape(category)}"]`));
      allInputs.forEach((input) => {
        const card = input.closest('.quiz-box__option, .quiz-box__channel');
        if (!card) return;
        const isAllowed = activeKeys.has(input.value);
        input.disabled = !isAllowed;
        if (!isAllowed) {
          card.hidden = true;
          card.dataset.disabledByAdmin = '1';
          if (input.checked) input.checked = false;
        } else {
          delete card.dataset.disabledByAdmin;
          if (!card.hasAttribute('data-extra-corner')) {
            card.hidden = false;
          }
        }
      });

      if (category !== 'extras') {
        const checked = form.querySelector(`input[name="${CSS.escape(category)}"]:checked`);
        if (!checked) {
          const firstActive = allInputs.find((inp) => activeKeys.has(inp.value));
          if (firstActive) firstActive.checked = true;
        }
      }
    });
  }

  window.MonolitUtils = {
    formatPhone,
    attachPhoneMask,
    getUtmParams,
    postLead,
  };

  window.MonolitQuiz = {
    applyServerData({ pricing, options } = {}) {
      applyServerPricing(pricing);
      applyServerOptions(options);
      updateAll();
    },
    projectPrice(preset) {
      const calc = calculateEstimate(preset);
      return formatRub(calc.minPrice) + ' - ' + formatRub(calc.maxPrice);
    },
    applyPreset(preset) {
      applyConfigToForm({
        ...preset,
        extras: Array.isArray(preset?.extras) ? preset.extras : [],
      });
      updateAll();
      goToStep(2);
      document.getElementById('quiz')?.scrollIntoView({ behavior: 'smooth' });
    },
  };

  form.querySelectorAll('[data-range-step]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.dataset.rangeStep;
      const dir = Number(btn.dataset.dir || 0);
      const input = ranges[key];
      if (!input || !dir) return;
      const step = Number(input.step || 0.2);
      const min = Number(input.min);
      const max = Number(input.max);
      const next = Math.min(max, Math.max(min, Math.round((Number(input.value) + dir * step) * 10) / 10));
      input.value = String(next);
      updateAll();
    });
  });

  const SIZE_PRESETS = {
    compact: { wallA: 2.4, wallB: 1.6, wallC: 1.6, islandLen: 1.4 },
    standard: { wallA: 3.4, wallB: 2.2, wallC: 2.0, islandLen: 1.8 },
    large: { wallA: 4.6, wallB: 3.0, wallC: 2.6, islandLen: 2.4 },
  };
  form.querySelectorAll('[data-size-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const preset = SIZE_PRESETS[btn.dataset.sizePreset];
      if (!preset) return;
      applyConfigToForm(preset);
      updateAll();
    });
  });

  function restoreFromUrl() {
    const params = new URLSearchParams(window.location.search);
    if (!params.has('layout')) return false;

    const urlCfg = {
      layout: params.get('layout'),
      wallA: params.get('wallA'),
      wallB: params.get('wallB'),
      wallC: params.get('wallC'),
      islandLen: params.get('islandLen'),
      height: params.get('height'),
      facade: params.get('facade'),
      countertop: params.get('countertop'),
      hardware: params.get('hardware'),
      timeline: params.get('timeline'),
    };
    {
      urlCfg.extras = (params.get('extras') || '').split(',').filter(Boolean);
    }

    applyConfigToForm(urlCfg, { clamp: true });
    return true;
  }

  if (shareBtn) {
    shareBtn.addEventListener('click', async () => {
      const state = getState();
      const url = new URL(window.location.href);
      url.searchParams.set('layout', state.layout);
      url.searchParams.set('wallA', String(state.wallA));
      if (state.layout === 'corner' || state.layout === 'u') url.searchParams.set('wallB', String(state.wallB));
      else url.searchParams.delete('wallB');
      if (state.layout === 'u') url.searchParams.set('wallC', String(state.wallC));
      else url.searchParams.delete('wallC');
      if (state.layout === 'island') url.searchParams.set('islandLen', String(state.islandLen));
      else url.searchParams.delete('islandLen');
      url.searchParams.set('height', state.height);
      url.searchParams.set('facade', state.facade);
      url.searchParams.set('countertop', state.countertop);
      url.searchParams.set('hardware', state.hardware);
      if (state.extras.length) url.searchParams.set('extras', state.extras.join(','));
      else url.searchParams.delete('extras');
      url.hash = 'quiz';

      try {
        await navigator.clipboard.writeText(url.toString());
        showToast('Ссылка на конфигурацию скопирована!');
      } catch {
        window.prompt('Скопируйте ссылку на проект', url.toString());
      }
    });
  }

  restoreState();
  restoreFromUrl();
  updateAll();
  renderStep();
})();
