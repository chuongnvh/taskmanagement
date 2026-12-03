import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ command }) => ({
    // Khi biên dịch (npm run build): đường dẫn tệp trong CSS (phông chữ…) tính tương đối từ chính tệp CSS,
    // nên chạy đúng cả khi web nằm trong thư mục con (http://localhost:8888/taskmanagement)
    // lẫn khi máy chủ thật trỏ thẳng vào public/. Mặc định Laravel dùng "/build/" (tính từ gốc máy chủ).
    base: command === 'build' ? './' : undefined,
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
}));
