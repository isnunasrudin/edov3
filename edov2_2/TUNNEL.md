# Development via Cloudflared Tunnel

Setup ini membuat `composer run dev` bisa diakses lewat cloudflared **tanpa build ulang dan tanpa restart PHP server**. HMR Vite tetap jalan.

## Status aktif saat ini

- Hostname: `dev-edo.pelajartrenggalek.or.id`
- Tunnel diarahkan ke: `http://127.0.0.1:5173` (Vite gateway)
- Laravel: `0.0.0.0:8010` · Vite: `127.0.0.1:5173`
- Mode: gateway satu hostname (`VITE_DEV_GATEWAY=true`)
- URL: `https://dev-edo.pelajartrenggalek.or.id`

## Kondisi mesin ini

- `cloudflared 2026.10.0` sudah terpasang dan service `cloudflared.service` aktif (mode token, config dikelola dari dashboard Cloudflare Zero Trust).
- Ingress yang sudah ada antara lain:
  - `edo.pelajartrenggalek.or.id` → `http://127.0.0.1` (port 80, Nginx Proxy Manager)
  - `vote.pelajartrenggalek.or.id` → `http://127.0.0.1:8000`
- Karena itu EDO dev **tidak memakai port 80 atau 8000**. Port yang dipakai:
  - Laravel: `127.0.0.1:8010`
  - Vite: `127.0.0.1:5173`
- Konfigurasi ada di `.env`: `SERVER_HOST`, `SERVER_PORT`, `VITE_DEV_ORIGIN`, `VITE_DEV_GATEWAY`.

## Mode 1 — Split hostname (disarankan)

Dua hostname, masing-masing ke satu port. Paling stabil dan tidak mengubah alur Laravel.

Di dashboard Cloudflare Zero Trust, tambahkan Public Hostname:

| Hostname | Service |
|---|---|
| `dev-edo.pelajartrenggalek.or.id` | `http://localhost:8010` |
| `vite-dev-edo.pelajartrenggalek.or.id` | `http://localhost:5173` |

Lalu di `.env`:

```dotenv
APP_URL=https://dev-edo.pelajartrenggalek.or.id
VITE_DEV_ORIGIN=https://vite-dev-edo.pelajartrenggalek.or.id
VITE_DEV_GATEWAY=false
SERVER_HOST=0.0.0.0
SERVER_PORT=8010
```

Jalankan:

```bash
cd /srv/edov3/edov2_2
composer run dev
```

Buka `https://dev-edo.pelajartrenggalek.or.id`.

Cara kerjanya: Laravel melayani halaman di `dev-edo`, aset dev + HMR dilayani Vite di `vite-dev-edo`. `public/hot` diisi origin Vite publik oleh `server.origin`.

## Mode 2 — Gateway satu hostname

Satu hostname saja. Cloudflared diarahkan ke Vite; Vite menyajikan aset/HMR dan mem-proxy request aplikasi ke Laravel (`8010`).

Public Hostname:

| Hostname | Service |
|---|---|
| `dev-edo.pelajartrenggalek.or.id` | `http://localhost:5173` |

`.env`:

```dotenv
APP_URL=https://dev-edo.pelajartrenggalek.or.id
VITE_DEV_ORIGIN=https://dev-edo.pelajartrenggalek.or.id
VITE_DEV_GATEWAY=true
SERVER_HOST=0.0.0.0
SERVER_PORT=8010
```

Jalankan `composer run dev`, lalu buka `https://dev-edo.pelajartrenggalek.or.id`.

Vite akan mem-proxy semua request non-aset ke `http://127.0.0.1:8010`. Path aset Vite (`/@vite`, `/@id`, `/@fs`, `/resources`, `/node_modules`, `/__vite`) tetap dilayani Vite.

## Mode 3 — Quick tunnel (tanpa domain)

Quick tunnel menghasilkan URL acak setiap kali dijalankan:

```bash
cloudflared tunnel --url http://localhost:5173
```

Salin URL `https://xxxx.trycloudflare.com`, lalu isi `.env` (mode gateway):

```dotenv
VITE_DEV_ORIGIN=https://xxxx.trycloudflare.com
VITE_DEV_GATEWAY=true
```

Baru jalankan `composer run dev`. Karena URL berubah, `.env` perlu diperbarui setiap kali quick tunnel dijalankan ulang. Untuk pemakaian harian, pakai Mode 1/2 dengan hostname tetap.

## Verifikasi

```bash
# Laravel langsung
curl -sI http://127.0.0.1:8010/ | head -1

# Vite client
curl -sI http://127.0.0.1:5173/@vite/client | head -1

# Vite menerima host tunnel
curl -s -H 'Host: dev-edo.pelajartrenggalek.or.id' http://127.0.0.1:5173/@vite/client | head -1

# Mode gateway: halaman Laravel lewat Vite
curl -s http://127.0.0.1:5173/dashboard | head -1

# Cek hot file
cat public/hot
```

Yang benar:

- `public/hot` berisi origin publik Vite (Mode 1) atau origin publik aplikasi (Mode 2), bukan `http://localhost:5173`.
- HTML memuat `/@vite/client` dan `app.js` dari origin publik tersebut.
- WebSocket HMR: `wss://<host>:443`.

## Catatan penting

- **HMR**: Cloudflare Tunnel mendukung WebSocket. Jika HMR tidak connect, halaman tetap bisa di-refresh manual; cek `VITE_HMR_HOST`/`VITE_DEV_ORIGIN`.
- **HTTPS di belakang proxy**: `bootstrap/app.php` mempercayai proxy hanya saat `APP_ENV=local`, sehingga `X-Forwarded-Proto: https` terbaca. Jangan set `APP_ENV=production` untuk dev tunnel tanpa mengatur trusted proxy secara eksplisit.
- **Cookie/login**: jika muncul masalah cookie di HTTPS, set `SESSION_SECURE_COOKIE=true`.
- **Port bentrok**: `vote.pelajartrenggalek.or.id` memakai `8000`. EDO memakai `8010` agar bisa jalan bersamaan. Jika ingin ganti port, ubah `SERVER_PORT`; target proxy gateway dan tunnel harus ikut disesuaikan.
- **Keamanan**: `allowedHosts: true` dan CORS terbuka hanya untuk dev. Dashboard belum punya autentikasi nyata; jangan biarkan tunnel dev aktif permanen.
- **Tanpa build**: `composer run dev` menjalankan `php artisan serve` + queue + pail + `vite` (watch/HMR). Tidak perlu `pnpm build` selama development.
- **SSR**: `INERTIA_SSR_ENABLED=false` wajib dipertahankan. Inertia SSR aktif secara default; tanpa service SSR, render bisa menggantung ~30 detik saat `public/hot` berisi origin publik.
