import "./bootstrap";
import "../css/app.css";
import { createApp, h } from "vue";
import { createInertiaApp } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";

import PrimeVue from "primevue/config";
import ToastService from "primevue/toastservice";
import Aura from '@primevue/themes/aura';
import "primeicons/primeicons.css";

const appName = import.meta.env.VITE_APP_NAME || "Laravel";

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob("./Pages/**/*.vue"),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        app.use(plugin);
        app.use(ZiggyVue);
app.use(PrimeVue, { 
    unstyled:false,
    ripple:true,
    theme: {
        preset: Aura,
        options : {
          darkModeSelector: '',
            
        //   cssLayer:true
          cssLayer: {
            name: 'primevue',
            order: 'tailwind-base, primevue, tailwind-utilities,css'
        }
        } 
    }
});
        app.use(ToastService);
        
        app.mount(el);
    },
    progress: {
        color: "#4B5563",
    },
});
