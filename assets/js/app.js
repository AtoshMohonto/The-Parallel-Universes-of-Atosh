/**
 * The Parallel Universes of Atosh — Client-side Engine
 * Starfield, Day/Night Theme, Bilingual BN/EN Toggle, Modals, Search/Filter & AJAX
 */

(function () {
  'use strict';

  // Read meta configuration
  const getMeta = (name) => {
    const el = document.querySelector(`meta[name="${name}"]`);
    return el ? el.getAttribute('content') : '';
  };

  const API_URL = getMeta('api-url') || 'api/ajax_handlers.php';
  const CSRF_TOKEN = getMeta('csrf-token') || '';
  const BASE_URL = getMeta('base-url') || '';

  // -------------------------------------------------------------------------
  // 1. COSMIC STARFIELD CANVAS
  // -------------------------------------------------------------------------
  function initStarfield() {
    const canvas = document.getElementById('starfield-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let width = 0;
    let height = 0;
    let stars = [];
    let rafId = null;

    const resize = () => {
      width = canvas.width = window.innerWidth;
      height = canvas.height = window.innerHeight;
      const count = Math.min(160, Math.floor((width * height) / 11000));
      stars = Array.from({ length: count }, () => ({
        x: Math.random() * width,
        y: Math.random() * height,
        r: Math.random() * 1.6 + 0.3,
        alpha: Math.random() * 0.75 + 0.2,
        speed: Math.random() * 0.008 + 0.003,
        dir: Math.random() > 0.5 ? 1 : -1,
        hue: Math.random() > 0.8 ? '#a5b4fc' : Math.random() > 0.65 ? '#67e8f9' : '#ffffff',
      }));
    };

    const draw = () => {
      ctx.clearRect(0, 0, width, height);
      for (const s of stars) {
        s.alpha += s.speed * s.dir;
        if (s.alpha >= 0.95 || s.alpha <= 0.15) s.dir *= -1;
        ctx.globalAlpha = s.alpha;
        ctx.fillStyle = s.hue;
        ctx.beginPath();
        ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
        ctx.fill();
      }
      ctx.globalAlpha = 1;
      rafId = requestAnimationFrame(draw);
    };

    resize();
    draw();
    window.addEventListener('resize', resize);

    // Pause animation when tab hidden for battery savings
    document.addEventListener('visibilitychange', () => {
      if (document.hidden && rafId) {
        cancelAnimationFrame(rafId);
        rafId = null;
      } else if (!document.hidden && !rafId) {
        draw();
      }
    });
  }

  // -------------------------------------------------------------------------
  // 2. THEME TOGGLE (Dark / Light)
  // -------------------------------------------------------------------------
  function applyTheme(theme) {
    const t = theme === 'light' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', t);
    try { localStorage.setItem('atosh_theme', t); } catch (e) {}
    const icon = document.getElementById('theme-icon');
    if (icon) icon.textContent = t === 'dark' ? '☀️' : '🌙';
  }

  window.toggleTheme = function () {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    const next = current === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    showToast(
      currentLang() === 'en'
        ? (next === 'light' ? 'Day mode enabled ☀️' : 'Cosmic night mode enabled 🌙')
        : (next === 'light' ? 'ডে মোড চালু হয়েছে ☀️' : 'নাইট মোড চালু হয়েছে 🌙'),
      'info'
    );
  };

  // -------------------------------------------------------------------------
  // 3. BILINGUAL TOGGLE (Bengali / English)
  // -------------------------------------------------------------------------
  function currentLang() {
    return document.documentElement.getAttribute('data-lang')
      || document.documentElement.getAttribute('lang')
      || 'bn';
  }

  function applyLanguage(lang, persistRemote = false) {
    const l = lang === 'en' ? 'en' : 'bn';
    document.documentElement.setAttribute('lang', l);
    document.documentElement.setAttribute('data-lang', l);
    try {
      localStorage.setItem('atosh_lang', l);
      document.cookie = `atosh_lang=${l}; path=/; max-age=31536000; SameSite=Lax`;
    } catch (e) {}

    // Swap all text elements carrying data-bn / data-en
    document.querySelectorAll('[data-bn][data-en]').forEach((el) => {
      const val = el.getAttribute(`data-${l}`);
      if (val !== null) {
        el.textContent = val;
      }
    });

    // Swap placeholders
    document.querySelectorAll('[data-bn-placeholder][data-en-placeholder]').forEach((el) => {
      const val = el.getAttribute(`data-${l}-placeholder`);
      if (val !== null) {
        el.setAttribute('placeholder', val);
      }
    });

    const btn = document.getElementById('lang-toggle-btn');
    if (btn) btn.textContent = l === 'en' ? 'বাংলা' : 'EN';

    if (persistRemote) {
      fetch(API_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify({ action: 'set_lang', lang: l }),
      }).catch(() => {});
    }
  }

  window.toggleLanguage = function () {
    const next = currentLang() === 'en' ? 'bn' : 'en';
    applyLanguage(next, true);
    showToast(next === 'en' ? 'Switched to English 🇬🇧' : 'বাংলা ভাষা চালু হয়েছে 🇧🇩', 'info');
  };

  // -------------------------------------------------------------------------
  // 4. TOAST NOTIFICATIONS
  // -------------------------------------------------------------------------
  window.showToast = function (message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const icons = {
      success: '✅',
      error: '⚠️',
      warning: '⚡',
      info: '🌌',
    };

    const el = document.createElement('div');
    el.className = `toast-item toast-${type}`;
    el.innerHTML = `<span>${icons[type] || 'ℹ️'}</span><span></span>`;
    el.lastElementChild.textContent = message;
    container.appendChild(el);

    setTimeout(() => {
      el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
      el.style.opacity = '0';
      el.style.transform = 'translateY(8px)';
      setTimeout(() => el.remove(), 260);
    }, 3200);
  };

  // -------------------------------------------------------------------------
  // 5. AJAX HELPER
  // -------------------------------------------------------------------------
  window.apiPost = async function (payload) {
    const res = await fetch(API_URL, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
      },
      body: JSON.stringify(payload),
    });
    const data = await res.json().catch(() => ({ ok: false, error: 'Invalid server response' }));
    if (res.status === 401 && data.auth_required) {
      showToast(data.error || 'Admin login required', 'warning');
      setTimeout(() => {
        window.location.href = `${BASE_URL}index.php?route=login`;
      }, 900);
      return data;
    }
    if (!res.ok || !data.ok) {
      showToast(data.error || 'Operation failed', 'error');
    }
    return data;
  };

  // -------------------------------------------------------------------------
  // 6. QUICK-ADD DREAM / IDEA SPARK MODAL
  // -------------------------------------------------------------------------
  window.openQuickSparkModal = function () {
    const modal = document.getElementById('quick-spark-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    const firstInput = modal.querySelector('input[name="title_bn"]');
    if (firstInput) setTimeout(() => firstInput.focus(), 60);
  };

  window.closeQuickSparkModal = function () {
    const modal = document.getElementById('quick-spark-modal');
    if (!modal) return;
    modal.classList.add('hidden');
  };

  function initQuickSparkForm() {
    const form = document.getElementById('quick-spark-form');
    if (!form) return;
    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      const fd = new FormData(form);
      const payload = {
        action: 'quick_add_spark',
        title_bn: fd.get('title_bn'),
        title_en: fd.get('title_en'),
        icon: fd.get('icon') || '✨',
        category: fd.get('category') || 'General',
        target_budget: parseFloat(fd.get('target_budget') || '0') || 0,
        is_idea_spark: parseInt(fd.get('is_idea_spark') || '1', 10),
        description: fd.get('description') || '',
      };

      const data = await window.apiPost(payload);
      if (submitBtn) submitBtn.disabled = false;

      if (data.ok) {
        showToast(data.message || 'Saved successfully!', 'success');
        form.reset();
        window.closeQuickSparkModal();
        if (data.redirect) {
          setTimeout(() => { window.location.href = data.redirect; }, 450);
        } else {
          setTimeout(() => { window.location.reload(); }, 450);
        }
      }
    });

    // Close modal on backdrop click
    const modal = document.getElementById('quick-spark-modal');
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) window.closeQuickSparkModal();
      });
    }
  }

  // -------------------------------------------------------------------------
  // 7. MOBILE NAV TOGGLE
  // -------------------------------------------------------------------------
  window.toggleMobileNav = function () {
    const nav = document.getElementById('mobile-nav');
    if (nav) nav.classList.toggle('hidden');
  };

  // -------------------------------------------------------------------------
  // 8. LIVE AJAX STATUS TOGGLES (Roadmap, Equipment, Obstacles, Features)
  // -------------------------------------------------------------------------
  function applyBadgeMeta(btn, meta) {
    if (!btn || !meta) return;
    btn.className = btn.className.replace(/badge-(emerald|cyan|indigo|amber|rose|purple|slate)/g, '').trim();
    btn.classList.add(meta.class);
    btn.setAttribute('data-bn', meta.bn);
    btn.setAttribute('data-en', meta.en);
    btn.textContent = currentLang() === 'en' ? meta.en : meta.bn;
  }

  function updateUniverseProgressUI(percent) {
    if (typeof percent !== 'number') return;
    document.querySelectorAll('[data-universe-progress-text]').forEach((el) => {
      el.textContent = `${percent}%`;
    });
    document.querySelectorAll('[data-universe-progress-bar]').forEach((el) => {
      el.style.width = `${percent}%`;
    });
  }

  function formatBDT(amount) {
    const num = Math.round(Number(amount) || 0);
    const neg = num < 0;
    const s = Math.abs(num).toString();
    let out = s;
    if (s.length > 3) {
      const last3 = s.slice(-3);
      const rest = s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
      out = `${rest},${last3}`;
    }
    return `${neg ? '-' : ''}৳${out}`;
  }

  function updateFinancialsUI(fin) {
    if (!fin) return;
    const map = {
      'fin-total-budget': formatBDT(fin.total_budget),
      'fin-actual-spent': formatBDT(fin.actual_spent),
      'fin-allocated-savings': formatBDT(fin.allocated_savings),
      'fin-remaining-needed': formatBDT(fin.remaining_needed),
      'fin-savings-pct': `${fin.savings_percent}%`,
    };
    Object.keys(map).forEach((key) => {
      document.querySelectorAll(`[data-${key}]`).forEach((el) => {
        el.textContent = map[key];
      });
    });
    document.querySelectorAll('[data-fin-savings-bar]').forEach((el) => {
      el.style.width = `${fin.savings_percent}%`;
    });
  }

  window.cycleRoadmapStatus = async function (btn, id) {
    btn.disabled = true;
    const data = await window.apiPost({ action: 'toggle_roadmap_status', id });
    btn.disabled = false;
    if (!data.ok) return;
    applyBadgeMeta(btn, data.badge);
    updateUniverseProgressUI(data.progress_percent);
    const row = btn.closest('[data-roadmap-row]');
    if (row) {
      row.setAttribute('data-status', data.new_status);
      const titleEl = row.querySelector('[data-step-title]');
      if (titleEl) {
        titleEl.classList.toggle('line-through', data.new_status === 'done');
        titleEl.classList.toggle('opacity-60', data.new_status === 'done');
      }
    }
    showToast(data.message || 'Step updated', 'success');
  };

  window.toggleEquipmentStatus = async function (btn, id) {
    btn.disabled = true;
    const data = await window.apiPost({ action: 'toggle_equipment_status', id });
    btn.disabled = false;
    if (!data.ok) return;
    applyBadgeMeta(btn, data.badge);
    updateUniverseProgressUI(data.progress_percent);
    updateFinancialsUI(data.financials);
    const row = btn.closest('[data-equipment-row]');
    if (row) {
      row.setAttribute('data-status', data.new_status);
      const nameEl = row.querySelector('[data-item-name]');
      if (nameEl) {
        nameEl.classList.toggle('line-through', data.new_status === 'purchased');
        nameEl.classList.toggle('opacity-65', data.new_status === 'purchased');
      }
    }
    showToast(data.message || 'Equipment updated', 'success');
  };

  window.cycleObstacleStatus = async function (btn, id) {
    btn.disabled = true;
    const data = await window.apiPost({ action: 'toggle_obstacle_status', id });
    btn.disabled = false;
    if (!data.ok) return;
    applyBadgeMeta(btn, data.badge);
    showToast(data.message || 'Obstacle updated', 'success');
  };

  window.cycleFeatureStatus = async function (btn, id) {
    btn.disabled = true;
    const data = await window.apiPost({ action: 'toggle_feature_status', id });
    btn.disabled = false;
    if (!data.ok) return;
    applyBadgeMeta(btn, data.badge);
    updateUniverseProgressUI(data.progress_percent);
    showToast(data.message || 'Feature updated', 'success');
  };

  window.toggleUniverseVisibility = async function (btn, universeId) {
    btn.disabled = true;
    const data = await window.apiPost({ action: 'toggle_universe_visibility', universe_id: universeId });
    btn.disabled = false;
    if (!data.ok) return;
    applyBadgeMeta(btn, data.badge);
    const row = btn.closest('[data-admin-univ-row]');
    if (row) {
      row.setAttribute('data-visibility', data.new_visibility);
    }
    showToast(data.message || 'Visibility updated', 'success');
  };

  window.updateUniverseStatus = async function (selectEl, universeId) {
    const status = selectEl.value;
    selectEl.disabled = true;
    const data = await window.apiPost({ action: 'update_universe_status', universe_id: universeId, status });
    selectEl.disabled = false;
    if (!data.ok) return;
    const row = selectEl.closest('[data-admin-univ-row]');
    if (row) {
      row.setAttribute('data-status', data.new_status);
    }
    showToast(data.message || 'Status updated', 'success');
  };

  window.moveUniverseCluster = async function (selectEl, universeId) {
    const clusterId = parseInt(selectEl.value || '0', 10);
    selectEl.disabled = true;
    const data = await window.apiPost({ action: 'move_universe_cluster', universe_id: universeId, cluster_id: clusterId });
    selectEl.disabled = false;
    if (data.ok) {
      showToast(data.message || 'Cluster updated', 'success');
    }
  };

  window.cyclePlanStatus = async function (btn, id) {
    btn.disabled = true;
    const data = await window.apiPost({ action: 'toggle_plan_status', id });
    btn.disabled = false;
    if (!data.ok) return;
    applyBadgeMeta(btn, data.badge);
    const row = btn.closest('[data-plan-row]');
    if (row) {
      const titleEl = row.querySelector('[data-plan-title]');
      if (titleEl) {
        titleEl.classList.toggle('line-through', data.new_status === 'done');
        titleEl.classList.toggle('opacity-60', data.new_status === 'done');
      }
    }
    showToast(data.message || 'Plan updated', 'success');
  };

  window.cyclePostVideoStatus = async function (btn, id) {
    btn.disabled = true;
    const data = await window.apiPost({ action: 'cycle_post_video_status', id });
    btn.disabled = false;
    if (!data.ok) return;
    applyBadgeMeta(btn, data.badge);
    showToast(data.message || 'Video status updated', 'success');
  };

  window.moveMediaItem = async function (id, direction) {
    const data = await window.apiPost({ action: 'reorder_media_item', id, direction });
    if (data.ok) {
      window.location.reload();
    }
  };

  window.copyShareLink = function (url) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(() => {
        showToast(currentLang() === 'en' ? 'Link copied! 🔗' : 'লিংক কপি হয়েছে! 🔗', 'success');
      }).catch(() => {
        prompt('Copy link:', url);
      });
    } else {
      prompt('Copy link:', url);
    }
  };

  window.moveRoadmapStep = async function (id, direction) {
    const data = await window.apiPost({ action: 'reorder_roadmap_step', id, direction });
    if (data.ok) {
      window.location.reload();
    }
  };

  window.saveQuickSavings = async function (form) {
    const fd = new FormData(form);
    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    const data = await window.apiPost({
      action: 'update_savings',
      universe_id: parseInt(fd.get('universe_id'), 10),
      allocated_savings: parseFloat(fd.get('allocated_savings') || '0') || 0,
      target_budget: fd.has('target_budget') ? (parseFloat(fd.get('target_budget') || '0') || 0) : null,
    });
    if (btn) btn.disabled = false;
    if (data.ok) {
      updateFinancialsUI(data.financials);
      showToast(data.message || 'Savings updated!', 'success');
      if (form.dataset.reload === '1') {
        setTimeout(() => window.location.reload(), 450);
      }
    }
    return false;
  };

  // -------------------------------------------------------------------------
  // 9. DASHBOARD FILTERING & SEARCH
  // -------------------------------------------------------------------------
  function initDashboardFilters() {
    const grid = document.getElementById('universe-grid');
    if (!grid) return;

    const searchInput = document.getElementById('dashboard-search');
    const categorySelect = document.getElementById('dashboard-category');
    const statusSelect = document.getElementById('dashboard-status');
    const tabBtns = document.querySelectorAll('[data-filter-tab]');
    const emptyState = document.getElementById('dashboard-empty');
    const countLabel = document.getElementById('visible-count');

    let activeTab = 'all';

    const applyFilters = () => {
      const q = (searchInput?.value || '').trim().toLowerCase();
      const cat = categorySelect?.value || '';
      const st = statusSelect?.value || '';

      let visible = 0;
      grid.querySelectorAll('[data-universe-card]').forEach((card) => {
        const isSpark = card.getAttribute('data-spark') === '1';
        const cardCat = card.getAttribute('data-category') || '';
        const cardStatus = card.getAttribute('data-status') || '';
        const hay = (card.getAttribute('data-search') || '').toLowerCase();

        const matchTab = activeTab === 'all'
          || (activeTab === 'core' && !isSpark)
          || (activeTab === 'sparks' && isSpark);
        const matchCat = !cat || cardCat === cat;
        const matchStatus = !st || cardStatus === st;
        const matchQ = !q || hay.includes(q);

        const show = matchTab && matchCat && matchStatus && matchQ;
        card.classList.toggle('hidden', !show);
        if (show) visible++;
      });

      if (emptyState) emptyState.classList.toggle('hidden', visible > 0);
      if (countLabel) countLabel.textContent = visible;
    };

    tabBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        tabBtns.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        activeTab = btn.getAttribute('data-filter-tab') || 'all';
        applyFilters();
      });
    });

    searchInput?.addEventListener('input', applyFilters);
    categorySelect?.addEventListener('change', applyFilters);
    statusSelect?.addEventListener('change', applyFilters);

    window.resetDashboardFilters = () => {
      if (searchInput) searchInput.value = '';
      if (categorySelect) categorySelect.value = '';
      if (statusSelect) statusSelect.value = '';
      activeTab = 'all';
      tabBtns.forEach((b) => b.classList.toggle('active', b.getAttribute('data-filter-tab') === 'all'));
      applyFilters();
    };
  }

  // -------------------------------------------------------------------------
  // 10. KEYBOARD SHORTCUTS
  // -------------------------------------------------------------------------
  function initShortcuts() {
    document.addEventListener('keydown', (e) => {
      const tag = (e.target?.tagName || '').toLowerCase();
      const typing = ['input', 'textarea', 'select'].includes(tag) || e.target?.isContentEditable;

      if (e.key === 'Escape') {
        window.closeQuickSparkModal();
        return;
      }
      if (typing) return;

      if (e.key === '/') {
        const s = document.getElementById('dashboard-search');
        if (s) {
          e.preventDefault();
          s.focus();
        }
      } else if (e.key.toLowerCase() === 'n' && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        window.openQuickSparkModal();
      }
    });
  }

  // -------------------------------------------------------------------------
  // 11. INIT ON DOM READY
  // -------------------------------------------------------------------------
  document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = (() => {
      try { return localStorage.getItem('atosh_theme') || 'dark'; } catch (e) { return 'dark'; }
    })();
    const savedLang = (() => {
      try { return localStorage.getItem('atosh_lang') || currentLang(); } catch (e) { return currentLang(); }
    })();

    applyTheme(savedTheme);
    applyLanguage(savedLang, false);
    initStarfield();
    initQuickSparkForm();
    initDashboardFilters();
    initShortcuts();
  });
})();
