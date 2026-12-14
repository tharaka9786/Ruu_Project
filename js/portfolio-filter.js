// js/portfolio-filter.js
export function initPortfolioFilter() {
  const filterBtns = document.querySelectorAll('.port-filter__btn');
  const items = Array.from(document.querySelectorAll('.port-item'));
  const seeMoreContainer = document.getElementById('portSeeMoreContainer');
  const seeMoreBtn = document.getElementById('portSeeMoreBtn');

  if (!filterBtns.length) return;

  const LIMIT = 100;
  let currentCategory = 'all';
  let currentlyShowing = LIMIT;

  function updateGrid() {
    let matchCount = 0;
    let visibleCount = 0;

    items.forEach(item => {
      const isMatch = currentCategory === 'all' || item.dataset.category === currentCategory;
      if (isMatch) {
        matchCount++;
        if (visibleCount < currentlyShowing) {
          item.classList.remove('hidden');
          visibleCount++;
        } else {
          item.classList.add('hidden');
        }
      } else {
        item.classList.add('hidden');
      }
    });

    if (seeMoreContainer) {
      if (matchCount > currentlyShowing) {
        seeMoreContainer.style.display = 'block';
      } else {
        seeMoreContainer.style.display = 'none';
      }
    }
  }

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      // Update active button
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      currentCategory = btn.dataset.filter;
      currentlyShowing = LIMIT;
      updateGrid();
    });
  });

  if (seeMoreBtn) {
    seeMoreBtn.addEventListener('click', () => {
      currentlyShowing += LIMIT;
      updateGrid();
    });
  }

  // Initial load
  updateGrid();

  // Lightbox
  const lightbox = document.getElementById('portLightbox');
  const lightboxImg = document.getElementById('portLightboxImg');
  const lightboxClose = document.getElementById('portLightboxClose');

  if (!lightbox) return;

  items.forEach(item => {
    item.addEventListener('click', () => {
      const img = item.querySelector('img');
      if (!img || !lightboxImg) return;
      const fullSrc = img.dataset.full || img.currentSrc || img.src;
      lightboxImg.alt = img.alt || 'Ruu Arts Portfolio Piece';
      lightboxImg.onerror = () => {
        lightboxImg.onerror = null;
        if (lightboxImg.src !== img.src) {
          lightboxImg.src = img.src;
        }
      };
      lightboxImg.src = fullSrc;
      lightbox.classList.add('active');
      document.body.style.overflow = 'hidden';
    });
  });

  if (lightboxClose) {
    lightboxClose.addEventListener('click', closeLightbox);
  }
  lightbox.addEventListener('click', e => {
    if (e.target === lightbox) closeLightbox();
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeLightbox();
  });

  function closeLightbox() {
    lightbox.classList.remove('active');
    document.body.style.overflow = '';
  }
}
