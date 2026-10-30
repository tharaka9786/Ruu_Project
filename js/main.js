import { initNavbar } from './navbar.js';
import { initHeroCollage } from './hero-collage.js';
import { initScrollReveal } from './scroll-reveal.js';
import { renderNews } from './news-data.js';
import { initPortfolioFilter } from './portfolio-filter.js';

document.addEventListener('DOMContentLoaded', async () => {
  initNavbar();
  initHeroCollage();
  await renderNews();
  initScrollReveal();
  initPortfolioFilter();
  initNewsletterForm();
});

function initNewsletterForm() {
  const form = document.getElementById('newsletterForm');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const emailInput = form.querySelector('input[type="email"]');
    const submitBtn = form.querySelector('button[type="submit"]');
    const email = emailInput ? emailInput.value.trim() : '';

    if (!email) return;

    const origBtnText = submitBtn ? submitBtn.textContent : '';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Subscribing...';
    }

    try {
      const res = await fetch('api/newsletter-subscribe.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, source: 'Homepage Dispatch Signup' })
      });
      const data = await res.json();

      let msgEl = form.querySelector('.form-feedback-msg');
      if (!msgEl) {
        msgEl = document.createElement('div');
        msgEl.className = 'form-feedback-msg';
        msgEl.style.marginTop = '1rem';
        msgEl.style.fontSize = '0.9rem';
        form.appendChild(msgEl);
      }

      if (data.success) {
        msgEl.style.color = '#BCB70C';
        msgEl.textContent = data.message || 'Thank you for subscribing to Ruu Arts!';
        form.reset();
      } else {
        msgEl.style.color = '#ef4444';
        msgEl.textContent = data.error || 'Failed to subscribe. Please try again.';
      }

      setTimeout(() => {
        if (msgEl) msgEl.textContent = '';
      }, 7000);
    } catch (err) {
      console.error('Newsletter error:', err);
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = origBtnText;
      }
    }
  });
}

function hidePreloader() {
  const preloader = document.getElementById('preloader');
  if (preloader && !preloader.classList.contains('hidden')) {
    preloader.classList.add('hidden');
  }
}

window.addEventListener('load', () => {
  setTimeout(hidePreloader, 400);
});

// Fallback in case window.load is delayed
setTimeout(hidePreloader, 2500);
