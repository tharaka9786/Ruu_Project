/**
 * Ruu Arts Production Deployment Assembler & InfinityFree Compatibility Verifier
 *
 * Builds the Vite frontend (`dist/`), assembles the complete PHP + MySQL + Frontend
 * deployment directory (`deploy/`) tailored for InfinityFree shared hosting:
 * - Omits root `.htaccess` so InfinityFree's provider-managed `htdocs/.htaccess`
 *   (including ErrorDocument rules) is never overwritten during FTP upload.
 * - Retains nested `backend/.htaccess` and `uploads/.htaccess` protections.
 * - Strictly enforces InfinityFree per-file, storage, and inode limits.
 *
 * Usage: npm run build:deploy
 */

import { execSync } from 'child_process';
import { cpSync, copyFileSync, existsSync, mkdirSync, rmSync, readdirSync, statSync } from 'fs';
import { join, resolve, extname, basename, relative } from 'path';

const ROOT = resolve('.');
const DIST_DIR = join(ROOT, 'dist');
const DEPLOY_DIR = join(ROOT, 'deploy');

const LIMITS = {
  CODE_BYTES: 1 * 1024 * 1024,          // 1 MB for .html, .php, .js, .mjs
  HTACCESS_BYTES: 10 * 1024,            // 10 KB for .htaccess
  OTHER_BYTES: 10 * 1024 * 1024,        // 10 MB for images & other files
  TOTAL_BYTES: 5 * 1024 * 1024 * 1024,  // 5 GB total hosting storage
  MAX_INODES: 60000                     // ~60,000 InfinityFree inode allowance
};

const CODE_EXTENSIONS = new Set(['.html', '.php', '.js', '.mjs']);
const IMAGE_EXTENSIONS = new Set(['.jpg', '.jpeg', '.png', '.webp', '.avif', '.gif', '.svg', '.ico']);

function formatSize(bytes) {
  if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  if (bytes >= 1024) return `${(bytes / 1024).toFixed(2)} KB`;
  return `${bytes} B`;
}

function updateLargest(record, relPath, size) {
  if (!record || size > record.size) {
    return { path: relPath, size };
  }
  return record;
}

function auditDeployTree(dir, state = null) {
  if (!state) {
    state = {
      files: 0,
      directories: 1, // count root deploy directory
      bytes: 0,
      violations: [],
      largestPhp: null,
      largestHtml: null,
      largestJs: null,
      largestHtaccess: null,
      largestImage: null,
      largestOther: null
    };
  }
  if (!existsSync(dir)) return state;

  for (const ent of readdirSync(dir, { withFileTypes: true })) {
    const full = join(dir, ent.name);
    const rel = relative(DEPLOY_DIR, full).replace(/\\/g, '/');

    if (ent.isDirectory()) {
      state.directories++;
      auditDeployTree(full, state);
    } else {
      const sz = statSync(full).size;
      const ext = extname(ent.name).toLowerCase();
      const base = basename(ent.name).toLowerCase();

      state.files++;
      state.bytes += sz;

      if (base === '.htaccess') {
        state.largestHtaccess = updateLargest(state.largestHtaccess, rel, sz);
        if (sz > LIMITS.HTACCESS_BYTES) {
          state.violations.push({ path: rel, size: sz, limit: LIMITS.HTACCESS_BYTES, rule: '.htaccess <= 10 KB' });
        }
      } else if (CODE_EXTENSIONS.has(ext)) {
        if (ext === '.php') state.largestPhp = updateLargest(state.largestPhp, rel, sz);
        if (ext === '.html') state.largestHtml = updateLargest(state.largestHtml, rel, sz);
        if (ext === '.js' || ext === '.mjs') state.largestJs = updateLargest(state.largestJs, rel, sz);

        if (sz > LIMITS.CODE_BYTES) {
          state.violations.push({ path: rel, size: sz, limit: LIMITS.CODE_BYTES, rule: 'HTML/PHP/JS <= 1 MB' });
        }
      } else {
        if (IMAGE_EXTENSIONS.has(ext)) {
          state.largestImage = updateLargest(state.largestImage, rel, sz);
        } else {
          state.largestOther = updateLargest(state.largestOther, rel, sz);
        }
        if (sz > LIMITS.OTHER_BYTES) {
          state.violations.push({ path: rel, size: sz, limit: LIMITS.OTHER_BYTES, rule: 'Other files <= 10 MB' });
        }
      }
    }
  }
  return state;
}

console.log('1. Running Vite production build...');
execSync('npm run build', { stdio: 'inherit', cwd: ROOT });

console.log('\n2. Preparing clean deploy/ directory...');
if (existsSync(DEPLOY_DIR)) {
  rmSync(DEPLOY_DIR, { recursive: true, force: true });
}
mkdirSync(DEPLOY_DIR, { recursive: true });

// Copy Vite compiled frontend (`dist/`: 12 HTML pages, bundled JS/CSS, logo.png, assets/)
console.log('3. Copying Vite production frontend (dist/ -> deploy/)...');
cpSync(DIST_DIR, DEPLOY_DIR, { recursive: true, force: true });

// InfinityFree Target: Do NOT copy root `.htaccess` into `deploy/`
// Preserves InfinityFree's provider-managed `htdocs/.htaccess` (including ErrorDocument rules).
console.log('4. Preserving provider root .htaccess policy (skipping root .htaccess in deploy/)...');

