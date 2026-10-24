import sharp from 'sharp';
import { readdir, copyFile, mkdir } from 'fs/promises';
import { join, extname } from 'path';

const HERO_SRC = './hiro page style';
const HERO_DEST = './assets/images/hero';
const EXHIBITIONS_DEST = './assets/images/exhibitions';
const SERVICES_DEST = './assets/images/services';
const NEWS_DEST = './assets/images/news';

// Selected hero images (24 from the 63 available)
const HERO_COUNT = 24;

async function optimizeHeroImages() {
  console.log('📸 Optimizing hero images...');
  const files = (await readdir(HERO_SRC))
    .filter(f => /\.(jpg|jpeg|png|webp)$/i.test(f))
    .sort();
  
  // Select evenly distributed images
  const step = Math.floor(files.length / HERO_COUNT);
  const selected = [];
  for (let i = 0; i < HERO_COUNT && i * step < files.length; i++) {
    selected.push(files[i * step]);
  }
  
  for (let i = 0; i < selected.length; i++) {
    const src = join(HERO_SRC, selected[i]);
    const dest = join(HERO_DEST, `hero-${String(i + 1).padStart(2, '0')}.jpg`);
    try {
      await sharp(src)
        .resize(600, null, { withoutEnlargement: true })
        .jpeg({ quality: 78 })
        .toFile(dest);
      console.log(`  ✅ ${selected[i]} → hero-${String(i + 1).padStart(2, '0')}.jpg`);
    } catch (err) {
      console.error(`  ❌ Failed: ${selected[i]} — ${err.message}`);
    }
  }
}

async function optimizeExhibitionImages() {
  console.log('🖼️  Optimizing exhibition images...');
  const exhibitions = [
    { src: './Stroboscopic Motion.jpg', dest: join(EXHIBITIONS_DEST, 'stroboscopic-motion.jpg') },
    { src: './Traditional Culinary Heritage.jpg', dest: join(EXHIBITIONS_DEST, 'traditional-culinary-heritage.jpg') },
    { src: './Thewatta Church Architecture.jpg', dest: join(EXHIBITIONS_DEST, 'thewatta-church-architecture.jpg') },
  ];

  for (const img of exhibitions) {
    try {
      await sharp(img.src)
        .resize(1920, null, { withoutEnlargement: true })
        .jpeg({ quality: 85 })
        .toFile(img.dest);
      console.log(`  ✅ ${img.src} → ${img.dest}`);
    } catch (err) {
      console.error(`  ❌ Failed: ${img.src} — ${err.message}`);
    }
  }
}

async function optimizeServiceImages() {
  console.log('🎨 Optimizing service card images...');
  const services = [
    { src: './Visual Arts & Portfolio Reviews  .jpg', dest: join(SERVICES_DEST, 'visual-arts-portfolio.jpg') },
    { src: './Fine Art Print Acquisitions.jpg', dest: join(SERVICES_DEST, 'fine-art-prints.jpg') },
    { src: './Documentary & Film Collaborations.jpg', dest: join(SERVICES_DEST, 'documentary-film.jpg') },
  ];

  for (const img of services) {
    try {
      await sharp(img.src)
        .resize(1600, null, { withoutEnlargement: true })
        .jpeg({ quality: 85 })
        .toFile(img.dest);
      console.log(`  ✅ ${img.src} → ${img.dest}`);
    } catch (err) {
      console.error(`  ❌ Failed: ${img.src} — ${err.message}`);
    }
  }
}

async function prepareNewsImages() {
  console.log('📰 Preparing news thumbnail images...');
  // Use a subset of hero images as news thumbnails (cropped to 16:10)
  const files = (await readdir(HERO_SRC))
    .filter(f => /\.(jpg|jpeg|png|webp)$/i.test(f))
    .sort();

  const newsIndices = [2, 8, 14, 20, 26, 32, 38, 44];
  for (let i = 0; i < newsIndices.length && newsIndices[i] < files.length; i++) {
    const src = join(HERO_SRC, files[newsIndices[i]]);
    const dest = join(NEWS_DEST, `news-${i + 1}.jpg`);
    try {
      await sharp(src)
        .resize(480, 300, { fit: 'cover' })
        .jpeg({ quality: 80 })
        .toFile(dest);
      console.log(`  ✅ news-${i + 1}.jpg`);
    } catch (err) {
      console.error(`  ❌ Failed: news-${i + 1} — ${err.message}`);
    }
  }
}

async function copyLogo() {
  console.log('🏷️  Copying logo...');
  try {
    await copyFile('./logo.png', './assets/logo.png');
    console.log('  ✅ logo.png copied');
  } catch (err) {
    console.error(`  ❌ Logo copy failed: ${err.message}`);
  }
}

async function main() {
  console.log('🚀 Ruu Arts Image Optimization Pipeline\n');
  await copyLogo();
  await optimizeHeroImages();
  await optimizeExhibitionImages();
  await optimizeServiceImages();
  await prepareNewsImages();
  console.log('\n✨ Done! All images optimized.');
}

main().catch(console.error);
