/**
 * Initializes the navbar functionality including scroll effects and mobile menu.
 */
export function initNavbar() {
  const navbar = document.querySelector('.navbar');
  const hamburger = document.querySelector('.hamburger');
  const mobileOverlay = document.querySelector('.mobile-overlay');
  const rootEl = document.documentElement;
  const body = document.body;

  if (!navbar) return;

  // Handle scroll effect
  const handleScroll = () => {
    if (window.scrollY > 50) {
      navbar.classList.add('scrolled');
    } else {
      navbar.classList.remove('scrolled');
    }
  };

  window.addEventListener('scroll', handleScroll, { passive: true });
  handleScroll();

  // Mark current page link active uniformly across desktop & mobile navbars
  const currentFile = (window.location.pathname.split('/').pop() || 'index.html').toLowerCase();
  document.querySelectorAll('.navbar__links a, .mobile-overlay a').forEach((link) => {
    const href = (link.getAttribute('href') || '').split('#')[0].split('?')[0].toLowerCase();
    if (href && href === currentFile) {
      link.classList.add('active');
    } else if (href && href !== currentFile) {
      link.classList.remove('active');
    }
  });

  if (!hamburger || !mobileOverlay) return;

  // Enhance .mobile-dropdown blocks so only main topics show initially
  // and secondary topics expand inside a smooth dropdown accordion.
  const dropdowns = mobileOverlay.querySelectorAll('.mobile-dropdown');
  dropdowns.forEach((dropdown) => {
    if (dropdown.querySelector('.mobile-dropdown__row')) return;
    const mainLink = dropdown.querySelector(':scope > a');
    const menu = dropdown.querySelector(':scope > .mobile-dropdown-menu');
    if (!mainLink || !menu) return;

    const row = document.createElement('div');
    row.className = 'mobile-dropdown__row';

    const toggleBtn = document.createElement('button');
    toggleBtn.type = 'button';
    toggleBtn.className = 'mobile-dropdown__toggle';
    toggleBtn.setAttribute('aria-expanded', 'false');
    toggleBtn.setAttribute('aria-label', `Toggle ${mainLink.textContent.trim()} submenu`);
    toggleBtn.innerHTML =
      '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>';

    dropdown.insertBefore(row, mainLink);
    row.appendChild(mainLink);
    row.appendChild(toggleBtn);

    toggleBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !dropdown.classList.contains('open');

      dropdowns.forEach((other) => {
        if (other !== dropdown) {
          other.classList.remove('open');
          const otherBtn = other.querySelector('.mobile-dropdown__toggle');
          if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
        }
      });

      dropdown.classList.toggle('open', willOpen);
      toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  });

  const closeAllDropdowns = () => {
    dropdowns.forEach((dropdown) => {
      dropdown.classList.remove('open');
      const btn = dropdown.querySelector('.mobile-dropdown__toggle');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  };

  const setMenuOpen = (isOpen) => {
    hamburger.classList.toggle('active', isOpen);
    hamburger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    mobileOverlay.classList.toggle('active', isOpen);
    rootEl.classList.toggle('nav-open', isOpen);
    body.classList.toggle('nav-open', isOpen);
    if (!isOpen) {
      closeAllDropdowns();
    }
  };

  hamburger.addEventListener('click', () => {
    setMenuOpen(!hamburger.classList.contains('active'));
  });

  // Close mobile menu when any navigation link is clicked
  mobileOverlay.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      setMenuOpen(false);
    });
  });

  // Close on Escape key or when switching back to desktop breakpoint
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && mobileOverlay.classList.contains('active')) {
      setMenuOpen(false);
    }
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 768 && mobileOverlay.classList.contains('active')) {
      setMenuOpen(false);
    }
  });
}
