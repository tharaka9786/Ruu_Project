/**
 * News and Blog Articles data and dynamic rendering logic for Ruu Arts.
 * Dynamically synchronizes content with the blog page (blog.html),
 * with built-in resilient fallback data.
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

// Alias for backward compatibility
export const newsItems = blogArticles;

/**
 * Renders the blog content dynamically under the 'News & Articles' section.
 * Queries blog.html to ensure synchronization with the blog page.
 */
export async function renderNews() {
  const newsGrid = document.querySelector('.news-grid');
  if (!newsGrid) return;

  let items = [];

  // 1. First attempt to fetch live published articles from Backend API
  try {
    const apiRes = await fetch('api/news-articles.php');
    if (apiRes.ok) {
      const data = await apiRes.json();
      if (data && data.success && Array.isArray(data.articles) && data.articles.length > 0) {
        items = data.articles;
      }
    }
  } catch (apiErr) {
    // API unavailable, proceed to blog.html parse fallback
  }

  // 2. If API not loaded, attempt to fetch and parse the blog articles live from blog.html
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
            const title = titleEl ? titleEl.innerHTML.replace(/<br\s*[\/]?>/gi, ' ').replace(/\s+/g, ' ').trim() : `Article 0${index + 1}`;
            
            const descEl = post.querySelector('.blog-post__desc');
            const excerpt = descEl ? descEl.textContent.trim() : '';
            
            const imgEl = post.querySelector('.blog-post__bg');
            const image = imgEl ? (imgEl.getAttribute('src') || '') : 'assets/blog-post-01.jpg';
            
            const link = post.getAttribute('href') || 'blog.html';
            
            const labelEl = post.querySelector('.blog-post__label');
            const chapter = labelEl ? labelEl.textContent.trim() : `CHAPTER 0${index + 1}`;
            
            const date = post.getAttribute('data-date') || 'Oct 3, 2026';

            items.push({
              id: index + 1,
              chapter,
              title,
              excerpt,
              image,
              link,
              date
            });
          });
        }
      }
    } catch (err) {
      console.info('Live sync from blog.html used embedded blog articles fallback.');
    }
  }

  // Resilient fallback to blogArticles if fetch unavailable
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

  // Render cards
  const newsHTML = items.map(item => {
    const isExternal = item.link.startsWith('http');
    const targetAttr = isExternal ? 'target="_blank" rel="noopener noreferrer"' : '';

    return `
      <article class="news-card" data-reveal>
        <a href="${item.link}" ${targetAttr} class="news-card__img-link" aria-label="${item.title}">
          <div class="news-card__image">
            <img src="${item.image}" alt="${item.title}" loading="lazy">
            ${item.chapter ? `<span class="news-card__badge">${item.chapter}</span>` : ''}
          </div>
        </a>
        <div class="news-card__body">
          <time class="news-card__date">${item.date}</time>
          <h3 class="news-card__title">
            <a href="${item.link}" ${targetAttr} class="news-card__title-link">${item.title}</a>
          </h3>
          ${item.excerpt ? `<p class="news-card__excerpt">${item.excerpt}</p>` : ''}
          <a href="${item.link}" ${targetAttr} class="news-card__link">Read Article &rarr;</a>
        </div>
      </article>
    `;
  }).join('');

  newsGrid.innerHTML = newsHTML;
}
