<?php
/**
 * webhook-setup — ثبت وبهوک با Secret Token (برای README-FA.md)
 *
 * اجرا فقط از خط فرمان:
 *   php tools/webhook-setup.php [base_url]
 *   php tools/webhook-setup.php --info
 *
 * پیش‌نیاز: BOT_TOKEN و WEBHOOK_SECRET و BASE_URL (config.php یا متغیر محیطی)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);
require $root . '/lib/Config.php';
require $root . '/lib/Telegram.php';

$base = null;
$info = false;
foreach (array_slice($GLOBALS['argv'] ?? [], 1) as $arg) {
    if ($arg === '--info') {
        $info = true;
    } elseif ($base === null && $arg !== '' && $arg[0] !== '-') {
        $base = $arg;
    }
}
if ($base === null) {
    $base = Config::baseUrl();
}

$token  = (string)Config::get('bot_token');
$secret = Config::webhookSecret();

echo "── ثبت وبهوک tel-bo2-php ──\n";
$mask = function (string $v): string {
    return $v === '' ? '❌ تنظیم نشده' : '✅ ' . substr($v, 0, 6) . str_repeat('•', max(0, strlen($v) - 6));
};
printf("%-22s %s\n", 'BOT_TOKEN:', $mask($token));
printf("%-22s %s\n", 'WEBHOOK_SECRET:', $mask($secret));
printf("%-22s %s\n", 'BASE_URL:', $base === '' ? '❌ تنظیم نشده' : '✅ ' . $base);

if ($info) {
    echo "\n— getWebhookInfo:\n";
    $r = Telegram::webhookInfo($token);
    if ($r['ok']) {
        echo '  url: ' . ($r['result']['url'] ?? '-') . "\n";
        echo '  pending_updates: ' . ($r['result']['pending_update_count'] ?? 0) . "\n";
        echo '  last_error: ' . ($r['result']['last_error_message'] ?? '—') . "\n";
        exit(0);
    }
    echo '  ❌ ' . $r['error'] . "\n";
    exit(1);
}

if ($token === '' || $secret === '' || $base === '') {
    fwrite(STDERR, "\nپیش‌نیازها کامل نیستند. سه مقدار BOT_TOKEN / WEBHOOK_SECRET / BASE_URL را تنظیم کنید\n"
        . "(config.php یا متغیرهای محیطی یا Codespace Secrets).\n");
    exit(1);
}

$url = rtrim($base, '/') . '/index.php';
echo "\nدر حال ثبت وبهوک:\n  url: {$url}\n  secret_token: ***\n\n";
$r = Telegram::setWebhook($token, $url, $secret);

if ($r['ok']) {
    echo "✅ وبهوک با Secret Token ثبت شد.\n\n";
    $i = Telegram::webhookInfo($token);
    if ($i['ok']) {
        echo '  url فعلی: ' . ($i['result']['url'] ?? '-') . "\n";
        echo '  به‌روزرسانی‌های در انتظار: ' . ($i['result']['pending_update_count'] ?? 0) . "\n";
    }
    echo "\nراهنمای تست: در تلگرام به ربات /start بفرستید؛ پاسخ باید بیاید.\n";
    exit(0);
}

echo '❌ خطای ثبت: ' . $r['error'] . "\n";
exit(1);
