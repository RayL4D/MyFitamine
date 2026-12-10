import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  server: {
    host: true, // accessible depuis les autres PC du réseau (adresse « Network »)
    // Les appels /api/... du front sont envoyés à CodeIgniter (port 8080)
    proxy: { '/api': 'http://localhost:8080' },
  },
});