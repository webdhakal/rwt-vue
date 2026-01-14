import { createApp, h } from "vue";
import ConfirmDialog from "./ConfirmDialog.vue";

export function showAction(title, message, alert = false) {
    return new Promise((resolve) => {
        const app = createApp({
            render() {
                return h(ConfirmDialog, {
                    title,
                    message,
                    alert,
                    onConfirm: () => {
                        resolve(true);
                        app.unmount();
                    },
                    onCancel: () => {
                        resolve(false);
                        app.unmount();
                    },
                });
            },
        });

        const div = document.createElement("div");
        document.body.appendChild(div);
        app.mount(div);
    });
}
