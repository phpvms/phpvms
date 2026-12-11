import { defineConfig, loadEnv } from "vite";
import laravel, { refreshPaths } from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";
import preact from "@preact/preset-vite";
// import react from '@vitejs/plugin-react';
// import vue from '@vitejs/plugin-vue';

export default defineConfig(({ mode }) => {
  // Set VITE_DEV_HOST to serve the dev server to a browser on another machine.
  const devHost = loadEnv(mode, process.cwd(), "").VITE_DEV_HOST;

  return {
    // maplibre v6 constructs its worker with `{ type: "module" }` (it only falls back to a classic
    // worker if that constructor throws), so the worker Vite emits for `?worker&url` in
    // `@phpvms/map`'s base-map.ts must be a real ES module. Vite's default worker format is `iife`.
    worker: { format: "es" },

    plugins: [
      tailwindcss(),
      preact(),
      laravel({
        input: [
          "resources/css/filament/admin/theme.css",
          "resources/js/apps/admin/app.js",
          "resources/js/apps/admin/routeforge/main.tsx",
          "resources/js/apps/seven/entrypoint.js",
          "resources/js/apps/seven/app.js",
          "resources/js/apps/passkeys/main.js",
          // "public/assets/global/js/jquery.js",
          // "public/assets/global/js/simbrief.apiv1.js",
        ],
        refresh: [...refreshPaths, "app/Filament/**", "modules/**/**"],
      }),
    ],
    server: {
      ...(devHost && { host: "0.0.0.0", hmr: { host: devHost } }),
      watch: {
        // Never watch dependency or runtime-churn dirs. Critically, a linked
        // module (e.g. phpvms-vacentral) carries a `vendor/phpvms/phpvms`
        // symlink back to the project root, so following it would make the
        // root's storage/ writes (logs, sessions, debugbar — written on every
        // request) look like `modules/**` changes and trigger an endless
        // full-reload loop that makes the installer page unusable.
        ignored: ["**/vendor/**", "**/storage/**"],
      },
    },
  };
});
