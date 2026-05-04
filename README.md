# Vite WordPress Theme

A blank-slate WordPress theme starter wired up with **Vite 6**, **Vue 3**, and **Tailwind CSS v4**.

It gives you a modern frontend toolchain inside a classic PHP WordPress theme: HMR for CSS and Vue, full-page reload on PHP edits, and a manifest-driven production build that is enqueued correctly through `wp_enqueue_*` once you ship.

## Stack

- **Vite 6** — dev server, HMR, production bundler
- **Vue 3** — opt-in islands; mount components onto any DOM node
- **Tailwind CSS v4** — via the official `@tailwindcss/vite` plugin (no PostCSS, no `tailwind.config.js` required)
- **vite-plugin-full-reload** — auto-reload the browser when `.php` files change
- **WordPress** ≥ 6.4 / **PHP** ≥ 8.0

## Requirements

- Node.js 20 LTS or newer
- npm 10+ (or your package manager of choice)
- A working WordPress site you can drop a theme into (Local, Lando, ddev, Docker Desktop, MAMP, a remote dev server — anything)

## Quick start

```bash
# 1. Install dependencies
npm install

# 2. Place this folder inside wp-content/themes/ as `vite-wordpress-theme/`
#    (or symlink it — see below)

# 3. Activate the theme in WP Admin → Appearance → Themes

# 4. Start the dev server (Vite + HMR)
npm run dev

# 5. Visit your WordPress site (NOT localhost:5173 — that is just the asset server)
```

While `npm run dev` is running, the theme detects a `.vite-dev-server` flag file written by Vite and switches to loading assets from `http://localhost:5173`. Stop the dev server (Ctrl+C) and the flag file is removed; the theme falls back to the production build in `dist/`.

### Activating the theme in WordPress

The folder name **is** the theme slug. Two common ways to install:

**Option A — copy or clone directly into `themes/`:**

```bash
cd /path/to/wordpress/wp-content/themes
git clone https://github.com/<you>/vite-wordpress-theme.git
cd vite-wordpress-theme
npm install
```

**Option B — develop anywhere, symlink into `themes/`:**

```bash
ln -s /absolute/path/to/vite-wordpress-theme \
      /path/to/wordpress/wp-content/themes/vite-wordpress-theme
```

Then activate in **WP Admin → Appearance → Themes**.

## Production build

```bash
npm run build      # one-shot build
npm run watch      # rebuild on change (no dev server, no HMR)
```

`npm run build` writes hashed bundles to `dist/` and a `dist/.vite/manifest.json` that `functions.php` reads to enqueue the right files. **Commit `dist/` only if you want zero-build deployments;** otherwise add a build step to your deploy pipeline.

## Working with Docker Desktop

If your WordPress install runs in a Docker Desktop container (Local, ddev, Lando, custom `docker-compose.yml`, etc.) and you run `npm run dev` on the host, a few things matter:

1. **The Vite dev server runs on the host machine, not in the container.** The theme injects `<script src="http://localhost:5173/...">` tags that the **browser** loads — so the URL only needs to be reachable from your browser, which it is. You do not need to expose Vite into the WP container.

2. **File watching across the bind mount needs polling.** Docker Desktop on macOS/Windows does not forward `fsevents`/`inotify` reliably across the bind mount, so `vite.config.js` already enables `server.watch.usePolling: true`. Leave it on. (Linux hosts can disable polling for slightly snappier rebuilds.)

3. **If you run `npm run dev` *inside* the container instead** (not the default), update `vite.config.js`:
   - Set `server.host: '0.0.0.0'` so it binds to all interfaces.
   - Set `server.hmr.host` to a hostname your browser can reach (often `localhost` if port 5173 is published, or your container's host alias).
   - Publish port 5173 in your `docker-compose.yml`.

4. **CORS / mixed content.** The dev server runs on plain HTTP. If your WordPress site uses HTTPS, modern browsers will block mixed-content module scripts. Either run WP over HTTP locally, or add a TLS plugin to Vite (e.g. `vite-plugin-mkcert`) and serve `https://localhost:5173`.

## Project structure

```
vite-wordpress-theme/
├── functions.php           Theme bootstrap + Vite asset enqueueing
├── header.php              Site <head> + opening markup
├── footer.php              Closing markup + wp_footer
├── index.php               Default loop
├── page.php                Single page template
├── single.php              Single post template
├── sidebar.php             Empty stub (kept so get_sidebar() works)
├── style.css               WordPress theme metadata
├── vite.config.js          Vite + Tailwind + Vue + PHP full-reload config
├── package.json
├── images/                 Static images served from theme root (empty)
├── public/                 Vite `publicDir` — files copied verbatim into dist
│   └── fonts/              (empty — drop self-hosted fonts here)
├── inc/                    PHP includes (empty — your custom functions go here)
├── src/
│   ├── main.css            Tailwind v4 entry → `@import "tailwindcss";`
│   └── vue/
│       ├── main.js         Vue bootstrap (mounts <App /> to #app if present)
│       └── App.vue         Placeholder root component
└── dist/                   Generated by `npm run build` (ignored by git)
```

## Where to add things

- **A new Vue component:** drop a `.vue` file in `src/vue/components/`, import it in `src/vue/main.js`, and mount it onto a DOM element rendered by your PHP. The default `main.js` mounts `App.vue` onto `#app` — copy that pattern for additional islands.
- **Tailwind utilities:** just write classes in your `.php`, `.vue`, or `.html` — Tailwind v4 scans them automatically. Add custom theme tokens, base styles, or plugins inside `src/main.css` using the v4 CSS-first config syntax (`@theme { ... }`, `@layer base { ... }`, etc.).
- **PHP includes:** add files to `inc/` and `require` them from `functions.php`.
- **Images, fonts, static assets:**
  - `public/` → copied 1:1 to `dist/` and referenced from CSS/HTML by absolute path (`/fonts/...`).
  - `images/` → use Vite's `@images` alias from JS/Vue (`import logo from '@images/logo.svg'`).

## How dev mode is detected

`vite.config.js` registers a small inline plugin that writes `.vite-dev-server` to the theme root on `configureServer` and removes it on `closeBundle`. `functions.php` checks for that file via `vite_wp_theme_is_dev()`:

- **Dev (file present):** inject `<script type="module">` tags pointing at `http://localhost:5173`.
- **Prod (file absent):** read `dist/.vite/manifest.json` and enqueue hashed CSS + JS modules.

If the dev server crashes uncleanly, you may end up with a stale `.vite-dev-server` file. Delete it manually and you are back to production-asset mode.

## Customizing the dev origin

If you need to run Vite on a different host or port (e.g. inside a container, on a different port), edit two places:

1. `vite.config.js` → `server.port`, `server.origin`, `server.hmr.host`
2. `functions.php` → `VITE_WP_THEME_DEV_ORIGIN` constant

## License

GPL-2.0-or-later (matches WordPress core).
