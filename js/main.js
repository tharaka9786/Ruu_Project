import { initNavbar } from './navbar.js';
import { initHeroCollage } from './hero-collage.js';
import { initScrollReveal } from './scroll-reveal.js';
import { renderNews } from './news-data.js';
import { initPortfolioFilter } from './portfolio-filter.js';

document.addEventListener('DOMContentLoaded', () => {
  initNavbar();
  initHeroCollage();
  initScrollReveal();
  renderNews();
  initPortfolioFilter();
});

window.addEventListener('load', () => {
  const preloader = document.getElementById('preloader');
  if (preloader) {
    // Slight delay so the animation is always visible briefly
    setTimeout(() => {
      preloader.classList.add('hidden');
    }, 500);
  }
});
