import react from '@vitejs/plugin-react'
import process from 'node:process'
import { defineConfig } from 'vite'
import { VitePWA } from 'vite-plugin-pwa'

// L'API CodeIgniter tourne sur le port 8080 : le proxy lui transmet tous les appels /api.
// Ainsi le front et le back se parlent sans configurer CORS, y compris depuis un 2e PC.
// Avec Docker, API_URL vaut http://backend (nom du conteneur).
const proxy = { '/api': process.env.API_URL ?? 'http://localhost:8080' }

// Sous Docker avec Windows, Vite doit scruter les fichiers pour voir les modifications
const watch = process.env.VITE_POLLING === 'true' ? { usePolling: true } : undefined

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    react(),
    VitePWA({
      registerType: 'autoUpdate',
      // Service worker écrit à la main (src/sw.js) pour recevoir les notifications push
      strategies: 'injectManifest',
      srcDir: 'src',
      filename: 'sw.js',
      // Les modèles MediaPipe (partie Documents, ~15 Mo) sont chargés à la demande, pas mis en cache d'avance
      injectManifest: { globIgnores: ['mediapipe/**'] },
      includeAssets: ['favicon.svg'],
      manifest: {
        name: 'MyFitamine',
        short_name: 'MyFitamine',
        description: "Application de gestion de l'association",
        lang: 'fr',
        start_url: '/',
        display: 'standalone',
        theme_color: '#1F4E79',
        background_color: '#F4F7FB',
        icons: [
          { src: 'pwa-192.png', sizes: '192x192', type: 'image/png' },
          { src: 'pwa-512.png', sizes: '512x512', type: 'image/png' },
          { src: 'pwa-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
        ],
      },
      devOptions: { enabled: true, type: 'module' },
    }),
  ],
  // allowedHosts : adresses https des tunnels Cloudflare (tests sur téléphone, PWA, notifications)
  server: { host: true, proxy, watch, allowedHosts: ['.trycloudflare.com'] },
  preview: { host: true, proxy },
})
