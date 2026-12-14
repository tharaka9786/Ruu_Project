/**
 * News and Blog Articles data and dynamic rendering logic for Ruu Arts.
 * Dynamically synchronizes content with the PHP backend (`api/news-articles.php`)
 * or `blog.html`, with resilient fallback data and strict XSS/URL protection.
 */

export const blogArticles = [
  {
    id: 1,
    chapter: 'CHAPTER 01',
    category: 'STUDIO LIGHTING',
    title: 'Mastering the Photographic Studio',
    date: 'Oct 3, 2026',
    image: 'assets/blog-post-01.jpg',
    excerpt: 'An Essential Guide to Lighting Hardware, Modifiers, and Studio Ergonomics.',
    link: 'https://ruuart.blogspot.com/2026/10/mastering-photographic-studio.html'
  },
  {
    id: 2,
    chapter: 'CHAPTER 02',
    category: 'OPTICAL TECHNIQUES',
    title: 'Mastering High Dynamic Range (HDR) Photography',
    date: 'Oct 3, 2026',
    image: 'assets/blog-post-02.jpg',
    excerpt: 'A Professional Guide to Physics, Technique, and Post-Processing.',
    link: 'https://ruuart.blogspot.com/2026/10/mastering-high-dynamic-range-hdr.html'
  },
  {
    id: 3,
    chapter: 'CHAPTER 03',
    category: 'KINETIC PHYSICS',
    title: 'The Science, Art, and Temporal Reality of Stroboscopic Photography',
    date: 'Oct 3, 2026',
    image: 'assets/blog-post-03.jpg',
    excerpt: 'Capturing the Poetry of High-Speed Multi-Flash Photography & Movement Science.',
    link: 'https://ruuart.blogspot.com/2026/10/the-science-art-and-temporal-reality-of.html'
  }
];

export const newsItems = blogArticles;

/**
 * Validates URLs to prevent XSS via javascript:, data:, or vbscript: URIs.
 * Allows http/https URLs and safe local relative paths.
 */
function sanitizeSafeUrl(rawUrl, fallback = 'blog.html') {
  if (typeof rawUrl !== 'string') return fallback;
  const trimmed = rawUrl.trim();
  if (!trimmed) return fallback;

  // Reject control characters or protocol-relative external URLs
  if (/[\u0000-\u001F\u007F]/.test(trimmed) || trimmed.startsWith('//')) {
    return fallback;
  }

  // Safe relative path (no URI scheme)
  if (!/^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(trimmed)) {
    return trimmed;
  }

  try {
    const parsed = new URL(trimmed, window.location.origin);
    if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
      return parsed.href;
    }
  } catch {
    return fallback;
  }
  return fallback;
}

/**
 * Renders the blog content dynamically under the 'News & Articles' section
 * using safe DOM node construction (no dynamic HTML string interpolation).
 */
