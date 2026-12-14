/**
 * Ruu Arts Non-Destructive Image Optimization Pipeline (Sharp)
 *
 * - Preserves untouched originals inside `_originals_backup/assets/` before optimizing web assets.
 * - Keeps all existing `assets/...` file paths valid for HTML, CSS, JS, and MySQL database rows.
 * - Compresses oversized portfolio & banner photographs below shared-hosting file limits (< 10 MB).
 * - Generates responsive WebP thumbnails (`-thumb.webp`), high-res WebP (`-full.webp`),
 *   and AVIF variants (`-thumb.avif` when smaller than WebP) inside `assets/optimized/`.
 */

import sharp from 'sharp';
import { readdir, copyFile, mkdir, stat, unlink } from 'fs/promises';
import { existsSync } from 'fs';
import { join, dirname, extname, basename, relative } from 'path';

const ASSETS_DIR = './assets';
const BACKUP_DIR = './_originals_backup/assets';
const OPTIMIZED_DIR = './assets/optimized';

const HERO_SRC = './hiro page style';
const HERO_DEST = './assets/images/hero';
const EXHIBITIONS_DEST = './assets/images/exhibitions';
const SERVICES_DEST = './assets/images/services';
const NEWS_DEST = './assets/images/news';

const HERO_COUNT = 24;

function formatMB(bytes) {
  return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}

async function ensureDir(dir) {
  await mkdir(dir, { recursive: true });
}

async function walkFiles(dir, out = []) {
  if (!existsSync(dir)) return out;
  const entries = await readdir(dir, { withFileTypes: true });
  for (const entry of entries) {
    const full = join(dir, entry.name);
    if (entry.isDirectory()) {
      // Skip already-generated optimized output directory
      if (full.replace(/\\/g, '/').includes('assets/optimized')) continue;
      await walkFiles(full, out);
    } else if (/\.(jpg|jpeg|png|webp)$/i.test(entry.name)) {
      out.push(full);
    }
  }
  return out;
}

/**
 * Ensures an original copy exists inside `_originals_backup/assets/` before modifying web delivery assets.
 * Never overwrites an existing backup so repeated runs stay lossless.
 */
async function ensureOriginalBackup(assetFile) {
  const rel = relative(ASSETS_DIR, assetFile);
  const backupPath = join(BACKUP_DIR, rel);
  if (!existsSync(backupPath)) {
    await ensureDir(dirname(backupPath));
    await copyFile(assetFile, backupPath);
  }
  return backupPath;
}

async function runLegacySourceSync() {
  if (existsSync(HERO_SRC)) {
    console.log('📸 Checking raw hero source folder...');
    await ensureDir(HERO_DEST);
    const files = (await readdir(HERO_SRC))
      .filter(f => /\.(jpg|jpeg|png|webp)$/i.test(f))
      .sort();

    if (files.length > 0) {
      const step = Math.max(1, Math.floor(files.length / HERO_COUNT));
      const selected = [];
      for (let i = 0; i < HERO_COUNT && i * step < files.length; i++) {
        selected.push(files[i * step]);
      }

      for (let i = 0; i < selected.length; i++) {
        const src = join(HERO_SRC, selected[i]);
        const dest = join(HERO_DEST, `hero-${String(i + 1).padStart(2, '0')}.jpg`);
        if (!existsSync(dest)) {
          await sharp(src)
            .rotate()
            .resize(600, null, { withoutEnlargement: true })
            .jpeg({ quality: 78, mozjpeg: true })
            .toFile(dest);
        }
      }
    }
  }

  // Ensure root logo copy in assets/ exists
  if (existsSync('./logo.png') && !existsSync('./assets/logo.png')) {
    await copyFile('./logo.png', './assets/logo.png');
  }
}

