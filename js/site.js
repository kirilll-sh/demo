(() => {
  const projectsGrid = document.getElementById('projectsGrid');
  const factsGrid = document.getElementById('factsGrid');
  const privacyModal = document.getElementById('privacyModal');
  const callbackModal = document.getElementById('callbackModal');
  const cbForm = document.getElementById('callbackForm');
  const cbPhone = document.getElementById('cbPhone');
  const cbName = document.getElementById('cbName');
  const cbComment = document.getElementById('cbComment');
  const cbError = document.getElementById('cbError');
  const cbSubmit = document.getElementById('cbSubmit');
  const cbSuccess = document.getElementById('cbSuccess');
  const cbOrderCode = document.getElementById('cbOrderCode');
  const cbSuccessText = document.getElementById('cbSuccessText');
  const focusStack = [];

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function isSafeImageUrl(url) {
    if (typeof url !== 'string') return false;
    const clean = url.trim();
    if (
      !clean ||
      clean.includes('..') ||
      clean.startsWith('//') ||
      /[\x00-\x1F\x7F\s"'<>]/.test(clean)
    ) {
      return false;
    }
    return /^https:\/\/[^\s"'<>]+$/.test(clean) || /^\/?[a-zA-Z0-9_-][a-zA-Z0-9_./-]*$/.test(clean);
  }

  function applySettings(settings) {
    if (!settings) return;
    if (settings.hero_title === "Кухни по вашим размерам за 21 день без салонных наценок") settings.hero_title = "Кухни на заказ в Ижевске";
    if (settings.hero_lead === "Проектируем под геометрию стен и выводы коммуникаций. Собственный цех распила и покраски, фиксированная смета в договоре и монтаж за один день.") settings.hero_lead = "Укажите длину стен и выберите материалы. Сразу увидите план кухни и примерную стоимость. Телефон для расчёта не нужен.";
    if (settings.hero_btn_text === "Рассчитать стоимость кухни") settings.hero_btn_text = "Рассчитать кухню";

    if (settings.meta_title) {
      document.title = settings.meta_title;
    }

    document.querySelectorAll('[data-setting]').forEach((el) => {
      const key = el.dataset.setting;
      if (settings[key] === undefined || settings[key] === '') return;

      el.textContent = settings[key];

      if (el.hasAttribute('data-phone-link')) {
        const clean = settings[key].replace(/[^\d+]/g, '');
        if (clean) el.setAttribute('href', `tel:${clean}`);
      }

      if (el.hasAttribute('data-email-link')) {
        const cleanEmail = String(settings[key]).trim();
        if (/^[^\s@?&#]+@[^\s@?&#]+\.[^\s@?&#]+$/.test(cleanEmail)) {
          el.setAttribute('href', `mailto:${cleanEmail}`);
        }
      }
    });

    document.querySelectorAll('[data-setting-src]').forEach((img) => {
      const key = img.dataset.settingSrc;
      if (settings[key] && isSafeImageUrl(settings[key])) {
        img.setAttribute('src', settings[key].trim());
      }
    });
  }

  function renderFacts(facts) {
    if (!factsGrid || !Array.isArray(facts) || facts.length === 0) return;

    factsGrid.innerHTML = facts
      .map(
        (item) => `
        <div class="facts-strip__item">
          <span class="facts-strip__value tabular">${escapeHtml(item.value_text)}</span>
          <span class="facts-strip__desc">${escapeHtml(item.description)}</span>
        </div>`
      )
      .join('');
  }

  function renderProjects(projects) {
    const section = document.getElementById('projects');
    if (!projectsGrid || !Array.isArray(projects) || projects.length === 0) {
      if (section) section.hidden = true;
      return;
    }

    if (section) section.hidden = false;
    projectsGrid.innerHTML = projects
      .map(
        (p, idx) => {
          const safeImg = isSafeImageUrl(p.image_path) && !p.image_path.startsWith('assets/img/layout-')
            ? p.image_path.trim() : 'assets/img/study-' + p.preset.layout + '.svg';
          const price = window.MonolitQuiz.projectPrice(p.preset);
          return `
        <article class="project-card">
          <div class="project-card__media">
            <img src="${escapeHtml(safeImg)}" alt="${escapeHtml(p.title)}" loading="lazy" />
            <span class="project-card__days tabular">Проект ${String(idx+1).padStart(2, "0")}</span>
          </div>
          <div class="project-card__body">
            <h3 class="project-card__title">${escapeHtml(p.title)}</h3>
            <p class="project-card__subtitle">${escapeHtml(p.subtitle + (p.preset.extras.includes('led') && !/LED|подсвет/i.test(p.subtitle) ? ' · Подсветка' : '') + (p.preset.extras.includes('tall') && !/пенал|колонна/i.test(p.subtitle) ? ' · Пенал' : ''))}</p>
            <div class="project-card__footer">
              <span class="project-card__price tabular">${escapeHtml(price)}</span>
              <button type="button" class="btn btn--outline project-card__btn" data-preset-index="${idx}">
                Изменить размеры
              </button>
            </div>
          </div>
        </article>`;
        }
      )
      .join('');

    projectsGrid.querySelectorAll('[data-preset-index]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const project = projects[Number(btn.dataset.presetIndex)];
        if (project?.preset && window.MonolitQuiz?.applyPreset) {
          window.MonolitQuiz.applyPreset(project.preset);
        }
      });
    });
  }

  function syncBodyScroll() {
    const anyOpen =
      (privacyModal && !privacyModal.hidden) ||
      (callbackModal && !callbackModal.hidden);
    document.body.style.overflow = anyOpen ? 'hidden' : '';
  }

  function openModal(modal) {
    if (!modal) return;
    focusStack.push(document.activeElement);
    modal.hidden = false;
    syncBodyScroll();
    const firstFocus = modal.querySelector('input[type="tel"], .modal__close');
    if (firstFocus) firstFocus.focus();
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.hidden = true;
    syncBodyScroll();
    const prevEl = focusStack.pop();
    if (prevEl && typeof prevEl.focus === 'function' && document.contains(prevEl)) {
      prevEl.focus();
    }
  }

  function getTopOpenModal() {
    if (privacyModal && !privacyModal.hidden) return privacyModal;
    if (callbackModal && !callbackModal.hidden) return callbackModal;
    return null;
  }

  document.querySelectorAll('[data-open-privacy]').forEach((trigger) => {
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      openModal(privacyModal);
    });
  });

  document.querySelectorAll('[data-open-callback]').forEach((trigger) => {
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      if (cbForm) cbForm.hidden = false;
      if (cbSuccess) cbSuccess.hidden = true;
      if (cbError) cbError.textContent = '';
      openModal(callbackModal);
    });
  });

  [privacyModal, callbackModal].forEach((modal) => {
    if (!modal) return;
    modal.querySelectorAll('[data-close-modal]').forEach((el) => {
      el.addEventListener('click', () => closeModal(modal));
    });
  });

  document.addEventListener('keydown', (e) => {
    const activeModal = getTopOpenModal();
    if (!activeModal) return;

    if (e.key === 'Escape') {
      closeModal(activeModal);
      return;
    }

    if (e.key === 'Tab') {
      const focusable = Array.from(
        activeModal.querySelectorAll(
          'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
      ).filter((el) => el.offsetParent !== null);

      if (focusable.length === 0) {
        e.preventDefault();
        return;
      }

      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (e.shiftKey) {
        if (document.activeElement === first || !activeModal.contains(document.activeElement)) {
          e.preventDefault();
          last.focus();
        }
      } else if (document.activeElement === last || !activeModal.contains(document.activeElement)) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  const utils = window.MonolitUtils || {};

  if (cbPhone && utils.attachPhoneMask) {
    utils.attachPhoneMask(cbPhone, () => {
      if (cbError) cbError.textContent = '';
    });
  }

  if (cbForm) {
    cbForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const digits = (cbPhone?.value || '').replace(/\D/g, '');
      if (digits.length !== 11) {
        if (cbError) cbError.textContent = 'Введите полный номер телефона из 11 цифр.';
        if (cbPhone) cbPhone.focus();
        return;
      }

      const channel = cbForm.querySelector('input[name="channel"]:checked')?.value || 'Telegram';
      const honeypot = cbForm.querySelector('input[name="website"]')?.value || '';
      const payload = {
        leadType: 'callback',
        name: (cbName?.value || '').trim(),
        phone: (cbPhone?.value || '').trim(),
        channel,
        comment: (cbComment?.value || '').trim(),
        website: honeypot,
        utm: utils.getUtmParams ? utils.getUtmParams() : {},
      };

      if (cbSubmit) {
        cbSubmit.disabled = true;
        cbSubmit.textContent = 'Отправляем...';
      }

      try {
        if (!utils.postLead) throw new Error('Server error');
        const result = await utils.postLead(payload);

        cbForm.hidden = true;
        if (cbSuccess) cbSuccess.hidden = false;
        if (cbOrderCode) cbOrderCode.textContent = `Заявка №${result.orderCode || 'МК'}`;
        if (cbSuccessText) {
          const who = payload.name ? `${payload.name}, мы` : 'Мы';
          cbSuccessText.textContent = `${who} свяжемся с вами по номеру ${payload.phone} (${channel}) в ближайшее время.`;
        }
        cbForm.reset();
      } catch (err) {
        if (cbError) {
          cbError.textContent =
            err.message && err.message !== 'Server error'
              ? err.message
              : 'Не удалось отправить заявку. Позвоните по номеру в шапке сайта.';
        }
      } finally {
        if (cbSubmit) {
          cbSubmit.disabled = false;
          cbSubmit.textContent = 'Отправить заявку';
        }
      }
    });
  }

  async function initSite() {
    try {
      const res = await fetch('api/get_site_data.php', { cache: 'no-store', signal: AbortSignal.timeout(10000) });
      if (!res.ok) throw new Error('HTTP error');
      const data = await res.json();
      if (!data.ok) throw new Error('API error');

      applySettings(data.settings);
      renderFacts(data.facts);
      

      const categories = ['layout','height','facade','countertop','hardware','timeline'];
      const allows = (key, value) => data.options[key]?.some(item => item.option_key === value);
      if (categories.some(k => !data.options[k]?.length) || !data.pricing || !window.MonolitQuiz) throw Error('Pricing unavailable');
      {
        window.MonolitQuiz.applyServerData({
          pricing: data.pricing,
          options: data.options,
        });
      }
      const projects = data.projects.filter(({preset:p}) =>
        categories.every(k => k === 'timeline' || allows(k,p[k])) &&
        Array.isArray(p.extras) && p.extras.every(v => allows('extras',v))
      );
      renderProjects(projects);
      document.querySelector('.facts-strip').hidden = !data.facts.length;
      document.querySelector('#quiz').hidden = false;
      document.querySelector('.quiz-mobile-bar').hidden = false;
      document.querySelector('#availability').hidden = true;
      if (location.hash === '#quiz') document.querySelector('#quiz').scrollIntoView();
    } catch {
      const status = document.querySelector('#availability');
      status.innerHTML = 'Расчёт временно недоступен. <button class="btn btn--outline" type="button">Загрузить снова</button>';
      status.querySelector('button').onclick = () => location.reload();
      document.querySelector('[href="#quiz"]')?.setAttribute('href','#availability');
    }
  }

  initSite();
})();
