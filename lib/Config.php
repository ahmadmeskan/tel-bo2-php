<?php
/**
 * Config — تأمین‌کننده مرکزی پیکربندی (اصلاح موضوع ۲)
 *
 * هیچ رازی (توکن/کلید) در سورس هاردکد نمی‌شود؛ مقدارها از این دو منبع می‌آیند:
 *   ۱) متغیرهای محیطی — مناسب Codespace و سرور مجازی
 *   ۲) فایل config.php در ریشه پروژه (از config.example.php ساخته می‌شود؛ در .gitignore است)
 *
 * اولویت مقدار: متغیر محیطی ← config.php ← پیش‌فرض
 */
final class Config
{
    /** @var array|null داده‌های بارگذاری‌شده از config.php */
    private static $data = null;

    /** @var array نگاشت کلید پیکربندی به نام متغیر محیطی */
    private static $envMap = [
        'bot_token'            => 'BOT_TOKEN',
        'webhook_secret'       => 'WEBHOOK_SECRET',
        'app_secret'           => 'APP_SECRET',
        'bot_username'         => 'BOT_USERNAME',
        'base_url'             => 'BASE_URL',
        'membership_bot_token' => 'MEMBERSHIP_BOT_TOKEN',
        'channel'              => 'CHANNEL',
        'channel1'             => 'CHANNEL1',
        'channel2'             => 'CHANNEL2',
        'admin_ids'            => 'ADMIN_IDS',
        'log_chat_id'          => 'LOG_CHAT_ID',
        'ip_guard'             => 'IP_GUARD',
    ];

    /** بارگذاری یک‌باره config.php */
    public static function load(): void
    {
        if (self::$data !== null) {
            return;
        }
        $file = __DIR__ . '/../config.php';
        $loaded = [];
        if (is_file($file)) {
            $loaded = include $file;
        }
        self::$data = is_array($loaded) ? $loaded : [];
    }

    /**
     * دریافت مقدار با اولویت env ← فایل ← پیش‌فرض
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        self::load();
        if (isset(self::$envMap[$key])) {
            $env = getenv(self::$envMap[$key]);
            if ($env !== false && $env !== '') {
                if ($key === 'admin_ids') {
                    $ids = array_filter(array_map('trim', explode(',', (string)$env)), 'strlen');
                    return array_map('intval', $ids);
                }
                if ($key === 'log_chat_id') {
                    return (int)$env;
                }
                if ($key === 'ip_guard') {
                    return in_array(strtolower((string)$env), ['1', 'true', 'yes', 'on'], true);
                }
                return $env;
            }
        }
        if (array_key_exists($key, self::$data)) {
            return self::$data[$key];
        }
        return $default;
    }

    /**
     * مقداری که نبودنش خطای پیکربندی است.
     * @return mixed
     * @throws RuntimeException
     */
    public static function required(string $key)
    {
        $value = self::get($key);
        if ($value === null || $value === '' || $value === []) {
            throw new RuntimeException(
                'پیکربندی «' . $key . '» تنظیم نشده است؛ config.php را از config.example.php بسازید'
                . ' یا متغیر محیطی مربوطه را (مثلاً در Codespace Secrets) تنظیم کنید.'
            );
        }
        return $value;
    }

    /** فهرست شناسه‌های عددی مدیرها */
    public static function adminIds(): array
    {
        $ids = self::get('admin_ids', []);
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        return array_map('intval', $ids);
    }

    /** آدرس پایه بدون / انتهایی (روت سایت) */
    public static function baseUrl(): string
    {
        return rtrim((string)self::get('base_url', ''), '/');
    }

    /** راز وبهوک تلگرام (WEBHOOK_SECRET) */
    public static function webhookSecret(): string
    {
        return (string)self::get('webhook_secret', '');
    }

    /** کلید امضای درون‌برنامه‌ای (APP_SECRET) */
    public static function appSecret(): string
    {
        return (string)self::get('app_secret', '');
    }
}
