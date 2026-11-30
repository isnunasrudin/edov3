import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import inertia from '@inertiajs/vite';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig(({ mode }) => {
    const fileEnv = loadEnv(mode, process.cwd(), '');
    const env = (key, fallback = '') => process.env[key] ?? fileEnv[key] ?? fallback;

    const appPort = Number(env('SERVER_PORT', '8000'));
    const devOrigin = env('VITE_DEV_ORIGIN').trim();
    const originUrl = devOrigin ? new URL(devOrigin) : null;
    const gateway = env('VITE_DEV_GATEWAY', 'false') === 'true';

    // Saat diakses lewat tunnel, Vite harus tahu origin publik agar public/hot
    // berisi URL yang bisa dijangkau browser (bukan localhost:5173).
    const hmr = originUrl
        ? {
              host: env('VITE_HMR_HOST', originUrl.hostname),
              protocol: env(
                  'VITE_HMR_PROTOCOL',
                  originUrl.protocol === 'https:' ? 'wss' : 'ws',
              ),
              clientPort: Number(
                  env(
                      'VITE_HMR_CLIENT_PORT',
                      originUrl.port || (originUrl.protocol === 'https:' ? '443' : '80'),
                  ),
              ),
          }
        : undefined;

    return {
        plugins: [
            laravel({
                input: ['resources/js/app.js'],
                refresh: true,
                fonts: [
                    bunny('Plus Jakarta Sans', {
                        weights: [300, 400, 500, 600, 700, 800],
                        preload: [{ weight: 400 }, { weight: 600 }, { weight: 700 }],
                        optimizedFallbacks: false,
                    }),
                    bunny('JetBrains Mono', {
                        weights: [400, 500, 600],
                        preload: [{ weight: 400 }],
                        optimizedFallbacks: false,
                    }),
                ],
            }),
            tailwindcss(),
            vue(),
            inertia({ ssr: false }),
        ],
        resolve: {
            alias: {
                '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            },
        },
        server: {
            // cloudflared berjalan di host yang sama, jadi loopback IPv4 cukup.
            // Set VITE_DEV_HOST=0.0.0.0 bila tunnel berjalan di mesin/container lain.
            host: env('VITE_DEV_HOST', '127.0.0.1'),
            port: 5173,
            strictPort: true,
            // Host tunnel (mis. dev-edo.example.com) harus diizinkan.
            allowedHosts: true,
            cors: true,
            origin: devOrigin || undefined,
            hmr,
            // Mode gateway: satu hostname tunnel -> port 5173. Vite menyajikan
            // aset + HMR, lalu mem-proxy request aplikasi ke Laravel.
            proxy: gateway
                ? {
                      '^/(?!@vite|@id|@fs|@react-refresh|resources/|node_modules/|__vite|__laravel_vite_plugin__)': {
                          target: `http://127.0.0.1:${appPort}`,
                          changeOrigin: false,
                      },
                  }
                : undefined,
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
