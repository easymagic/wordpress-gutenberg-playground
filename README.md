# WordPress practice playground

A local WordPress site for a developer who already knows PHP, Laravel, and React, and wants to practice the WordPress skills test: custom Gutenberg blocks, Elementor, WooCommerce, Gitflow, and an NPM/Webpack build.

You do not need to learn a new language. You need the WordPress names for ideas you already know.

| You already know | WordPress name |
| --- | --- |
| Laravel package / service provider | Plugin. The main PHP file is the entry point. |
| Events and middleware | Hooks. `add_action` runs your code. `add_filter` changes a value. |
| Artisan | WP-CLI. `./bin/wp.sh plugin list` |
| A React component | A Gutenberg block. `block.json` is the schema. `edit.js` is the editor UI. |
| Saving JSX to the database | A **static** block. `save.js` writes HTML into the page. |
| A Blade view rendered on each request | A **dynamic** block. `render.php` runs on each view. `save.js` returns `null`. |
| Eloquent | `WP_Query`, plus WooCommerce product objects |
| `.env` | `.env` in this repo, read by Docker Compose |

WordPress stores page content in the `post_content` column. A block is not a React mount on the public site. It is an HTML comment plus HTML:

```html
<!-- wp:playground/testimonial {"alignment":"left"} -->
<div class="playground-testimonial">...</div>
<!-- /wp:playground/testimonial -->
```

The editor reads that comment, runs your React `edit` component, then writes the comment back when you press Update.

## What is included

- WordPress on PHP 8.4 and MariaDB 11.4, both official multi-arch images (Intel and Apple Silicon)
- WP-CLI
- Optional Adminer database UI
- Free plugins installed by the setup script: Elementor, WooCommerce, Advanced Custom Fields
- Custom plugin `Playground Blocks` with two blocks:
  - **Testimonial** — static block, React edit UI, `save.js`
  - **Latest products** — dynamic block, PHP `render.php`
- A small child theme of Twenty Twenty-Five
- A one-command setup, plus teardown and reset

WordPress core, uploads, and the database live in Docker volumes. They are not in git. The custom plugin, child theme, and setup scripts are in git. The compiled block assets are committed, so the site works before you run npm.

## Prerequisites

Install these on your Mac:

