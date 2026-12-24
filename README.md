<div align="center">

<img width="120" src="resources/images/avand-logo.svg" alt="Avandora logo">

# Avandora

**An open-source, highly customizable online shop built on Laravel.**

[![Version](https://img.shields.io/badge/version-4.0-098259?style=flat-square)](https://github.com/4xmen/avandora/releases)
[![Laravel](https://img.shields.io/badge/Laravel-13-098259?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4+-098259?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![Vue](https://img.shields.io/badge/Vue-3-098259?style=flat-square&logo=vuedotjs&logoColor=white)](https://vuejs.org)
[![License](https://img.shields.io/badge/license-GPL--3.0-00585a?style=flat-square)](LICENSE)

[Documentation](https://4xmen.github.io/avandora-docs/) · [مستندات فارسی](https://4xmen.github.io/avandora-docs/fa) · [README فارسی](README-fa.md) · [Docker guide](docker/README.md)

<br>

<img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/hero.webp" alt="Avandora admin panel in light and dark themes" width="900">

</div>

## About

Avandora is the new name of **xShop**. From version 4 the project has a new name, logo and admin panel, and keeps
building on the code and community behind xShop. It gives you a complete shop — products, orders, customers,
content and a theme builder — that you can shape to your brand without forking the core.

## Highlights

| Feature | What you get |
| --- | --- |
| **Admin panel** | A calm, flat panel in light and dark themes, with charts, quick edit, bulk actions and a full RTL/LTR layout |
| **Theme builder** | Build the storefront from reusable parts per area (header, slider, product grid…), each with its own Blade, SCSS and JS |
| **Multilingual** | Right-to-left and left-to-right languages side by side, with AI-assisted translation of content |
| **SEO foundation** | Clean URLs, structured data and meta handling out of the box, so shops don't have to think about technical SEO |
| **Vue + Laravel** | Interactive widgets (pickers, editors, uploaders) written in Vue 3 on top of a Laravel 13 back end |
| **WordPress migration** | Move groups, posts, categories and WooCommerce products over with one command each |
| **Developer friendly** | Generators for CRUD controllers and theme parts, image seeders and a Docker image |
| **Payments** | PayPal, Zarinpal and Zibal gateways are supported out of the box |

<p align="center">
  <img src="thirdparty/assets/paypal.svg" height="40" alt="PayPal">&nbsp;&nbsp;&nbsp;
  <img src="thirdparty/assets/zarinpal.svg" height="40" alt="Zarinpal">&nbsp;&nbsp;&nbsp;
  <img src="thirdparty/assets/zibal.svg" height="40" alt="Zibal">
</p>

## Screenshots

<table>
  <tr>
    <td width="50%"><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/products-light.webp" alt="Product list"></td>
    <td width="50%"><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/product-form-dark.webp" alt="Product form, dark theme"></td>
  </tr>
  <tr>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/invoices-light.webp" alt="Invoices with status chips"></td>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/login-dark.webp" alt="Login"></td>
  </tr>
  <tr>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/error-404.webp" alt="Branded error page"></td>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/mobile-fa.webp" alt="Persian panel on mobile"></td>
  </tr>
</table>

## Quick start

> [!TIP]
> For a full setup guide see the [documentation](https://4xmen.github.io/avandora-docs/). The steps below are a short summary.

### With Docker

```bash
git clone https://github.com/4xmen/avandora.git
cd avandora
AUTO_SEED=true docker compose up -d --build
```

Open <http://localhost:8080> for the shop and `/dashboard` for the admin panel. The [Docker guide](docker/README.md)
covers configuration, volumes and updates.

### Local development

Create a database first, then:

```bash
git clone https://github.com/4xmen/avandora.git
cd avandora
cp .env.example .env          # set your database, URL and mail settings
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Front-end assets:

```bash
pnpm install
php artisan client            # bundles the theme parts used by your shop
pnpm dev                      # or: pnpm build
```

> [!NOTE]
> If pnpm asks to approve build scripts (`pnpm approve-builds`), approve `esbuild` and `@parcel/watcher`.
> On Windows, run `pnpm install @rollup/rollup-win32-x64-msvc` if `pnpm dev` fails to start.

**Default accounts** — `developer@example.com` (developer) and `admin@example.com` (admin), password `password`.
Change them before going live.

## Requirements

- PHP 8.4 or newer with `gd`, `sqlite3` and `soap`
- MySQL, MariaDB or SQLite
- Composer, Node.js and pnpm
- ImageMagick on the server is recommended for faster image processing

## Deployment

<details>
<summary><b>Install on a server</b></summary>

We recommend a VPS. Create a database, then:

```bash
cd /home/[user]/[public_html]
git clone https://github.com/4xmen/avandora.git .   # empty the folder first if this fails
cp .env.example .env
nano .env                                           # database, APP_URL, mail…
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
pnpm install
php artisan client
pnpm build
```

</details>

<details>
<summary><b>Optimize for production</b></summary>

```bash
nano .env                                           # APP_DEBUG=false, APP_ENV=production
composer install --optimize-autoloader --no-dev
php artisan optimize
```

</details>

<details>
<summary><b>Scheduler (cron)</b></summary>

```bash
crontab -e
```

```bash
* * * * * cd /home/[user]/[project-root] && php artisan schedule:run >> /dev/null 2>&1
```

</details>

## For developers

| Command | What it does |
| --- | --- |
| `php artisan make:xcontroller User` | Creates a controller with semi-automatic CRUD and activity logs for a model |
| `php artisan make:part PartName segment` | Creates a theme part (`segment`: `group`, `category`, `preloader`…) |
| `php artisan client` | Bundles the SCSS and JS of the theme parts your shop uses |
| `php artisan build` | Runs the front-end build safely |

A theme part lives in its own folder:

| File | Purpose |
| --- | --- |
| `PartName.php` | `onAdd`, `onRemove` and `onMount` hooks |
| `PartName.blade.php` | Markup |
| `PartName.scss` | Styles |
| `PartName.js` | Behaviour |
| `screenshot.png` | Preview shown in the theme builder |

The admin panel's design language, tokens and rules are documented in
[`resources/sass/panel/DESIGN_RULES.md`](resources/sass/panel/DESIGN_RULES.md).

<details>
<summary><b>Seed demo images</b></summary>

```bash
php artisan seeding:prepare                 # download and prepare sample images
php artisan seeding:image Product digital   # one model: Group, Category, Post, Product or Slider
php artisan seeding:all digital             # every model
```

Images are read from `database/seeders/images/<directory>`. Bundled directories: `bag`, `clothe`, `digital`,
`sport`, `posts` and `makeup`; add your own folder to use your own images.

</details>

## Migrate from WordPress and WooCommerce

<details>
<summary><b>Show the steps</b></summary>

1. Install Avandora as above (a local install is best for the migration).
2. Install the xshift plugin from the `thirdparty` folder on your WordPress site.
3. Run these commands in the Avandora folder, using your WordPress address:

```bash
php artisan xshift group http://wp.test/
php artisan xshift post http://wp.test/
php artisan xshift category http://wp.test/
php artisan xshift product http://wp.test/
```

If the import needs an empty database, clear it first:

```bash
php artisan xshift clear
```

> [!WARNING]
> `xshift clear` truncates all content and product data on the current install.

A migration can take from a minute to several hours, depending on how much content and how many images the old
site has.

</details>

## Previous versions

xShop v1 is still available at [4xmen/avandora.v1](https://github.com/4xmen/avandora.v1).

## License

Avandora is open-source software licensed under the [GPL-3.0](LICENSE). Panel icons are from
[Hugeicons Free](https://hugeicons.com) (MIT).

<p align="center">Developed with ❤️ by <a href="https://github.com/4xmen">4xmen</a></p>
