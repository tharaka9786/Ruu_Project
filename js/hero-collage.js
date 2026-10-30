/**
 * Initializes the hero collage animation and responsive columns.
 */
export function initHeroCollage() {
  const collageContainer = document.querySelector('.hero__collage');
  if (!collageContainer) return;

  const totalImages = 24;
  const imagePaths = Array.from({ length: totalImages }, (_, i) => {
    const num = String(i + 1).padStart(2, '0');
    return `assets/images/hero/hero-${num}.jpg`;
  });

  // Check prefers-reduced-motion
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (prefersReducedMotion) {
    collageContainer.classList.add('reduced-motion');
  }

  let currentColumns = 0;

  const getColumnCount = () => {
    const width = window.innerWidth;
    if (width < 768) return 3;
    if (width < 1024) return 4;
    return 5;
  };

  const buildCollage = () => {
    const cols = getColumnCount();
    if (cols === currentColumns) return;
    
    currentColumns = cols;
    collageContainer.innerHTML = '';
    
    // Distribute images
    const imagesPerCol = Math.ceil(totalImages / cols);
    const columns = Array.from({ length: cols }, () => []);
    
    imagePaths.forEach((path, index) => {
      columns[index % cols].push(path);
    });

    columns.forEach((colImages, colIndex) => {
      const colDiv = document.createElement('div');
      colDiv.className = 'hero__column';
      
      const innerDiv = document.createElement('div');
      innerDiv.className = 'hero__column-inner';

      // To make infinite scroll seamless, we duplicate the images
      const imagesToRender = [...colImages, ...colImages];
      
      imagesToRender.forEach(src => {
        const img = document.createElement('img');
        img.src = src;
        img.alt = 'Ruu Arts photography portfolio piece';
        
        // Eager load first 3 columns, lazy load rest
        if (colIndex < 3) {
          img.loading = 'eager';
        } else {
          img.loading = 'lazy';
        }
        
        innerDiv.appendChild(img);
      });

      colDiv.appendChild(innerDiv);
      collageContainer.appendChild(colDiv);
    });
  };

  buildCollage();

  // Rebuild on resize with debounce
  let resizeTimer;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      buildCollage();
    }, 150);
  });
}
