import { defineConfig } from 'vite';
import { resolve } from 'path';

export default defineConfig({
  root: '.',
  publicDir: 'assets',
  build: {
    outDir: 'dist',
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