1. [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Apple Silicon or Intel). Start it and wait until it says it is running.
2. Git
3. Node.js **22.22 or newer** (`node -v`). The block build uses `@wordpress/scripts`, and that package requires this Node line. [nodejs.org](https://nodejs.org/) or `nvm` both work. You only need Node when you change a block. The committed build is enough to view the blocks.
4. `curl` (already on macOS)

You do not need PHP or MySQL on the Mac. They run inside Docker.

## Clone and start

```bash
git clone https://github.com/easymagic/wordpress-gutenberg-playground.git
cd wordpress-gutenberg-playground
cp .env.example .env
make setup
```

`make setup` does all of this:

1. Copies `.env.example` to `.env` if you forgot
2. Starts MariaDB, WordPress, and the named volumes
3. Installs WordPress with WP-CLI
4. Sets permalinks to `/%postname%/`
5. Installs and activates Elementor, WooCommerce, and Advanced Custom Fields
6. Activates Playground Blocks and the child theme
7. Skips the WooCommerce onboarding wizard, turns off Coming Soon, and enables cash on delivery
8. Creates a virtual sample product and two practice pages

The first run downloads images and plugins. It can take several minutes. Later runs are faster. If WordPress is already installed, setup skips `core install` and only checks plugins and pages.

### Log in

| | |
| --- | --- |
| Site | http://localhost:8080 |
| Admin | http://localhost:8080/wp-admin |
| User | `admin` |
| Password | value of `WP_ADMIN_PASSWORD` in `.env` (the example is `admin`) |

These passwords are for your laptop only. Do not put this stack on a public server as-is.

The homepage is the **Block practice** page. It already contains the Latest products block.

Other URLs after setup:

- http://localhost:8080/block-practice/
- http://localhost:8080/elementor-practice/
- http://localhost:8080/shop/
- http://localhost:8080/product/practice-hoodie/
- http://localhost:8080/checkout/

## Commands

| Command | What it does |
| --- | --- |
| `make setup` | Start the stack and install WordPress |
| `make start` | Start containers, do not reinstall |
| `make stop` | Stop containers, keep the database |
| `make teardown` | Remove containers, keep the database and uploads |
| `make reset` | Delete the database and WordPress volume, then run setup again |
| `make logs` | Follow logs |
| `make ps` | Container status |
| `make adminer` | Start Adminer at http://localhost:8081 |
| `make wp ARGS="plugin list"` | Any WP-CLI command |
| `./bin/wp.sh post list --post_type=page` | Same thing, as a script |
| `make lint` | `php -l` on the PHP in this repo. Needs PHP CLI on the Mac. The site does not. |
| `make build-blocks` | `npm install` and production build of the blocks |

`make reset` deletes every page, product, and user in the Docker volumes. Your plugin and theme files stay on disk, because they are bind-mounted from the repo.

Adminer login (after `make adminer`):

- Server: `db`
- User: `wordpress` (`MYSQL_USER`)
- Password: `wordpress` (`MYSQL_PASSWORD`)
- Database: `wordpress`

A commented phpMyAdmin service is in `docker-compose.yml` if you prefer that UI. Adminer is the one wired up, because the image is small and works on Apple Silicon.

## Where the block code lives

```text
wp-content/plugins/playground-blocks/
├── playground-blocks.php          Plugin entry. Registers blocks and one shortcode.
├── package.json                   @wordpress/scripts (Webpack under the hood)
├── src/testimonial/               Static block. Edit these files.
│   ├── block.json                 Schema, apiVersion 3, attributes
│   ├── index.js                   registerBlockType
│   ├── edit.js                    React UI in the editor
│   ├── save.js                    HTML stored in the database
│   ├── style.scss                 Front and editor styles
│   └── editor.scss                Editor-only styles
├── src/latest-products/           Dynamic block.
│   ├── block.json
│   ├── edit.js                    Sidebar controls + PHP preview
│   ├── render.php                 Real output. Runs on each request.
│   ├── style.scss
│   └── editor.scss
└── build/                         Compiled files. WordPress loads these.
```

WordPress does **not** read `src/`. It reads `build/`, because `playground-blocks.php` calls `register_block_type()` on each `build/<block>/block.json`.

The child theme is `wp-content/themes/playground-tt5-child/`. It only adds `functions.php`, `style.css`, and an empty `theme.json`. Templates come from Twenty Twenty-Five. Use the child theme for PHP practice that is not a block (checkout fields, ACF output).

`wp-content/mu-plugins/playground-public-store.php` is a must-use plugin. WordPress loads it automatically. It turns WooCommerce Coming Soon back off if the dashboard switches it on. Delete that file if you want to practice Coming Soon mode.

## Edit a block and rebuild

Node is required for this part.

```bash
cd wp-content/plugins/playground-blocks
npm install
npm run start
```

`npm install` downloads `@wordpress/scripts` and the `@wordpress/*` packages. Those packages are for the build, the linter, and editor autocomplete. The site in the browser still loads block editor scripts from WordPress core.

`npm run start` watches `src/` and rebuilds `build/` as you save. Leave it running. Reload the editor tab after a rebuild.

For a one-off production build:

```bash
npm run build
```

Or from the repo root: `make build-blocks`.

What to change:

- Text and controls in the editor: `src/testimonial/edit.js`
- HTML that is stored in the page: `src/testimonial/save.js`
- Field names and defaults: `attributes` in `src/testimonial/block.json`
- Look of the card: `src/testimonial/style.scss`
- The product list markup: `src/latest-products/render.php`

`render.php` is PHP, but WordPress still loads the copy in `build/latest-products/render.php`. `npm run start` copies it for you. If the watcher is not running, run `npm run build` after a PHP change in `src/`.

A PHP change in `functions.php` or `playground-blocks.php` does **not** need npm. Reload the page. That split surprises people. Remember it.

The committed `build/` folder is there so a classmate can open the site without Node. After you change `src/`, rebuild and commit `build/` too if you want the repo to stay runnable without npm.

## Add the Testimonial block in Gutenberg

1. Log in and open **Pages → Block practice**.
2. Click **Edit**. Do not click **Edit with Elementor** on this page.
3. Click the block inserter (**+**).
4. Open the **Playground** category.
5. Insert **Testimonial**.
6. Type the heading, quote, name, and role. They are `RichText` fields.
7. Click **Add image** and pick a file from the media library. That is `MediaUpload`.
8. Open the right sidebar (**Settings**, the square icon). Under **Block**, set alignment and colours. Those are `InspectorControls`. The same alignment control is also in the top toolbar.
9. Press **Update** (or **Save**).
10. Open the page on the front. The card is normal HTML from `save.js`. There is no React on the public page.

If the block shows “Attempt recovery” or “This block contains unexpected or invalid content”, the saved HTML does not match `save.js`. This happens when `save.js` changes after the page was saved. Click **Attempt recovery**, check the card, and update the page. That is normal while you develop a static block. The dynamic block does not have this problem, because it does not store HTML.

## Build a page with Elementor

Gutenberg and Elementor can both be active. They do not edit the same content well.

- Gutenberg stores blocks in `post_content`.
- Elementor stores its layout in post meta (`_elementor_data`) and, when you edit with Elementor, it takes over that page.

Use one editor per page.

1. Open **Pages → Elementor practice**.
2. Click **Edit with Elementor**, not **Edit**.
3. Skip any leftover Elementor prompts. Setup already sets `elementor_onboarded`.
4. Drag a **Heading**, a **Text Editor**, an **Image**, and a **Button** into a section.
5. Press **Publish**.
6. View the page. Elementor’s CSS renders it. The block editor is not involved.

To show the custom product list inside Elementor, add a **Shortcode** widget and paste:

```text
[playground_latest_products count="3" title="Latest from the shop"]
```

The shortcode is registered in `playground-blocks.php`. It calls `render_block()` for `playground/latest-products`. Elementor does not understand our React block directly. The shortcode is the bridge.

Do not try to build the Testimonial block inside the Elementor canvas. Build that one on the Block practice page.

## WooCommerce sample product

Setup creates **Practice Hoodie**:

- Price: £42
- Virtual product, so checkout does not ask for a shipping rate
- SKU: `PRACTICE-HOODIE`
- Cash on delivery is enabled
- Shop, cart, checkout, and account pages exist

Try the flow:

1. Open http://localhost:8080/product/practice-hoodie/
2. Add it to the basket
3. Open checkout and place an order with cash on delivery

If the shop shows a Coming Soon page, run:

```bash
./bin/wp.sh option update woocommerce_coming_soon no
./bin/wp.sh option update woocommerce_store_pages_only no
```

The mu-plugin should already do this on the next request.

Useful WP-CLI checks:

```bash
./bin/wp.sh plugin list
./bin/wp.sh wc product list --user=1
./bin/wp.sh eval 'foreach (["playground/testimonial","playground/latest-products"] as $n) { echo $n, " ", WP_Block_Type_Registry::get_instance()->is_registered($n) ? "yes" : "no", PHP_EOL; }'
./bin/wp.sh eval 'echo render_block(["blockName"=>"playground/latest-products","attrs"=>["count"=>1,"title"=>"Check"],"innerBlocks"=>[],"innerHTML"=>"","innerContent"=>[]]);'
```

## Gitflow example

Work as if `main` is production and `develop` is integration. This repo’s pull requests still target `main`. Use the flow below on your own practice commits.

```bash
git checkout main
git pull
git checkout -b develop
git push -u origin develop

git checkout develop
git checkout -b feature/testimonial-rating

# Edit the block, rebuild, commit src/ and build/
git add wp-content/plugins/playground-blocks
git commit -m "Add a star rating to the testimonial block"
git push -u origin feature/testimonial-rating
```

Open a pull request from `feature/testimonial-rating` into `develop`. After it is merged:

```bash
git checkout develop
git pull
git checkout main
git merge --no-ff develop
git tag -a v0.2.0 -m "Practice release"
git push origin main --follow-tags
```

Branch names to use:

- `feature/*` for new work
- `bugfix/*` for a fix against `develop`
- `hotfix/*` only when you must patch `main` directly
- `release/*` when you prepare a tag

Do not commit `.env`, `node_modules/`, or a database dump.

## Project layout

```text
docker-compose.yml          WordPress, MariaDB, WP-CLI, optional Adminer
.env.example                Credentials template. No real secrets.
bin/setup.sh                Install WordPress and plugins
bin/teardown.sh             Remove containers, keep data
bin/reset.sh                Wipe volumes and install again
bin/wp.sh                   WP-CLI passthrough
docker/configure-site.php   Pages, sample product, theme, block check
wp-content/plugins/         Only playground-blocks is in git
wp-content/themes/          Only the child theme is in git
wp-content/mu-plugins/      Keeps the local shop public
```

Named volumes:

- `wp-playground-db` — MariaDB files
- `wp-playground-wordpress` — WordPress core, uploads, and plugins installed by WP-CLI

The custom plugin and child theme are bind-mounted over those folders inside the volume. `make reset` deletes the volumes. It does not delete the bind-mounted source.

## Troubleshooting

### Port 8080 is already in use

Edit `.env`:

```bash
WP_PORT=8088
WP_URL=http://localhost:8088
```

`WP_URL` must use the same port. WordPress stores that URL in the database. Then:

```bash
make teardown
make reset
```

`make reset` is the right follow-up when the site was already installed on the old URL. A new install writes the new URL. If you only change the port and keep the old database, update the URL with:

```bash
./bin/wp.sh search-replace 'http://localhost:8080' 'http://localhost:8088' --skip-columns=guid
```

### Apple Silicon and image architecture

The WordPress, WP-CLI, MariaDB 11.4, and Adminer images publish `linux/arm64` and `linux/amd64`. Docker Desktop pulls the one that matches your Mac.

Do not add `platform: linux/amd64` unless an image has no arm64 build. Forcing amd64 on Apple Silicon runs under emulation. It is slow, and a bad pull shows `exec format error`.

If you see `exec format error` or a platform warning:

```bash
docker compose pull
make reset
```

### File permissions

- Edit plugin and theme files on the Mac, in this repo. They are bind-mounted into the container.
- Uploads and WordPress core live in the Docker volume, owned by the web user (uid 33). You usually do not edit those on the host.
- WP-CLI runs as uid 33 so files it creates match Apache. The CLI image’s own `www-data` user is uid 82 on Alpine. The compose file pins `33:33` on purpose.
- If Docker cannot see the project folder, open Docker Desktop → Settings → Resources → File Sharing and allow the folder that holds the repo.
- If the editor says the plugin is missing its build, run `npm run build` inside `wp-content/plugins/playground-blocks`.

### White screen or “database connection” error

```bash
make logs
./bin/wp.sh core version
```

PHP errors are logged inside the container:

```bash
docker compose exec wordpress tail -n 80 /var/www/html/wp-content/debug.log
```

`WP_DEBUG` is on. Errors are logged, not printed on the page.

### Block is not in the inserter

```bash
./bin/wp.sh plugin status playground-blocks
./bin/wp.sh eval 'echo WP_Block_Type_Registry::get_instance()->is_registered("playground/testimonial") ? "yes" : "no";'
```

Hard-refresh the editor (`Cmd+Shift+R`). If `build/testimonial/block.json` is missing, run the npm build.

### npm or Node errors

`@wordpress/scripts` 37 needs Node 22.22 or newer. An older Node fails the install. Upgrade Node, then delete `node_modules` and run `npm install` again.

### Passwords and the dollar sign

Docker Compose treats `$` in `.env` as a variable. Use simple local passwords, or escape a dollar as `$$`.

### Setup fails halfway

Read the last WP-CLI error, then run `make setup` again. It is safe to repeat. To start completely clean, run `make reset`.

## Practice exercises

These match tasks a WordPress skills test often gives. Do them on a `feature/*` branch. Do not look for a hidden answer key in this repo. The starter code is the working baseline.

### 1. Add a required checkout field

The Practice Hoodie can be checked out with cash on delivery. Add a required **Gift message** box.

WooCommerce checkout is often the **Checkout block** now, not the old shortcode. Support the style this site uses first.

- Block checkout: `woocommerce_register_additional_checkout_field()` on `woocommerce_init`. The field id must contain a `/`, for example `playground/gift-message`. Put the code in `wp-content/themes/playground-tt5-child/functions.php`. No npm build is needed.
- Classic shortcode checkout: filter `woocommerce_checkout_fields` and add a required textarea on the `order` group. Validate it with `woocommerce_checkout_process`.

Done when an empty gift message blocks the order, and a filled message is visible on the order in wp-admin.

### 2. Make a new block attribute work

Add a `rating` attribute to the Testimonial block (number, 1 to 5, default 5).

- Declare it in `src/testimonial/block.json`
- Add a `RangeControl` in `InspectorControls` in `edit.js`
- Show five stars (or the number) in `edit.js` and in `save.js`
- Style the stars in `style.scss`
- Rebuild with `npm run start`
- Put the block on the page, change the rating, update, and confirm the front shows the same value

If the front stays on the old markup, you forgot `save.js`, or the page needs **Attempt recovery** because the static HTML changed.

### 3. Improve Core Web Vitals on the product list

The Latest products block prints images with `the_post_thumbnail( 'medium' )` in `src/latest-products/render.php`.

- Give the first image `fetchpriority="high"` and `loading="eager"`
- Keep `loading="lazy"` on the later images
- Make sure width and height are present so the layout does not jump
- Run Lighthouse on the Block practice page (mobile) and note LCP

Upload a featured image to the Practice Hoodie first, or the list has no image to improve. In wp-admin: **Products → Practice Hoodie → Product image**.

### 4. Turn a Figma section into a block

Build a new static block, `playground/promo-banner`, from this section:

- Eyebrow label: “New”
- Heading
- Two short lines of text
- A button with a label and a URL
- An image on the right
- Sand background `#f3efe4`, rust button `#9a3412`, 16px radius, two columns that stack under 600px

Use `block.json` (`apiVersion` 3), `RichText` or `TextControl` for the text, `MediaUpload` for the image, and `InspectorControls` for the button URL. Register the folder in `playground_blocks_register()` in `playground-blocks.php`. Rebuild, insert the block, and check the front.

This is the same shape as the Testimonial block. Copy that folder and change it. Do not edit `build/` by hand.

### 5. Show an ACF field group

Advanced Custom Fields is active.

- Create a field group **Team member**, shown on pages
- Fields: name (text), role (text), photo (image, return array)
- Save the field group
- On the Block practice page, fill the fields
- Render them under the content

For a block theme, a good place is a small dynamic block `playground/team-member` whose `render.php` calls `get_field()`. Guard with `function_exists( 'get_field' )`. Alternatively hook `the_content`, but a block is the better sample for this test.

Optional extra: set the field group to save local JSON into `wp-content/plugins/playground-blocks/acf-json/`, and commit that JSON. Then the fields exist after `make reset` without clicking in the UI.

### 6. Ship the rating with Gitflow

Take exercise 2 (or a one-line copy fix) through the branch flow in the Gitflow section above: `feature/testimonial-rating` → `develop` → `main`. The pull request description should say what changed, how you rebuilt the block, and how you checked the editor and the front.

## How the pieces connect

```text
Mac browser :8080
    → wordpress container (PHP 8.4, Apache)
        → MariaDB container (volume wp-playground-db)
        → bind mount: playground-blocks, child theme, mu-plugin
    → wpcli container (one-off, same mounts, uid 33)
```

`make setup` uses WP-CLI for the install because clicking through the WordPress and WooCommerce wizards is slow and easy to get wrong. You can still click through wp-admin after that. That is the point of the playground.
