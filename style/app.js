/*
 * 云监控 · Aurora UI 交互
 * 主题切换、移动端抽屉、密码可见性、任务筛选、表单防重复提交。
 * 不改变任何路由、参数或数据接口。
 */
(function () {
  'use strict';

  var doc = document;
  var root = doc.documentElement;

  /* ---------- 主题 ---------- */
  function currentTheme() {
    return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  }
  function applyTheme(theme) {
    root.setAttribute('data-theme', theme);
    try { localStorage.setItem('wj-theme', theme); } catch (e) {}
    var meta = doc.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#0b0d14' : '#f6f7fb');
    var buttons = doc.querySelectorAll('[data-theme-toggle]');
    for (var i = 0; i < buttons.length; i++) {
      buttons[i].setAttribute('aria-label', theme === 'dark' ? '切换浅色模式' : '切换深色模式');
    }
  }
  function toggleTheme() {
    applyTheme(currentTheme() === 'dark' ? 'light' : 'dark');
  }
  function bindThemeToggles() {
    var buttons = doc.querySelectorAll('[data-theme-toggle]');
    for (var i = 0; i < buttons.length; i++) {
      buttons[i].addEventListener('click', toggleTheme);
    }
  }

  /* ---------- 移动端侧栏 ---------- */
  function openSidebar(open) {
    doc.body.classList.toggle('sidebar-open', open);
    var trigger = doc.querySelector('[data-sidebar-toggle]');
    if (trigger) trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  function bindSidebar() {
    var openers = doc.querySelectorAll('[data-sidebar-toggle]');
    var closers = doc.querySelectorAll('[data-sidebar-close]');
    for (var i = 0; i < openers.length; i++) {
      openers[i].addEventListener('click', function () { openSidebar(true); });
    }
    for (var j = 0; j < closers.length; j++) {
      closers[j].addEventListener('click', function () { openSidebar(false); });
    }
    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        openSidebar(false);
        closeAccountMenus();
        closeGuestMenu();
      }
    });
  }

  /* ---------- 登录用户菜单 ---------- */
  function closeAccountMenus() {
    var menus = doc.querySelectorAll('.account-menu[open]');
    for (var i = 0; i < menus.length; i++) menus[i].removeAttribute('open');
  }
  function bindAccountMenus() {
    var menus = doc.querySelectorAll('.account-menu');
    for (var i = 0; i < menus.length; i++) {
      (function (menu) {
        menu.addEventListener('toggle', function () {
          if (!menu.open) return;
          for (var j = 0; j < menus.length; j++) if (menus[j] !== menu) menus[j].removeAttribute('open');
        });
      })(menus[i]);
    }
    doc.addEventListener('click', function (e) {
      var inside = e.target.closest && e.target.closest('.account-menu');
      if (!inside) closeAccountMenus();
    });
  }

  /* ---------- 登录前移动菜单 ---------- */
  function closeGuestMenu() {
    var nav = doc.querySelector('.site-nav');
    if (nav) nav.classList.remove('open');
  }
  function bindGuestMenu() {
    var toggle = doc.querySelector('[data-guest-menu]');
    var nav = doc.querySelector('.site-nav');
    if (!toggle || !nav) return;
    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      nav.classList.toggle('open');
    });
    doc.addEventListener('click', function (e) {
      if (!nav.contains(e.target) && !toggle.contains(e.target)) closeGuestMenu();
    });
  }

  /* ---------- 密码显示切换 ---------- */
  function bindPasswordToggles() {
    var buttons = doc.querySelectorAll('[data-password-toggle]');
    for (var i = 0; i < buttons.length; i++) {
      (function (btn) {
        btn.addEventListener('click', function () {
          var input = doc.getElementById(btn.getAttribute('data-target'));
          if (!input) return;
          var show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          btn.setAttribute('aria-label', show ? '隐藏密码' : '显示密码');
          btn.classList.toggle('is-visible', show);
        });
      })(buttons[i]);
    }
  }

  /* ---------- 自定义监控频率 ---------- */
  function bindFrequencyControls() {
    var selects = doc.querySelectorAll('[data-frequency-select]');
    for (var i = 0; i < selects.length; i++) {
      (function (sel) {
        var wrap = doc.getElementById(sel.getAttribute('data-custom-target') + '-wrap');
        var input = doc.getElementById(sel.getAttribute('data-custom-target'));
        if (!wrap || !input) return;
        function sync() {
          var custom = sel.value === 'custom';
          wrap.classList.toggle('is-visible', custom);
          input.required = custom;
          if (custom && !input.value) input.value = input.getAttribute('min') || '';
        }
        sel.addEventListener('change', sync);
        sync();
      })(selects[i]);
    }
  }

  /* ---------- 任务筛选 ---------- */
  function bindTaskFilters() {
    var input = doc.querySelector('[data-task-filter]');
    var rows = doc.querySelectorAll('[data-task-row]');
    if (!rows.length) return;
    var chips = doc.querySelectorAll('[data-status-filter]');
    var activeStatus = 'all';

    function apply() {
      var q = input ? (input.value || '').trim().toLowerCase() : '';
      for (var i = 0; i < rows.length; i++) {
        var row = rows[i];
        var text = (row.getAttribute('data-search') || row.textContent || '').toLowerCase();
        var status = row.getAttribute('data-status') || '';
        var matchText = !q || text.indexOf(q) !== -1;
        var matchStatus = activeStatus === 'all' || status === activeStatus;
        row.style.display = matchText && matchStatus ? '' : 'none';
      }
    }
    if (input) input.addEventListener('input', apply);
    for (var i = 0; i < chips.length; i++) {
      (function (chip) {
        chip.addEventListener('click', function () {
          activeStatus = chip.getAttribute('data-status-filter');
          for (var j = 0; j < chips.length; j++) chips[j].classList.toggle('active', chips[j] === chip);
          apply();
        });
      })(chips[i]);
    }
  }

  /* ---------- 危险操作与表单防重复 ---------- */
  function bindForms() {
    var dangerRe = /(my=del(&|$)|my=del_ok|my=qk2|my=jobs_ok|my=users_ok|my=sysall_ok|my=qlrw_ok)/;
    doc.addEventListener('click', function (e) {
      var t = e.target;
      while (t && t.tagName !== 'A') t = t.parentNode;
      if (!t) return;
      var href = t.getAttribute('href') || '';
      if (!dangerRe.test(href) || t.getAttribute('onclick')) return;
      if (!window.confirm('该操作不可恢复，确定继续吗？')) {
        e.preventDefault();
        e.stopPropagation();
        return false;
      }
    }, false);

    var forms = doc.getElementsByTagName('form');
    for (var i = 0; i < forms.length; i++) {
      (function (f) {
        f.addEventListener('submit', function (e) {
          var btn = f.querySelector('[type=submit]');
          if (!btn) return;
          if (btn.getAttribute('data-busy') === '1') {
            e.preventDefault();
            return false;
          }
          btn.setAttribute('data-busy', '1');
          var old = btn.value || btn.innerHTML;
          var label = btn.getAttribute('data-busy-label') || '处理中…';
          if (btn.tagName === 'INPUT') btn.value = label; else btn.innerHTML = label;
          btn.style.opacity = '.72';
          btn.setAttribute('aria-busy', 'true');
          setTimeout(function () {
            btn.removeAttribute('data-busy');
            if (btn.tagName === 'INPUT') btn.value = old; else btn.innerHTML = old;
            btn.style.opacity = '';
            btn.removeAttribute('aria-busy');
          }, 5000);
        }, false);
      })(forms[i]);
    }
  }

  /* ---------- 旧表单控件兜底 ---------- */
  function normalizeControls() {
    var ignore = /(^|\s)(btn|form-control|form-check-input)(\s|$)/;
    var all = doc.querySelectorAll('input,textarea,select');
    for (var i = 0; i < all.length; i++) {
      var el = all[i];
      var type = (el.type || '').toLowerCase();
      if (type === 'hidden' || type === 'submit' || type === 'button' || type === 'checkbox' || type === 'radio' || type === 'file' || type === 'image') continue;
      if (!ignore.test(el.className || '')) el.classList.add('form-control');
    }
  }

  /* ---------- 空表格提示 ---------- */
  function normalizeTables() {
    var tables = doc.querySelectorAll('table.table');
    for (var i = 0; i < tables.length; i++) {
      var tb = tables[i].tBodies[0];
      if (tb && tb.rows.length === 0 && !tables[i].getAttribute('data-empty-ready')) {
        var cols = tables[i].tHead ? tables[i].tHead.rows[0].cells.length : 1;
        var tr = tb.insertRow(0);
        var td = tr.insertCell(0);
        td.colSpan = cols;
        td.innerHTML = '<div class="empty-state"><div class="empty-icon">◌</div><p>暂无数据</p></div>';
        tables[i].setAttribute('data-empty-ready', '1');
      }
    }
  }

  /* ---------- 初始化 ---------- */
  function ready(fn) {
    if (doc.readyState !== 'loading') fn();
    else if (doc.addEventListener) doc.addEventListener('DOMContentLoaded', fn);
    else doc.attachEvent('onreadystatechange', function () { if (doc.readyState === 'complete') fn(); });
  }

  ready(function () {
    var initialTheme = currentTheme();
    var metaInit = doc.querySelector('meta[name="theme-color"]');
    if (metaInit) metaInit.setAttribute('content', initialTheme === 'dark' ? '#0b0d14' : '#f6f7fb');
    var themeButtons = doc.querySelectorAll('[data-theme-toggle]');
    for (var ti = 0; ti < themeButtons.length; ti++) themeButtons[ti].setAttribute('aria-label', initialTheme === 'dark' ? '切换浅色模式' : '切换深色模式');
    bindThemeToggles();
    bindSidebar();
    bindAccountMenus();
    bindGuestMenu();
    bindPasswordToggles();
    bindFrequencyControls();
    bindTaskFilters();
    bindForms();
    normalizeControls();
    normalizeTables();

    /* 桌面端点击侧栏导航无刷新关闭抽屉 */
    var sideLinks = doc.querySelectorAll('.side-link');
    for (var i = 0; i < sideLinks.length; i++) {
      sideLinks[i].addEventListener('click', function () { openSidebar(false); });
    }
  });
})();