import { formatMoney, formatDate, formatDateTime, formatTime } from './utils';
import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'SLIOT Finance';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue);

        // Make formatters available globally
        app.config.globalProperties.$formatMoney = formatMoney;
        app.config.globalProperties.$formatDate = formatDate;
        app.config.globalProperties.$formatDateTime = formatDateTime;
        app.config.globalProperties.$formatTime = formatTime;

        return app.mount(el);
    },
    progress: {
        color: 'var(--brand-cyan)',
    },
});