// Copy PHP Public API
console.log('5. Copying PHP Public API (api/ -> deploy/api/)...');
cpSync(join(ROOT, 'api'), join(DEPLOY_DIR, 'api'), { recursive: true, force: true });

// Copy PHP Admin CMS Panel
console.log('6. Copying Admin CMS Panel (admin/ -> deploy/admin/)...');
cpSync(join(ROOT, 'admin'), join(DEPLOY_DIR, 'admin'), { recursive: true, force: true });

// Copy Backend Core (EXCLUDING local env.php and runtime storage; PRESERVING backend/.htaccess)
console.log('7. Copying Backend Core (backend/ -> deploy/backend/, excluding local env.php & storage)...');
cpSync(join(ROOT, 'backend'), join(DEPLOY_DIR, 'backend'), {
  recursive: true,
  force: true,
  filter: (src) => {
    const norm = src.replace(/\\/g, '/');
    if (norm.endsWith('/backend/config/env.php')) return false;
    if (norm.includes('/backend/storage')) return false;
    return true;
  }
});

// Initialize empty protected uploads/ structure with nested .htaccess + silent index.html files
console.log('8. Creating protected uploads/ directory...');
const uploadSubs = ['portfolio', 'store', 'blog', 'general'];
mkdirSync(join(DEPLOY_DIR, 'uploads'), { recursive: true });
if (existsSync(join(ROOT, 'uploads', 'index.html'))) {
  copyFileSync(join(ROOT, 'uploads', 'index.html'), join(DEPLOY_DIR, 'uploads', 'index.html'));
}
for (const sub of uploadSubs) {
  mkdirSync(join(DEPLOY_DIR, 'uploads', sub), { recursive: true });
  for (const fname of ['.gitkeep', 'index.html']) {
    const srcFile = join(ROOT, 'uploads', sub, fname);
    if (existsSync(srcFile)) {
      copyFileSync(srcFile, join(DEPLOY_DIR, 'uploads', sub, fname));
    }
  }
}
if (existsSync(join(ROOT, 'uploads', '.htaccess'))) {
  copyFileSync(join(ROOT, 'uploads', '.htaccess'), join(DEPLOY_DIR, 'uploads', '.htaccess'));
}

// Verify .htaccess placement rules for InfinityFree
if (existsSync(join(DEPLOY_DIR, '.htaccess'))) {
  console.error('\n❌ BUILD FAILED — Root .htaccess must not exist inside deploy/ for InfinityFree compatibility.');
  process.exit(1);
}
if (!existsSync(join(DEPLOY_DIR, 'backend', '.htaccess')) || !existsSync(join(DEPLOY_DIR, 'uploads', '.htaccess'))) {
  console.error('\n❌ BUILD FAILED — Missing required nested .htaccess protection in backend/ or uploads/.');
  process.exit(1);
}

// File-Size, Storage & Inode Audit
const audit = auditDeployTree(DEPLOY_DIR);
const estimatedInodes = audit.files + audit.directories;

if (audit.bytes > LIMITS.TOTAL_BYTES) {
  audit.violations.push({ path: 'deploy/', size: audit.bytes, limit: LIMITS.TOTAL_BYTES, rule: 'Total storage <= 5 GB' });
}
if (estimatedInodes > LIMITS.MAX_INODES) {
  audit.violations.push({ path: 'deploy/', size: estimatedInodes, limit: LIMITS.MAX_INODES, rule: 'Estimated inodes <= 60,000' });
}

const fmtEntry = (e) => e ? `${e.path} (${formatSize(e.size)})` : 'None';

console.log('\n=== INFINITYFREE DEPLOYMENT FILE-SIZE AUDIT REPORT ===');
console.log(`Target directory       : ${DEPLOY_DIR}`);
console.log(`Root .htaccess present : NO (InfinityFree htdocs/.htaccess preserved)`);
console.log(`Nested .htaccess files : backend/.htaccess, uploads/.htaccess`);
console.log(`Largest PHP file       : ${fmtEntry(audit.largestPhp)}  [Limit: 1.00 MB]`);
console.log(`Largest HTML file      : ${fmtEntry(audit.largestHtml)}  [Limit: 1.00 MB]`);
console.log(`Largest JS file        : ${fmtEntry(audit.largestJs)}  [Limit: 1.00 MB]`);
console.log(`Largest .htaccess file : ${fmtEntry(audit.largestHtaccess)}  [Limit: 10.00 KB]`);
console.log(`Largest Image file     : ${fmtEntry(audit.largestImage)}  [Limit: 10.00 MB]`);
console.log(`Total deployment size  : ${formatSize(audit.bytes)}  [Limit: 5.00 GB]`);
console.log(`Total file count       : ${audit.files}`);
console.log(`Total directory count  : ${audit.directories}`);
console.log(`Estimated inode count  : ${estimatedInodes}  [Allowance: ~60,000]`);

if (audit.violations.length > 0) {
  console.error('\n❌ BUILD FAILED — Hosting file-size or quota limits exceeded:');
  for (const v of audit.violations) {
    console.error(`   - ${v.path}: ${formatSize(v.size)} exceeds ${v.rule}`);
  }
  process.exit(1);
}

console.log('\n✅ PASSED: InfinityFree .htaccess compatibility, file sizes, total storage, and inode limits verified.');
console.log('Next step on hosting: Copy backend/config/env.example.php -> backend/config/env.php with production DB credentials and a random SETUP_TOKEN.');
