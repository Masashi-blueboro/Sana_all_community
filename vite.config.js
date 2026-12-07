import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import os from 'node:os';

// Find this computer's Wi-Fi address (for example, 10.20.60.189)
const findLanAddress = () => Object.values(os.networkInterfaces())
    .flat()
    .find((network) => network
        && network.family === 'IPv4'
        && ! network.internal
        && ! network.address.startsWith('169.254.'))
    ?.address;

// Allow the dev server to load only for pages opened from this computer or devices on the same Wi-Fi network
const lanOrigin = /^https?:\/\/(localhost|127\.0\.0\.1|\[::1\]|10\.\d+\.\d+\.\d+|192\.168\.\d+\.\d+|172\.(1[6-9]|2\d|3[01])\.\d+\.\d+)(:\d+)?$/;

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    // Set VITE_DEV_SERVER_LAN=true in .env to allow devices on the same Wi-Fi, such as phones, to use
    // the npm run dev server (the address is detected automatically; VITE_DEV_SERVER_HOST can override it)
    const lanHost = env.VITE_DEV_SERVER_LAN === 'true'
        ? (env.VITE_DEV_SERVER_HOST || findLanAddress())
        : null;

    return {
        css: {
            preprocessorOptions: {
                scss: {
                    quietDeps: true,
                },
            },
        },
        plugins: [
            tailwindcss(),
            laravel({
                input: [
                    'resources/css/app.css',
                    'resources/sass/app.scss',
                    'resources/sass/account-discovery-entry.scss',
                    'resources/js/app.js',
                ],
                refresh: true,
            }),
        ],
        server: lanHost
            ? {
                host: '0.0.0.0',
                port: 5173,
                strictPort: true,
                origin: `http://${lanHost}:5173`,
                hmr: { host: lanHost },
                cors: { origin: lanOrigin },
            }
            : undefined,
    };
});
