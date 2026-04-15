import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const appUrl = new URL(env.APP_URL || 'http://localhost');
    const viteHost = env.VITE_DEV_SERVER_HOST || appUrl.hostname;
    const vitePort = Number(env.VITE_DEV_SERVER_PORT || 5173);
    const viteProtocol = env.VITE_DEV_SERVER_HTTPS === 'true' || appUrl.protocol === 'https:'
        ? 'https'
        : 'http';

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        server: {
            host: '0.0.0.0',
            port: vitePort,
            strictPort: true,
            origin: `${viteProtocol}://${viteHost}:${vitePort}`,
            hmr: {
                host: viteHost,
                protocol: viteProtocol === 'https' ? 'wss' : 'ws',
                port: vitePort,
            },
        },
    };
});
