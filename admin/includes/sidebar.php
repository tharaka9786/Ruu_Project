<aside class="admin-sidebar" id="adminSidebar">
  <div class="admin-sidebar__brand">
    <a href="index.php" style="display: flex; align-items: center; gap: 0.65rem;">
      <img src="../logo.png" alt="Ruu Arts">
      <span class="admin-sidebar__badge">Studio CMS</span>
    </a>
  </div>

  <nav class="admin-sidebar__nav">
    <span class="admin-nav__heading">Overview</span>
    <a href="index.php" class="admin-nav__link <?= ($activeNav === 'dashboard') ? 'active' : '' ?>">
      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg>
      <span>Dashboard</span>
    </a>

    <span class="admin-nav__heading">Communications</span>
    <a href="inquiries.php" class="admin-nav__link <?= ($activeNav === 'inquiries') ? 'active' : '' ?>">
      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
      <span>Inquiries</span>
      <?php if ($unreadInquiriesCount > 0): ?>
        <span class="admin-nav__count admin-nav__count--alert"><?= $unreadInquiriesCount ?></span>
      <?php endif; ?>
    </a>

    <a href="subscribers.php" class="admin-nav__link <?= ($activeNav === 'subscribers') ? 'active' : '' ?>">
      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
      <span>Newsletter</span>
      <?php if ($activeSubscribersCount > 0): ?>
        <span class="admin-nav__count"><?= $activeSubscribersCount ?></span>
      <?php endif; ?>
    </a>

    <span class="admin-nav__heading">Content &amp; Catalog</span>
    <a href="portfolio.php" class="admin-nav__link <?= ($activeNav === 'portfolio') ? 'active' : '' ?>">
      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
      <span>Portfolio</span>
    </a>

    <a href="store.php" class="admin-nav__link <?= ($activeNav === 'store') ? 'active' : '' ?>">
      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
      <span>Store &amp; Products</span>
    </a>

    <a href="blog.php" class="admin-nav__link <?= ($activeNav === 'blog') ? 'active' : '' ?>">
      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
      <span>Blog &amp; Articles</span>
    </a>

    <span class="admin-nav__heading">System</span>
    <a href="settings.php" class="admin-nav__link <?= ($activeNav === 'settings') ? 'active' : '' ?>">
      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
      <span>Studio Settings</span>
    </a>
  </nav>

  <div class="admin-sidebar__footer">
    <span>Ruu Arts &bull; v1.0</span>
    <span style="color: var(--clr-gold);">● Active</span>
  </div>
</aside>

