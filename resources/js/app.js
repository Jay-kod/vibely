import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, Fragment, h, ref } from 'vue';
import { createPinia } from 'pinia';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import ActionAlertHost from './Components/ActionAlertHost.vue';
import NavigationSkeleton from './Components/NavigationSkeleton.vue';

const appName = import.meta.env.VITE_APP_NAME || 'SongCard';
const navigationLoading = ref(false);
let activeGetVisits = 0;
let loadingTimer;
const isPageVisit = (visit) => visit.method === 'get' && !visit.prefetch && !visit.async;

const clearNavigationLoading = () => {
    window.clearTimeout(loadingTimer);
    loadingTimer = undefined;
    navigationLoading.value = false;
};

router.on('start', (event) => {
    if (!isPageVisit(event.detail.visit)) return;

    activeGetVisits += 1;
    window.clearTimeout(loadingTimer);
    loadingTimer = window.setTimeout(() => {
        if (activeGetVisits > 0) navigationLoading.value = true;
    }, 180);
});

router.on('finish', (event) => {
    if (!isPageVisit(event.detail.visit)) return;

    activeGetVisits = Math.max(0, activeGetVisits - 1);
    if (activeGetVisits === 0) clearNavigationLoading();
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const pinia = createPinia();
        return createApp({
            setup() {
                return () => h(Fragment, [
                    h(App, props),
                    h(ActionAlertHost),
                    h(NavigationSkeleton, { visible: navigationLoading.value }),
                ]);
            },
        })
            .use(plugin)
            .use(pinia)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
