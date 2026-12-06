import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
    plugins: [vue()],
    server: {
        port: 3000,
        proxy: {
            // Проксировать API-запросы на бэкенд (решает CORS)
            '/api': {
                target: 'http://api:9000',
                changeOrigin: true,
                rewrite: (path) => path,
            },
        },
    },
})