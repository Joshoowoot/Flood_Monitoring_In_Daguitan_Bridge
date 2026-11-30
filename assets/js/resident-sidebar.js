(function () {
  var sidebar = document.getElementById('residentSidebar');
  var toggle = document.getElementById('residentSidebarToggle');
  var closeButton = document.getElementById('residentSidebarClose');
  var backdrop = document.getElementById('residentSidebarBackdrop');

  if (!sidebar || !toggle || !backdrop) return;

  var main = sidebar.closest('main');
  if (main && backdrop.parentElement !== main) {
    main.insertBefore(backdrop, main.firstChild);
  }

  if (!closeButton) {
    closeButton = null;
  }

  var bottomNavLinks = document.querySelectorAll('.resident-dashboard .bottom-nav a[href^="#"]');
  var topbar = document.querySelector('.topbar');
  var nav = sidebar.querySelector('.resident-sidebar__nav');

  var sidebarIcons = {
    dashboard: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5.5 9v11h13V9M9.5 20v-6h5v6"/></svg>',
    bag: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/><rect x="4" y="7" width="16" height="14" rx="2"/><path d="M12 11v6M9 14h6"/></svg>',
    centers: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>',
    announcements: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3.5h14a2 2 0 0 1 2 2v15H7a2 2 0 0 1-2-2z"/><path d="M5 18.5a2 2 0 0 0 2 2M9 8h8M9 12h8M9 16h5"/></svg>',
    reports: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4M12 16h.01"/></svg>',
    profile: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/></svg>',
    help: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.8 9a2.3 2.3 0 1 1 3.5 2c-.9.5-1.3 1.1-1.3 2"/><path d="M12 16h.01"/></svg>'
  };

  if (nav && !nav.previousElementSibling?.classList?.contains('resident-sidebar__nav-label')) {
    var navLabel = document.createElement('p');
    navLabel.className = 'resident-sidebar__nav-label';
    navLabel.textContent = 'Resident tools';
    nav.parentElement.insertBefore(navLabel, nav);
  }

  if (nav) {
    nav.querySelectorAll('a').forEach(function (link) {
      var href = link.getAttribute('href') || '';
      var icon = 'dashboard';
      if (href.indexOf('/go-bag') !== -1) icon = 'bag';
      if (href.indexOf('/evacuation-centers') !== -1) icon = 'centers';
      if (href.indexOf('/announcements') !== -1) icon = 'announcements';
      if (href.indexOf('/reports') !== -1) icon = 'reports';
      if (href.indexOf('/profile') !== -1) icon = 'profile';
      if (href.indexOf('/help') !== -1) icon = 'help';
      if (!link.querySelector('.resident-sidebar__item-icon')) {
        var iconWrap = document.createElement('span');
        iconWrap.className = 'resident-sidebar__item-icon';
        iconWrap.innerHTML = sidebarIcons[icon];
        link.insertBefore(iconWrap, link.firstChild);
      }
    });
  }

  if (!sidebar.querySelector('.resident-sidebar__emergency')) {
    var emergency = document.createElement('div');
    emergency.className = 'resident-sidebar__emergency';
    emergency.innerHTML = '<span class="resident-sidebar__emergency-dot" aria-hidden="true"></span><div><strong>Emergency guidance</strong><span>Follow MDRRMO instructions</span></div>';
    var signout = sidebar.querySelector('.resident-sidebar__signout');
    sidebar.insertBefore(emergency, signout);
  }

  function updateHeaderHeight() {
    if (topbar) {
      document.documentElement.style.setProperty(
        '--resident-header-height',
        Math.ceil(topbar.getBoundingClientRect().height) + 'px'
      );
    }
  }

  function updateBottomNavigation() {
    var activeHash = window.location.hash || '#home';
    bottomNavLinks.forEach(function (link) {
      var active = link.getAttribute('href') === activeHash;
      link.classList.toggle('is-active', active);
      if (active) {
        link.setAttribute('aria-current', 'page');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  }

  function setOpen(open, restoreFocus) {
    sidebar.classList.toggle('is-open', open);
    document.body.classList.toggle('resident-nav-open', open);
    backdrop.hidden = !open;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close resident navigation' : 'Open resident navigation');
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) {
      var firstLink = sidebar.querySelector('.resident-sidebar__nav a');
      if (firstLink) firstLink.focus();
    } else if (restoreFocus !== false) {
      toggle.focus();
    }
  }

  toggle.addEventListener('click', function () {
    setOpen(!sidebar.classList.contains('is-open'));
  });
  if (closeButton) {
    closeButton.addEventListener('click', function () {
      setOpen(false);
    });
  }
  bottomNavLinks.forEach(function (link) {
    link.addEventListener('click', function () {
      bottomNavLinks.forEach(function (item) {
        item.classList.remove('is-active');
        item.removeAttribute('aria-current');
      });
      link.classList.add('is-active');
      link.setAttribute('aria-current', 'page');
    });
  });
  window.addEventListener('hashchange', updateBottomNavigation);
  window.addEventListener('resize', updateHeaderHeight);
  updateHeaderHeight();
  updateBottomNavigation();
  backdrop.addEventListener('click', function () {
    setOpen(false);
  });
  sidebar.querySelectorAll('.resident-sidebar__nav a, .resident-sidebar__signout').forEach(function (link) {
    link.addEventListener('click', function () {
      setOpen(false);
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && sidebar.classList.contains('is-open')) setOpen(false);
  });
  window.addEventListener('resize', function () {
    if (window.innerWidth >= 1024 && sidebar.classList.contains('is-open')) setOpen(false, false);
  });
})();
