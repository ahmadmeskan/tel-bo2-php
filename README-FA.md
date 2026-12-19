# ربات‌ساز تلگرام — نسخه امن‌شده (tel-bo2-php)

سورس «رباتساز گلدکس» پس از بازطراحی امنیتی کامل. این نسخه پنج آسیب‌پذیری اصلی
نسخه قبلی را ریشه‌ای اصلاح کرده است؛ خلاصه تغییرات در
[docs/SECURITY-REPORT-FA.md](docs/SECURITY-REPORT-FA.md).

## چه چیزهایی اصلاح شد؟

| موضوع | قبل | بعد |
|---|---|---|
| توکن‌های هاردکد | دو توکن واقعی داخل `index.php` و `BotSazApi.php` | همه رازها از `config.php` یا متغیرهای محیطی |
| پوشه `BotsSource/` | وجود نداشت؛ ساخت ربات شکست می‌خورد | رجیستری قالب با منیفست + اعتبارسنجی هش + قالب آماده `antispam` |
| عملیات مخرب `dlserv` | حذف کامل سایت با یک درخواست بی‌احراز هویت | حذف شد؛ همه اندپوینت‌های `*Api.php` با امضای HMAC |
| قفل IP تلگرام | تکیه روی `REMOTE_ADDR` و die با متن `@MAHDIPHP` | راستی‌آزمایی **Secret Token وبهوک** + IP اختیاری |
| بن خودکار روی `' " { } $ = ,` | بلاک فوری کاربر با یک کاراکتر | **امتیاز ریسک ۰–۱۰۰** + پاسخ تدریجی |
| ثبت وبهوک ربات‌های ساخته‌شده | بدون secret_token | secret_token مشتق از `APP_SECRET` |
| خطاهای cURL | `var_dump` برای کاربر | لاگ سرور |

## پیش‌نیازها

- PHP ≥ 7.4 با افزونه‌های `curl`، `mbstring` (نسخه ۸.۲ توصیه می‌شود)
- Apache یا Nginx با HTTPS (برای سرور شخصی) — یا **GitHub Codespace**
- دامنه‌ای که از سمت سرور بتواند به `api.telegram.org` وصل شود

## پیکربندی سه متغیر اصلی: BOT_TOKEN / WEBHOOK_SECRET / APP_SECRET

سه مقدار زیر حیات سیستم‌اند و **هرگز در سورس کامیت نمی‌شوند**:

| متغیر | نقش | نحوه ساخت |
|---|---|---|
| `BOT_TOKEN` | توکن ربات اصلی از [@BotFather](https://t.me/BotFather) | از BotFather بگیرید (`/newbot`) |
| `WEBHOOK_SECRET` | هدری که تلگرام با هر درخواست وبهوک می‌فرستد؛ `index.php` با `hash_equals` راستی‌آزمایی می‌کند | `openssl rand -hex 32` |
| `APP_SECRET` | کلید HMAC فراخوانی‌های درون‌سروری `*Api.php` و مشتق‌سازی secret_token ربات‌های ساخته‌شده | `openssl rand -hex 32` |

> محدودیت تلگرام برای secret_token: ۱ تا ۲۵۶ کاراکتر فقط از `A-Za-z0-9_-`.
> خروجی `openssl rand -hex 32` (۶۴ کاراکتر hex) کاملاً سازگار است.

### روش ۱ — فایل config.php (سرور شخصی)

```bash
cp config.example.php config.php
nano config.php        # مقدارها را پر کنید
```

`config.php` در `.gitignore` است و هرگز کامیت نمی‌شود.

### روش ۲ — متغیرهای محیطی

هر مقدار فایل را می‌توان با متغیر محیطی هم داد (اولویت: env مقدم بر فایل):

```bash
export BOT_TOKEN="123456:AA..."
export WEBHOOK_SECRET="$(openssl rand -hex 32)"
export APP_SECRET="$(openssl rand -hex 32)"
```

### روش ۳ — Codespace Secrets (پیشنهادی برای GitHub Codespaces)

در کداسپیس: **Settings → Secrets and variables → Codespace → New secret**
سه راز `BOT_TOKEN` و `WEBHOOK_SECRET` و `APP_SECRET` را تعریف کنید؛ به‌صورت
متغیر محیطی تزریق می‌شوند و حتی در فایل‌سیستم کداسپیس هم ذخیره نمی‌شوند.
`ADMIN_IDS` را هم می‌توانید با کاما تعریف کنید (مثلاً `123456789,987654321`).

مقادیر دیگر که باید تنظیم شوند: `BASE_URL` (روت سایت)، `BOT_USERNAME`،
`ADMIN_IDS`، `MEMBERSHIP_BOT_TOKEN` (توکن رباتی که در کانال‌های اجباری عضو است
و عضویت را چک می‌کند)، `CHANNEL`/`CHANNEL1`/`CHANNEL2`.

## ثبت وبهوک با Secret Token

پس از بالا آمدن سرور، وبهوک را **همیشه با secret_token** ثبت کنید:

```bash
php tools/webhook-setup.php https://bot.example.com
```

معادل دستی (curl):

```bash
curl "https://api.telegram.org/bot<TOKEN>/setWebhook" \
     -d "url=https://bot.example.com/index.php" \
     -d "secret_token=<WEBHOOK_SECRET>" \
     -d 'allowed_updates=["message","callback_query","edited_message"]'
```

بررسی وضعیت:

```bash
php tools/webhook-setup.php --info
# یا:
curl "https://api.telegram.org/bot<TOKEN>/getWebhookInfo"
```

> ⚠️ از این نسخه به بعد، هر درخواست `POST` به `index.php` بدون هدر صحیح
> `X-Telegram-Bot-Api-Secret-Token` با کد 403 رد می‌شود. پس اول
> `WEBHOOK_SECRET` را بسازید، بعد وبهوک را ثبت کنید.

## راه‌اندازی روی سرور اوبونتو (خلاصه)

```bash
sudo apt update && sudo apt install -y apache2 php php-curl php-mbstring certbot python3-certbot-apache
sudo a2enmod ssl rewrite && sudo systemctl restart apache2
# فایل‌ها را در /var/www/tel-bo2-php بگذارید؛ مالک www-data
sudo cp config.example.php /etc/tel-bo2-config.php   # خارج از webroot؛ در فایل Config.php مسیر را عوض کنید یا همان config.php محلی + .htaccess
```

نکته: `.htaccess` ریشه، دسترسی وب به `config.php`، `lib/`، `tools/`، `tests/`،
`docs/`، `BotsSource/templates/` و `data/` را می‌بندد. برای nginx این بلوک‌ها را
به کانفیگ اضافه کنید:

```nginx
location ~ ^/(data|lib|tools|tests|docs)/ { deny all; }
location = /config.php { deny all; }
```

## اجرا در GitHub Codespaces (قدم‌به‌قدم)

کداسپیس این ریپو (با devcontainer موجود) PHP 8.2 و پورت عمومی 8080 آماده دارد:

1. کداسپیس را از ریپو بسازید (یا در کداسپیس موجود: `git pull origin main`).
2. رازها را در Codespace Secrets تعریف کنید (بالا) یا:
   ```bash
   cp -n config.example.php config.php && nano config.php
   ```
3. سرور داخلی را اجرا کنید:
   ```bash
   php -S 0.0.0.0:8080
   ```
   (برای اجرای دائمی: `nohup php -S 0.0.0.0:8080 >/dev/null 2>&1 &` یا tmux)
4. در پنل **Ports** روی 8080 → راست‌کلیک → **Port Visibility → Public**.
   آدرس عمومی به شکل `https://NAME-8080.app.github.dev` است.
5. `BASE_URL` را برابر همان آدرس بگذارید و وبهوک را ثبت کنید:
   ```bash
   php tools/webhook-setup.php https://NAME-8080.app.github.dev
   ```
6. در تلگرام به ربات `/start` بدهید.

> نکته کداسپیس: آدرس عمومی با ساختن کداسپیسِ جدید عوض می‌شود؛ بعد از هر
> بازسازی، `base_url` را به‌روز و وبهوک را دوباره ثبت کنید. کداسپیس از
> شبکه GitHub خارج از ایران اجرا می‌شود، پس دسترسی به `api.telegram.org` آزاد است.

## رجیستری قالب‌ها (BotsSource)

- قالب‌ها در `BotsSource/templates/<id>/` با `manifest.json` (فیلدهای id، name،
  version، entry، placeholders و files با sha256) ثبت می‌شوند.
- فایل قالب فقط وقتی خوانده می‌شود که هش با منیفست بخورد و الگوی خطرناکی
  (eval/system/exec/... یا توکن واقعی) نداشته باشد.
- قالب پیش‌فرض: `antispam` (نسخه ۱.۰.۰) — ربات ضداسپم گروهی با secret-token
  و امتیاز ریسک.
- برای افزودن قالب جدید، دایرکتوری بسازید، منیفست با هش‌ها بنویسید
  (`sha256sum <file>`) و آن را کامیت کنید. قالب تأییدنشده هرگز ایمپورت نمی‌شود.

## تست‌ها

```bash
php tests/run_tests.php
```

۲۷ تست آفلاین: راستی‌آزمایی secret token، HMAC، امتیاز ریسک، اعتبارسنجی رجیستری،
ساخت ربات از قالب، نبودن توکن واقعی در سورس، حذف `dlserv`، حذف آدرس هاردکد.

## ساختار پروژه

```
├── index.php                  # وبهوک اصلی رباتساز (امن‌شده)
├── *Api.php (۱۵ فایل)         # اندپوینت‌های ساخت ربات (امضای HMAC اجباری)
├── config.example.php          # نمونه پیکربندی → به config.php کپی کنید
├── lib/                        # Config، Security، Telegram، Membership،
│                               # TemplateRegistry، InternalApi
├── BotsSource/templates/        # رجیستری قالب‌ها (+ قالب antispam)
├── tools/webhook-setup.php     # ثبت وبهوک با secret token
├── tests/run_tests.php         # مجموعه تست
├── docs/                       # گزارش امنیتی کامل
└── data/                       # وضعیت کاربران (از وب بسته شده)
```

## عیب‌یابی

| نشانه | علت/راه‌حل |
|---|---|
| وبهوک 403 می‌زند | `WEBHOOK_SECRET` تنظیم نیست یا وبهوک با secret_token ثبت نشده — `php tools/webhook-setup.php` را اجرا کنید |
| `*Api.php` پاسخ forbidden | `APP_SECRET` خالی است یا فراخوانی از بیرون سرور انجام شده |
| `template-unavailable:...` | قالب مربوطه در `BotsSource/templates` ثبت نشده است |
| ربات عضویت را چک نمی‌کند | `MEMBERSHIP_BOT_TOKEN` تنظیم نشده یا ربات در کانال‌ها عضو نیست |
| پیام‌های عادی بن می‌شوند | نباید شوند؛ امتیاز ریسک فقط با الگوهای خطر بالا فعال می‌شود (۷۵+) |