async function optimizeWebAssets() {
  const files = await walkFiles(ASSETS_DIR);
  console.log(`🖼️  Found ${files.length} web image files in assets/ to inspect and optimize...\n`);

  let beforeTotal = 0;
  let afterTotal = 0;
  let optimizedCount = 0;
  let webpCount = 0;
  let avifCount = 0;

  for (const assetPath of files) {
    const rel = relative(ASSETS_DIR, assetPath).replace(/\\/g, '/');
    const ext = extname(assetPath).toLowerCase();
    const origStats = await stat(assetPath);
    beforeTotal += origStats.size;

    // Preserve pristine backup before touching anything in assets/
    const sourcePath = await ensureOriginalBackup(assetPath);
    const sourceStats = await stat(sourcePath);

    const isPortfolio = rel.startsWith('portfolio/');
    const isHeroThumb = rel.startsWith('images/hero/');
    const isNewsThumb = rel.startsWith('images/news/');
    const isStore = rel.startsWith('store/');
    const isLogo = basename(assetPath).toLowerCase() === 'logo.png';

    // Determine target max dimension & quality
    let maxWidth = 1920;
    let jpgQuality = 82;
    if (isPortfolio) {
      maxWidth = 2200; // High-res lightbox quality while eliminating 10MB–55MB camera RAW exports
      jpgQuality = 83;
    } else if (isHeroThumb || isNewsThumb) {
      maxWidth = 600;
      jpgQuality = 78;
    } else if (isStore) {
      maxWidth = 1400;
      jpgQuality = 82;
    }

    // 1. Optimize fallback JPG/PNG in-place (from clean backup) when oversized or uncompressed
    const shouldCompressFallback =
      !isLogo &&
      (sourceStats.size > 350 * 1024 || isPortfolio);

    if (shouldCompressFallback) {
      const tmpDest = assetPath + '.tmp' + ext;
      try {
        const pipeline = sharp(sourcePath).rotate().resize(maxWidth, null, { withoutEnlargement: true });
        if (ext === '.png') {
          await pipeline.png({ compressionLevel: 9, palette: true, quality: 84, effort: 8 }).toFile(tmpDest);
        } else if (ext === '.webp') {
          await pipeline.webp({ quality: jpgQuality }).toFile(tmpDest);
        } else {
          await pipeline.jpeg({ quality: jpgQuality, progressive: true, mozjpeg: true }).toFile(tmpDest);
        }

        const newStats = await stat(tmpDest);
        // Replace fallback only if it is smaller (or if original exceeded 2MB)
        if (newStats.size < origStats.size || origStats.size > 2 * 1024 * 1024) {
          const { rename } = await import('fs/promises');
          await rename(tmpDest, assetPath);
          optimizedCount++;
        } else {
          await unlink(tmpDest);
        }
      } catch (err) {
        if (existsSync(tmpDest)) await unlink(tmpDest).catch(() => {});
        console.error(`  ⚠️  Failed fallback optimize for ${rel}: ${err.message}`);
      }
    }

    const finalStats = await stat(assetPath);
    afterTotal += finalStats.size;

    // 2. Generate responsive WebP + AVIF variants for portfolio & key banners
    if (isPortfolio) {
      const baseName = basename(assetPath, ext);
      const outDir = join(OPTIMIZED_DIR, 'portfolio');
      await ensureDir(outDir);

      const thumbWebp = join(outDir, `${baseName}-thumb.webp`);
      const thumbAvif = join(outDir, `${baseName}-thumb.avif`);
      const fullWebp = join(outDir, `${baseName}-full.webp`);

      try {
        await sharp(sourcePath)
          .rotate()
          .resize(640, null, { withoutEnlargement: true })
          .webp({ quality: 80, effort: 4 })
          .toFile(thumbWebp);
        webpCount++;

        await sharp(sourcePath)
          .rotate()
          .resize(2200, null, { withoutEnlargement: true })
          .webp({ quality: 84, effort: 4 })
          .toFile(fullWebp);
        webpCount++;

        // Generate AVIF thumbnail and keep only if smaller than WebP
        await sharp(sourcePath)
          .rotate()
          .resize(640, null, { withoutEnlargement: true })
          .avif({ quality: 56, effort: 3 })
          .toFile(thumbAvif);
        const [wStat, aStat] = await Promise.all([stat(thumbWebp), stat(thumbAvif)]);
        if (aStat.size < wStat.size) {
          avifCount++;
        } else {
          await unlink(thumbAvif);
        }
      } catch (err) {
        console.error(`  ⚠️  Responsive variant error for ${rel}: ${err.message}`);
      }
    } else if (!isHeroThumb && !isNewsThumb && !isLogo && (rel.indexOf('/') === -1 || rel.startsWith('images/exhibitions/') || rel.startsWith('images/services/'))) {
      // Generate WebP copy for large page banners & exhibition plates
      const outSub = join(OPTIMIZED_DIR, dirname(rel));
      await ensureDir(outSub);
      const outWebp = join(outSub, `${basename(assetPath, ext)}.webp`);
      try {
        await sharp(sourcePath)
          .rotate()
          .resize(1920, null, { withoutEnlargement: true })
          .webp({ quality: 82, effort: 4 })
          .toFile(outWebp);
        webpCount++;
      } catch (err) {
        console.error(`  ⚠️  WebP generation error for ${rel}: ${err.message}`);
      }
    }
  }

  console.log('\n=== IMAGE OPTIMIZATION SUMMARY ===');
  console.log(`Files inspected       : ${files.length}`);
  console.log(`Fallbacks compressed  : ${optimizedCount}`);
  console.log(`WebP variants created : ${webpCount}`);
  console.log(`AVIF variants kept    : ${avifCount}`);
  console.log(`Fallback size before  : ${formatMB(beforeTotal)}`);
  console.log(`Fallback size after   : ${formatMB(afterTotal)}`);
  console.log(`Saved on assets/      : ${formatMB(Math.max(0, beforeTotal - afterTotal))}`);
}

async function main() {
  console.log('🚀 Ruu Arts Non-Destructive Image Optimization Pipeline\n');
  await runLegacySourceSync();
  await optimizeWebAssets();
  console.log('\n✨ Optimization complete. Originals safely preserved.');
}

main().catch((err) => {
  console.error('❌ Pipeline failed:', err);
  process.exit(1);
});
