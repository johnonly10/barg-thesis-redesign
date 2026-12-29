import { readdirSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

/** Every page has its own stylesheet and script, loaded by its view. */
const filesIn = (folder) =>
    readdirSync(folder, { recursive: true, withFileTypes: true })
        .filter((entry) => entry.isFile())
        .map((entry) => `${entry.parentPath}/${entry.name}`.replaceAll("\\", "/"));

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/admin.css",
                "resources/css/user.css",
                "resources/js/app.js",
                "resources/js/admin.js",
                "resources/js/user.js",
                ...filesIn("resources/css/pages"),
                ...filesIn("resources/js/pages"),
            ],
            refresh: true,
        }),
    ],
    resolve: {
        alias: { "@": fileURLToPath(new URL("./resources/js", import.meta.url)) },
    },
});
