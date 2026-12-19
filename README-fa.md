<div dir="rtl">

<div align="center">

<img width="120" src="resources/images/avand-logo.svg" alt="لوگوی Avandora">

# Avandora

**فروشگاه‌ساز متن‌باز و بسیار قابل شخصی‌سازی، ساخته‌شده با لاراول**

[![Version](https://img.shields.io/badge/version-4.0-098259?style=flat-square)](https://github.com/4xmen/avandora/releases)
[![Laravel](https://img.shields.io/badge/Laravel-13-098259?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4+-098259?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![Vue](https://img.shields.io/badge/Vue-3-098259?style=flat-square&logo=vuedotjs&logoColor=white)](https://vuejs.org)
[![License](https://img.shields.io/badge/license-GPL--3.0-00585a?style=flat-square)](LICENSE)

[مستندات فارسی](https://4xmen.github.io/avandora-docs/fa) · [Documentation](https://4xmen.github.io/avandora-docs/) · [English README](README.md) · [راهنمای Docker](docker/README.md)

<br>

<img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/hero.webp" alt="پنل مدیریت Avandora در تم روشن و تیره" width="900">

</div>

## درباره Avandora

Avandora نام تازه‌ی **xShop** است. از نسخه‌ی ۴، پروژه نام، لوگو و پنل مدیریت تازه‌ای گرفته و همچنان بر پایه‌ی کد و
جامعه‌ی xShop جلو می‌رود. Avandora یک فروشگاه کامل به شما می‌دهد — محصول، سفارش، مشتری، محتوا و قالب‌ساز —
که می‌توانید بدون دست بردن در هسته، آن را با برند خودتان هماهنگ کنید.

## امکانات

| امکان | توضیح |
| --- | --- |
| **پنل مدیریت** | پنلی آرام و تخت در تم روشن و تیره، با نمودار، ویرایش سریع، عملیات گروهی و چیدمان کامل راست‌به‌چپ و چپ‌به‌راست |
| **قالب‌ساز** | ساخت ویترین فروشگاه از بخش‌های قابل استفاده‌ی دوباره در هر ناحیه (سربرگ، اسلایدر، شبکه‌ی محصولات…)، هر کدام با Blade، SCSS و JS خودش |
| **چندزبانه** | زبان‌های راست‌به‌چپ و چپ‌به‌راست در کنار هم، با ترجمه‌ی محتوا به کمک هوش مصنوعی |
| **پایه‌ی سئو** | نشانی‌های تمیز، داده‌های ساخت‌یافته و مدیریت متا از همان ابتدا، تا فروشگاه‌ها نگران سئوی فنی نباشند |
| **Vue و لاراول** | ابزارهای تعاملی (انتخابگرها، ویرایشگرها، بارگذارها) با Vue 3 روی پشتوانه‌ی Laravel 13 |
| **انتقال از وردپرس** | انتقال گروه‌ها، نوشته‌ها، دسته‌بندی‌ها و محصولات ووکامرس، هر کدام با یک دستور |
| **مناسب توسعه‌دهنده** | سازنده‌ی کنترلر CRUD و بخش قالب، seeder تصاویر و ایمیج Docker |
| **درگاه پرداخت** | پشتیبانی پیش‌فرض از PayPal، زرین‌پال و زیبال |

<p align="center">
  <img src="thirdparty/assets/paypal.svg" height="40" alt="PayPal">&nbsp;&nbsp;&nbsp;
  <img src="thirdparty/assets/zarinpal.svg" height="40" alt="زرین‌پال">&nbsp;&nbsp;&nbsp;
  <img src="thirdparty/assets/zibal.svg" height="40" alt="زیبال">
</p>

## تصاویر

<table>
  <tr>
    <td width="50%"><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/products-light.webp" alt="فهرست محصولات"></td>
    <td width="50%"><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/product-form-dark.webp" alt="فرم محصول در تم تیره"></td>
  </tr>
  <tr>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/invoices-light.webp" alt="صورت‌حساب‌ها با وضعیت"></td>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/login-dark.webp" alt="ورود"></td>
  </tr>
  <tr>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/error-404.webp" alt="صفحه‌ی خطا"></td>
    <td><img src="https://raw.githubusercontent.com/4xmen/avandora/readme-assets/mobile-fa.webp" alt="پنل فارسی در موبایل"></td>
  </tr>
</table>

## شروع سریع

> [!TIP]
> برای راه‌اندازی کامل به [مستندات](https://4xmen.github.io/avandora-docs/fa) مراجعه کنید. مراحل زیر فقط یک خلاصه است.

### با Docker

<div dir="ltr">

```bash
git clone https://github.com/4xmen/avandora.git
cd avandora
AUTO_SEED=true docker compose up -d --build
```

</div>

فروشگاه روی <http://localhost:8080> و پنل مدیریت روی `/dashboard` در دسترس است.
[راهنمای Docker](docker/README.md) تنظیمات، volume ها و به‌روزرسانی را توضیح می‌دهد.

### توسعه روی سیستم خودتان

ابتدا یک دیتابیس بسازید، سپس:

<div dir="ltr">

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

</div>

فایل‌های فرانت‌اند:

<div dir="ltr">

```bash
pnpm install
php artisan client            # bundles the theme parts used by your shop
pnpm dev                      # or: pnpm build
```

</div>

> [!NOTE]
> اگر pnpm برای اجرای build script ها تأیید خواست (`pnpm approve-builds`)، `esbuild` و `@parcel/watcher` را تأیید کنید.
> در ویندوز اگر `pnpm dev` اجرا نشد، `pnpm install @rollup/rollup-win32-x64-msvc` را اجرا کنید.

**حساب‌های پیش‌فرض** — `developer@example.com` (توسعه‌دهنده) و `admin@example.com` (مدیر) با گذرواژه‌ی `password`.
پیش از انتشار سایت آن‌ها را تغییر دهید.

## پیش‌نیازها

- PHP نسخه‌ی ۸.۴ یا بالاتر با افزونه‌های `gd`، `sqlite3` و `soap`
- MySQL، MariaDB یا SQLite
- Composer، Node.js و pnpm
- نصب ImageMagick روی سرور برای پردازش سریع‌تر تصاویر توصیه می‌شود

## انتشار روی سرور

<details>
<summary><b>نصب روی سرور</b></summary>

پیشنهاد ما سرور مجازی (VPS) است. یک دیتابیس بسازید، سپس:

<div dir="ltr">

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

</div>

</details>

<details>
<summary><b>بهینه‌سازی برای نسخه‌ی نهایی</b></summary>

<div dir="ltr">

```bash
nano .env                                           # APP_DEBUG=false, APP_ENV=production
composer install --optimize-autoloader --no-dev
php artisan optimize
```

</div>

</details>

<details>
<summary><b>زمان‌بند (cron)</b></summary>

<div dir="ltr">

```bash
crontab -e
```

```bash
* * * * * cd /home/[user]/[project-root] && php artisan schedule:run >> /dev/null 2>&1
```

</div>

</details>

## برای توسعه‌دهندگان

| دستور | کاربرد |
| --- | --- |
| `php artisan make:xcontroller User` | ساخت کنترلر با CRUD نیمه‌خودکار و ثبت گزارش فعالیت برای یک مدل |
| `php artisan make:part PartName segment` | ساخت یک بخش قالب (`segment`: `group`، `category`، `preloader`…) |
| `php artisan client` | بسته‌بندی SCSS و JS بخش‌های قالبی که فروشگاه استفاده می‌کند |
| `php artisan build` | اجرای امن build فرانت‌اند |

هر بخش قالب پوشه‌ی خودش را دارد:

| فایل | کاربرد |
| --- | --- |
| `PartName.php` | رویدادهای `onAdd`، `onRemove` و `onMount` |
| `PartName.blade.php` | ساختار HTML |
| `PartName.scss` | استایل |
| `PartName.js` | رفتار |
| `screenshot.png` | پیش‌نمایش در قالب‌ساز |

زبان طراحی، توکن‌ها و قواعد پنل مدیریت در
[`resources/sass/panel/DESIGN_RULES.md`](resources/sass/panel/DESIGN_RULES.md) نوشته شده است.

<details>
<summary><b>افزودن تصاویر نمونه</b></summary>

<div dir="ltr">

```bash
php artisan seeding:prepare                 # download and prepare sample images
php artisan seeding:image Product digital   # one model: Group, Category, Post, Product or Slider
php artisan seeding:all digital             # every model
```

</div>

تصاویر از `database/seeders/images/<directory>` خوانده می‌شوند. پوشه‌های آماده: `bag`، `clothe`، `digital`،
`sport`، `posts` و `makeup`. برای استفاده از تصاویر خودتان، پوشه‌ی جدیدی کنار این‌ها بسازید.

</details>

## انتقال از وردپرس و ووکامرس

<details>
<summary><b>نمایش مراحل</b></summary>

۱. Avandora را مثل بالا نصب کنید (بهتر است برای انتقال روی سیستم خودتان باشد).

۲. افزونه‌ی xshift را از پوشه‌ی `thirdparty` روی سایت وردپرسی نصب کنید.

۳. این دستورها را در پوشه‌ی Avandora، با نشانی سایت وردپرسی خودتان اجرا کنید:

<div dir="ltr">

```bash
php artisan xshift group http://wp.test/
php artisan xshift post http://wp.test/
php artisan xshift category http://wp.test/
php artisan xshift product http://wp.test/
```

</div>

اگر برای انتقال، دیتابیس باید خالی باشد، ابتدا آن را پاک کنید:

<div dir="ltr">

```bash
php artisan xshift clear
```

</div>

> [!WARNING]
> دستور `xshift clear` همه‌ی محتوا و اطلاعات محصولات نصب فعلی را پاک (truncate) می‌کند.

انتقال، بسته به حجم محتوا و تعداد تصاویر سایت قبلی، از یک دقیقه تا چند ساعت طول می‌کشد.

</details>

## نسخه‌های قبلی

xShop v1 همچنان در [4xmen/avandora.v1](https://github.com/4xmen/avandora.v1) در دسترس است.

## مجوز

Avandora نرم‌افزاری متن‌باز با مجوز [GPL-3.0](LICENSE) است. آیکون‌های پنل از
[Hugeicons Free](https://hugeicons.com) (MIT) هستند.

<p align="center">ساخته‌شده با ❤️ توسط <a href="https://github.com/4xmen">4xmen</a></p>

</div>
