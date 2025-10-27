import { defineConfig, loadEnv } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), "");
    const hmrHost =
        env.SUBDOMAIN && env.NOTEBOOK_HOST
            ? `${env.SUBDOMAIN}-5173.${env.NOTEBOOK_HOST}`
            : "localhost";

    return {
        server: {
            hmr: {
                protocol: env.SUBDOMAIN && env.NOTEBOOK_HOST ? "wss" : "ws",
                host: hmrHost,
                clientPort: env.SUBDOMAIN && env.NOTEBOOK_HOST ? 443 : 5173,
            },
        },
        plugins: [
            laravel({
                input: "resources/js/app.js",
                refresh: true,
            }),
            vue({
                template: {
                    transformAssetUrls: {
                        base: null,
                        includeAbsolute: false,
                    },
                },
            }),
        ],
    };
});
