
import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import { bunny } from "laravel-vite-plugin/fonts";
import react from "@vitejs/plugin-react";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.jsx"],
            refresh: true,
            fonts: [
                bunny("Instrument Sans", {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        host: "0.0.0.0",
        origin: "http://172.22.106.254:5173",

        cors: {
            origin: [
                "http://172.22.106.254:8000",
                "http://localhost:8000",
            ],
        },

        hmr: {
            host: "172.22.106.254",
        },

        watch: {
            ignored: ["**/storage/framework/views/**"],
        },
    },
});
