<?php
$pageTitle = 'Executive Dashboard';
$activeNav  = 'dashboard';
require_once __DIR__ . '/includes/header.php';

// Fetch KPI statistics
$stats = [
    'new_inquiries' => (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn(),
    'subscribers'   => (int) $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn(),
    'portfolio'     => (int) $pdo->query("SELECT COUNT(*) FROM portfolio_items")->fetchColumn(),
    'products'      => (int) $pdo->query("SELECT COUNT(*) FROM store_products WHERE in_stock = 1")->fetchColumn(),
];

// Fetch recent 5 inquiries
$recentInquiries = $pdo->query("SELECT * FROM inquiries ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Fetch recent 4 portfolio items
$recentPortfolio = $pdo->query("SELECT * FROM portfolio_items ORDER BY created_at DESC LIMIT 4")->fetchAll();
?>

<!-- ─── STATS KPI GRID ──────────────────────────────────────── -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">New Inquiries</span>
      <svg class="stat-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
    </div>
    <div class="stat-card__value"><?= $stats['new_inquiries'] ?></div>
    <div class="stat-card__footer">
      <a href="inquiries.php" style="color: var(--clr-gold); text-decoration: underline;">Review Inbox &rarr;</a>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Newsletter Subscribers</span>
      <svg class="stat-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
    </div>
    <div class="stat-card__value"><?= $stats['subscribers'] ?></div>
    <div class="stat-card__footer">
      <span>Verified collector &amp; reader contacts</span>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Portfolio Works</span>
      <svg class="stat-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
    </div>
    <div class="stat-card__value"><?= $stats['portfolio'] ?></div>
    <div class="stat-card__footer">
      <span>Published across 9 art disciplines</span>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Store Collections</span>
      <svg class="stat-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
    </div>
    <div class="stat-card__value"><?= $stats['products'] ?></div>
    <div class="stat-card__footer">
      <span>Active prints, apparel &amp; design objects</span>
    </div>
  </div>
</div>

<!-- ─── QUICK ACTIONS ───────────────────────────────────────── -->
<div class="admin-card" style="margin-bottom: 2rem;">
  <div class="admin-card__header">
    <h2 class="admin-card__title">Quick Studio Actions</h2>
  </div>
  <div class="admin-card__body">
    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
      <a href="portfolio.php?action=add" class="btn btn--primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        <span>Add Portfolio Artwork</span>
      </a>

      <a href="store.php?action=add" class="btn btn--secondary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        <span>Add Store Product</span>
      </a>

      <a href="blog.php?action=add" class="btn btn--secondary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
        <span>Draft New Article</span>
      </a>

      <a href="subscribers.php?export=csv" class="btn btn--secondary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
        <span>Export Subscribers CSV</span>
      </a>
    </div>
  </div>
</div>

<!-- ─── RECENT INQUIRIES TABLE ──────────────────────────────── -->
<div class="admin-card">
  <div class="admin-card__header">
    <h2 class="admin-card__title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
      <span>Recent Client Inquiries</span>
    </h2>
    <div class="admin-card__actions">
      <a href="inquiries.php" class="btn btn--secondary btn--sm">View All Inquiries &rarr;</a>
    </div>
  </div>
  <div class="admin-card__body admin-card__body--flush">
    <div class="admin-table-wrapper">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Name</th>
            <th>Email</th>
            <th>Category</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentInquiries)): ?>
            <tr>
              <td colspan="6" style="text-align: center; color: var(--clr-faint); padding: 2.5rem;">
                No inquiries received yet. Submissions from the contact form will appear here.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($recentInquiries as $inq): ?>
              <tr>
                <td><?= date('M j, Y — H:i', strtotime($inq['created_at'])) ?></td>
                <td><strong><?= htmlspecialchars($inq['full_name']) ?></strong></td>
                <td>
                  <a href="mailto:<?= htmlspecialchars($inq['email']) ?>" style="color: var(--clr-gold);">
                    <?= htmlspecialchars($inq['email']) ?>
                  </a>
                </td>
                <td><span style="color: var(--clr-muted);"><?= htmlspecialchars($inq['category']) ?></span></td>
                <td>
                  <span class="badge badge--<?= htmlspecialchars($inq['status']) ?>">
                    <?= htmlspecialchars(str_replace('_', ' ', $inq['status'])) ?>
                  </span>
                </td>
                <td>
                  <a href="inquiries.php?id=<?= $inq['id'] ?>" class="btn btn--secondary btn--sm">
                    View &amp; Reply &rarr;
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ─── RECENT PORTFOLIO SHOWCASE ───────────────────────────── -->
<div class="admin-card">
  <div class="admin-card__header">
    <h2 class="admin-card__title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
      <span>Featured Portfolio Pieces</span>
    </h2>
    <div class="admin-card__actions">
      <a href="portfolio.php" class="btn btn--secondary btn--sm">Manage All Works &rarr;</a>
    </div>
  </div>
  <div class="admin-card__body">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
      <?php foreach ($recentPortfolio as $item): ?>
        <div style="background: rgba(0,0,0,0.3); border: 1px solid var(--admin-border); border-radius: var(--radius-sm); overflow: hidden;">
          <div style="height: 140px; overflow: hidden; background: #000;">
            <img src="../<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
          </div>
          <div style="padding: 0.75rem;">
            <div style="font-size: 0.85rem; font-weight: 500; color: var(--clr-cream); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
              <?= htmlspecialchars($item['title']) ?>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.35rem; font-size: 0.75rem; color: var(--clr-muted);">
              <span><?= strtoupper(htmlspecialchars($item['category'])) ?></span>
              <span style="color: var(--clr-gold);"><?= $item['is_featured'] ? '★ Featured' : '' ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

