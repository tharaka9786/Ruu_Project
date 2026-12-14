import { defineConfig } from 'vite';
import { resolve, join } from 'path';
import { cpSync, copyFileSync, existsSync, mkdirSync } from 'fs';

/**
 * Copies root-referenced static media (`logo.png` and `assets/`) into `dist/`
 * preserving the exact `assets/...` path structure expected by HTML, CSS, JS, and MySQL records.
 */
function copyRuuStaticMedia() {
  return {
    name: 'copy-ruu-static-media',
    closeBundle() {
      const outDir = resolve(__dirname, 'dist');
      mkdirSync(outDir, { recursive: true });

      const logoSrc = resolve(__dirname, 'logo.png');
      if (existsSync(logoSrc)) {
        copyFileSync(logoSrc, join(outDir, 'logo.png'));
      }

      const assetsSrc = resolve(__dirname, 'assets');
      const assetsDest = join(outDir, 'assets');
      if (existsSync(assetsSrc)) {
        cpSync(assetsSrc, assetsDest, {
          recursive: true,
          force: true,
          filter: (src) => !/desktop\.ini$/i.test(src) && !/\.tmp\./i.test(src)
        });
      }
    }
  };
}

export default defineConfig({
  root: '.',
  base: './',
  publicDir: false,
  plugins: [copyRuuStaticMedia()],
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    assetsDir: 'assets/bundle',
    rollupOptions: {
      input: {
        main: resolve(__dirname, 'index.html'),
        about: resolve(__dirname, 'about.html'),
        portfolio: resolve(__dirname, 'portfolio.html'),
        services: resolve(__dirname, 'services.html'),
        blog: resolve(__dirname, 'blog.html'),
        store: resolve(__dirname, 'store.html'),
        contact: resolve(__dirname, 'contact.html'),
        exhibitionStroboscopic: resolve(__dirname, 'exhibition-stroboscopic.html'),
        exhibitionCulinary: resolve(__dirname, 'exhibition-culinary.html'),
        exhibitionThewatta: resolve(__dirname, 'exhibition-thewatta.html'),
        privacyPolicy: resolve(__dirname, 'privacy-policy.html'),
        termsOfService: resolve(__dirname, 'terms-of-service.html'),
      },
    },
  },
  server: {
    port: 5173,
    open: true,
  },
});
