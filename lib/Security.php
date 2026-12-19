<?php
/**
 * Security — لایه امنیتی مرکزی (اصلاح موضوع‌های ۳، ۴ و ۵)
 *
 *   ۱) verifyWebhookSecret() : راستی‌آزمایی هدر X-Telegram-Bot-Api-Secret-Token
 *      (جایگزین قفل IP که پشت پروکسی قابل‌اتکا نیست)
 *   ۲) sign()/verifySignature() : امضای HMAC-SHA256 با APP_SECRET برای
 *      فراخوانی‌های درون‌سروری اندپوینت‌های حساس (*Api.php)
 *   ۳) derivedWebhookSecret() : راز وبهوک اختصاصی هر ربات ساخته‌شده، مشتق از APP_SECRET
 *   ۴) riskScore()/assess() : امتیاز ریسک + پاسخ تدریجی به‌جای «بن خودکار کاراکترها»
 */
final class Security
{
    /* ─────────── راستی‌آزمایی وبهوک تلگرام (موضوع ۴) ─────────── */

    /**
     * مقایسه امن (constant-time) هدر secret token با مقدار انتظاری.
     * تلگرام این هدر را پس از setWebhook با secret_token برای هر درخواست می‌فرستد.
     */
    public static function verifyWebhookSecret(string $expected): bool
    {
        if ($expected === '') {
            return false;
        }
        $received = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
        if (!is_string($received) || $received === '') {
            return false;
        }
        return hash_equals($expected, $received);
    }

    /* ─────────── امضای HMAC با APP_SECRET (موضوع ۳) ─────────── */

    /** محاسبه امضای HMAC-SHA256 روی داده با کلید داده‌شده */
    public static function sign(string $payload, string $appSecret): string
    {
        return hash_hmac('sha256', $payload, $appSecret);
    }

    /** راستی‌آزمایی امضا (constant-time) */
    public static function verifySignature(string $payload, string $signature, string $appSecret): bool
    {
        if ($appSecret === '' || $signature === '') {
            return false;
        }
        return hash_equals(self::sign($payload, $appSecret), $signature);
    }

    /**
     * راز وبهوک اختصاصی ربات ساخته‌شده (موضوع ۱/۲).
     * از APP_SECRET به‌صورت قطعی مشتق می‌شود تا بدون ذخیره‌سازی راز جدید،
     * هر ربات سازنده‌شده بتواند secret_token خود را راستی‌آزمایی کند.
     * خروجی ۳۲ کاراکتر hex — سازگار با محدودیت تلگرام (A-Za-z0-9_-).
     */
    public static function derivedWebhookSecret(string $botUsername, string $appSecret): string
    {
        return substr(hash_hmac('sha256', 'webhook:' . strtolower(trim($botUsername)), $appSecret), 0, 32);
    }

    /* ─────────── امتیاز ریسک (موضوع ۵) ─────────── */

    /**
     * امتیاز ۰..۱۰۰ + دلایل؛ جایگزین «بن خودکار روی کاراکترها».
     * کاراکترهای مثل «' " { } $ = ,» فقط بخشی از امتیازند و به‌تنهایی بن نمی‌سازند.
     */
    public static function riskScore(?string $text): array
    {
        if (!is_string($text) || $text === '') {
            return ['score' => 0, 'reasons' => []];
        }
        $score = 0;
        $reasons = [];

        // ۱) کاراکترهای مشکوک — سهم محدود (حداکثر ۱۸ امتیاز)
        $suspicious = ["'", '"', '{', '}', '$', '=', ','];
        $hits = 0;
        foreach ($suspicious as $c) {
            $hits += substr_count($text, $c);
        }
        if ($hits > 0) {
            $pts = min(18, $hits * 2);
            $score += $pts;
            $reasons[] = "کاراکترهای خاص: {$hits} مورد (+{$pts})";
        }

        // ۲) الگوهای خطر شناخته‌شده — هر مورد ۲۲ امتیاز
        $dangerPatterns = [
            '/(?<![A-Za-z_])eval\s*\(/i'                        => 'فراخوانی eval',
            '/(?<![A-Za-z_])exec\s*\(|shell_exec|passthru|proc_open|popen\s*\(/i' => 'فراخوانی فرمان سیستم',
            '/base64_decode\s*\(/i'                             => 'base64_decode',
            '/\bsystem\s*\(/i'                                  => 'system()',
            '/\<\?php|php:\/\//i'                               => 'کد/اسکیم PHP',
            '/(?<![A-Za-z_])(include|require)(_once)?\s*\(/i'   => 'درج فایل',
            '/\$\{[A-Za-z_]/'                                   => 'متغیر CURLY (تزریق نام متغیر)',
            '/(union\s+select|drop\s+table|insert\s+into)/i'    => 'الگوی SQL',
            '/file_get_contents\s*\(\s*[\'"]https?:\/\//i'      => 'فراخوانی URL خارجی',
            '/(curl_exec|fsockopen|stream_socket_client)/i'      => 'سوکت/curl',
        ];
        foreach ($dangerPatterns as $rx => $label) {
            if (preg_match($rx, $text)) {
                $score += 25;
                $reasons[] = $label . ' (+22)';
            }
        }

        // ۳) نشانه‌های فرعی
        $len = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
        if ($len > 4000) {
            $score += 8;
            $reasons[] = 'متن غیرعادی بلند (+8)';
        }
        if (preg_match('/(.)\1{80,}/u', $text) === 1) {
            $score += 10;
            $reasons[] = 'تکرار شدید یک کاراکتر (+10)';
        }

        return ['score' => min(100, $score), 'reasons' => $reasons];
    }

    /**
     * ارزیابی تدریجی کاربر با تاریخچه تخلف در data/risk.json:
     *   action = allow | watch | warn | warn_strong | block
     * سه تخلف پرریسک در ۲۴ ساعت → block (افزودن به blocklist).
     *
     * @param int    $userId شناسه کاربر
     * @param string $text   متن پیام
     * @param string $dataDir مسیر پوشه data
     */
    public static function assess(int $userId, ?string $text, string $dataDir): array
    {
        $r = self::riskScore($text);
        $file = rtrim($dataDir, '/') . '/risk.json';
        $state = [];
        if (is_file($file)) {
            $state = json_decode((string)file_get_contents($file), true);
            if (!is_array($state)) {
                $state = [];
            }
        }
        $now = time();
        $entry = isset($state[$userId]) && is_array($state[$userId]) ? $state[$userId] : null;
        $strikes = 0;
        if ($entry !== null && ($now - (int)($entry['ts'] ?? 0)) <= 86400) {
            $strikes = (int)($entry['strikes'] ?? 0);
        }
        // پاکسازی مدخل‌های قدیمی‌تر از ۷ روز
        foreach ($state as $uid => $e) {
            if (!is_array($e) || $now - (int)($e['ts'] ?? 0) > 604800) {
                unset($state[$uid]);
            }
        }

        $action = 'allow';
        if ($r['score'] >= 75) {
            $strikes++;
            if ($strikes >= 3) {
                $action = 'block';
            } elseif ($strikes === 2) {
                $action = 'warn_strong';
            } else {
                $action = 'warn';
            }
        } elseif ($r['score'] >= 40) {
            $action = 'watch';
        }

        $state[$userId] = ['strikes' => $strikes, 'ts' => $now, 'score' => $r['score']];
        @file_put_contents($file, json_encode($state, JSON_UNESCAPED_UNICODE), LOCK_EX);

        return [
            'action'  => $action,
            'score'   => $r['score'],
            'reasons' => $r['reasons'],
            'strikes' => $strikes,
        ];
    }
}