export async function renderNews() {
  const newsGrid = document.querySelector('.news-grid');
  if (!newsGrid) return;

  let items = [];

  // 1. Fetch live published articles from Backend API
  try {
    const apiRes = await fetch('api/news-articles.php');
    if (apiRes.ok) {
      const data = await apiRes.json();
      if (data && data.success && Array.isArray(data.articles) && data.articles.length > 0) {
        items = data.articles;
      }
    }
  } catch {
    // API unavailable; continue to blog.html parse fallback
  }

  // 2. Fallback: parse static blog.html
  if (items.length === 0) {
    try {
      const res = await fetch('blog.html');
      if (res.ok) {
        const htmlText = await res.text();
        const parser = new DOMParser();
        const doc = parser.parseFromString(htmlText, 'text/html');
        const postElements = doc.querySelectorAll('.blog-list .blog-post');

        if (postElements.length > 0) {
          postElements.forEach((post, index) => {
            const titleEl = post.querySelector('.blog-post__title');
            const title = titleEl ? titleEl.textContent.replace(/\s+/g, ' ').trim() : `Article 0${index + 1}`;

            const descEl = post.querySelector('.blog-post__desc');
            const excerpt = descEl ? descEl.textContent.trim() : '';

            const imgEl = post.querySelector('.blog-post__bg');
            const image = imgEl ? (imgEl.getAttribute('src') || '') : 'assets/blog-post-01.jpg';

            const link = post.getAttribute('href') || 'blog.html';

            const labelEl = post.querySelector('.blog-post__label');
            const chapter = labelEl ? labelEl.textContent.trim() : `CHAPTER 0${index + 1}`;

            const date = post.getAttribute('data-date') || 'Oct 3, 2026';

            items.push({ id: index + 1, chapter, title, excerpt, image, link, date });
          });
        }
      }
    } catch {
      console.info('Live sync from blog.html used embedded blog articles fallback.');
    }
  }

  // 3. Embedded fallback
  if (!items || items.length === 0) {
    items = blogArticles;
  }

  // Adjust grid layout classes according to article count
  newsGrid.classList.remove('news-grid--3', 'news-grid--4');
  if (items.length === 3) {
    newsGrid.classList.add('news-grid--3');
  } else if (items.length >= 4) {
    newsGrid.classList.add('news-grid--4');
  }

  const fragment = document.createDocumentFragment();

  items.forEach((item) => {
    const safeLink = sanitizeSafeUrl(item.link, 'blog.html');
    const safeImage = sanitizeSafeUrl(item.image, 'assets/blog-post-01.jpg');
    const isExternal = /^https?:\/\//i.test(safeLink) && !safeLink.startsWith(window.location.origin);
    const titleText = String(item.title || 'Untitled Article');
    const chapterText = item.chapter ? String(item.chapter) : '';
    const dateText = item.date ? String(item.date) : '';
    const excerptText = item.excerpt ? String(item.excerpt) : '';

    const article = document.createElement('article');
    article.className = 'news-card';
    article.setAttribute('data-reveal', '');

    const imgLink = document.createElement('a');
    imgLink.href = safeLink;
    if (isExternal) {
      imgLink.target = '_blank';
      imgLink.rel = 'noopener noreferrer';
    }
    imgLink.className = 'news-card__img-link';
    imgLink.setAttribute('aria-label', titleText);

    const imgWrap = document.createElement('div');
    imgWrap.className = 'news-card__image';

    const img = document.createElement('img');
    img.src = safeImage;
    img.alt = titleText;
    img.loading = 'lazy';
    imgWrap.appendChild(img);

    if (chapterText) {
      const badge = document.createElement('span');
      badge.className = 'news-card__badge';
      badge.textContent = chapterText;
      imgWrap.appendChild(badge);
    }

    imgLink.appendChild(imgWrap);
    article.appendChild(imgLink);

    const body = document.createElement('div');
    body.className = 'news-card__body';

    const time = document.createElement('time');
    time.className = 'news-card__date';
    time.textContent = dateText;
    body.appendChild(time);

    const h3 = document.createElement('h3');
    h3.className = 'news-card__title';
    const titleLink = document.createElement('a');
    titleLink.href = safeLink;
    if (isExternal) {
      titleLink.target = '_blank';
      titleLink.rel = 'noopener noreferrer';
    }
    titleLink.className = 'news-card__title-link';
    titleLink.textContent = titleText;
    h3.appendChild(titleLink);
    body.appendChild(h3);

    if (excerptText) {
      const p = document.createElement('p');
      p.className = 'news-card__excerpt';
      p.textContent = excerptText;
      body.appendChild(p);
    }

    const readLink = document.createElement('a');
    readLink.href = safeLink;
    if (isExternal) {
      readLink.target = '_blank';
      readLink.rel = 'noopener noreferrer';
    }
    readLink.className = 'news-card__link';
    readLink.textContent = 'Read Article \u2192';
    body.appendChild(readLink);

    article.appendChild(body);
    fragment.appendChild(article);
  });

  newsGrid.replaceChildren(fragment);
}
