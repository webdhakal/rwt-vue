import "../css/app.css";
import "vue-toastification/dist/index.css";

import { createApp, h } from "vue";
import { createInertiaApp, Head, Link } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import PhosphorIcons from "@phosphor-icons/vue";
import Toast, { POSITION } from "vue-toastification";
import CKEditor from "@ckeditor/ckeditor5-vue";

// Import the CSS or use your own!
const options = {
    // You can set your default options here
    transition: "Vue-Toastification__fade",
    maxToasts: 20,
    newestOnTop: true,
    position: POSITION.TOP_RIGHT,
    timeout: 5000,
    closeOnClick: true,
    pauseOnFocusLoss: true,
    pauseOnHover: true,
    draggable: true,
    draggablePercent: 0.6,
    showCloseButtonOnHover: true,
    hideProgressBar: false,
    closeButton: "button",
    icon: true,
    rtl: false,
};

import "./bootstrap";
import { ZiggyVue } from "ziggy-js";
const appName = "Medisafe Supply";

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob("./Pages/**/*.vue")
        ),

    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(PhosphorIcons)
            .use(CKEditor)
            .use(Toast, options)
            .component("Link", Link)
            // .component("AuthenticatedLayout", AuthenticatedLayout)
            .component("Head", Head)
            .mount(el);
    },
    progress: {
        color: "#034EA2",
        showSpinner: true,
        delay: 250,
    },
});
