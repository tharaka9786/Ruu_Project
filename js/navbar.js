/**
 * Initializes the navbar functionality including scroll effects and mobile menu.
 */
export function initNavbar() {
  const navbar = document.querySelector('.navbar');
  const hamburger = document.querySelector('.hamburger');
  const mobileOverlay = document.querySelector('.mobile-overlay');
  const overlayLinks = document.querySelectorAll('.mobile-overlay a');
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
  // Initial check
  handleScroll();

  if (hamburger && mobileOverlay) {
    // Toggle mobile menu
    hamburger.addEventListener('click', () => {
      const isActive = hamburger.classList.contains('active');
      hamburger.classList.toggle('active');
      mobileOverlay.classList.toggle('active');
      
      // Lock/unlock body scroll
      if (!isActive) {
        body.style.overflow = 'hidden';
      } else {
        body.style.overflow = '';
      }
    });

    // Close mobile menu on link click
    overlayLinks.forEach(link => {
      link.addEventListener('click', () => {
        hamburger.classList.remove('active');
        mobileOverlay.classList.remove('active');
        body.style.overflow = '';
      });
    });
  }
}
