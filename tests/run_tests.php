<?php
/**
 * مجموعه تست tel-bo2-php — اجرا از خط فرمان:
 *   php tests/run_tests.php
 *
 * این تست‌ها آفلاین‌اند (بدون فراخوانی شبکه) و خروجی واقعی چاپ می‌شود؛
 * هیچ نتیجه‌ای جعل نمی‌شود. کد خروج غیرصفر یعنی حداقل یک شکست.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);
require $root . '/lib/Config.php';
require $root . '/lib/Security.php';
require $root . '/lib/Telegram.php';
require $root . '/lib/Membership.php';
require $root . '/lib/TemplateRegistry.php';
require $root . '/lib/InternalApi.php';

$GLOBALS['t'] = ['pass' => 0, 'fail' => 0, 'failed' => []];
function t(string $name, bool $cond): void
{
    $GLOBALS['t'][$cond ? 'pass' : 'fail']++;
    echo ($cond ? '  ✅ ' : '  ❌ ') . $name . "\n";
    if (!$cond) {
        $GLOBALS['t']['failed'][] = $name;
    }
}

echo "═══ تست‌های امنیتی tel-bo2-php ═══\n\n";

/* ۱ — هسته‌های جدید موجودند */
t('بارگذاری کلاس‌های هسته (Config/Security/Telegram/Membership/TemplateRegistry/InternalApi)',
    class_exists('Config') && class_exists('Security') && class_exists('Telegram')
    && class_exists('Membership') && class_exists('TemplateRegistry') && class_exists('InternalApi'));

/* ۲ — نمونه پیکربندی کامل است */
$example = include $root . '/config.example.php';
t('کلیدهای نمونه پیکربندی (bot_token/webhook_secret/app_secret/admin_ids/base_url/membership_bot_token)',
    is_array($example)
    && isset($example['bot_token'], $example['webhook_secret'], $example['app_secret'],
            $example['admin_ids'], $example['base_url'], $example['membership_bot_token']));

/* ۳ — راستی‌آزمایی Secret Token وبهوک */
$hdrTest = function (string $secret, string $hdr): bool {
    $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] = $hdr;
    return Security::verifyWebhookSecret($secret);
};
t('پذیرش Secret Token درست', $hdrTest('abc123', 'abc123') === true);
t('رد Secret Token نادرست', $hdrTest('abc123', 'abc124') === false);
t('رد هدر خالی', $hdrTest('abc123', '') === false);
t('رد راز تنظیم‌نشده', $hdrTest('', 'x') === false);
unset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']);

/* ۴ — HMAC برای فراخوانی درون‌سروری */
$payload = 'id=111&type=create&token=55:AAx';
$sig = Security::sign($payload, 'APP_SEC');
t('امضای HMAC پایدار است', Security::verifySignature($payload, $sig, 'APP_SEC') === true);
t('رد امضای دستکاری‌شده', Security::verifySignature($payload . '!', $sig, 'APP_SEC') === false);
t('رد کلید اشتباه', Security::verifySignature($payload, $sig, 'OTHER') === false);
t('رد راز خالی', Security::verifySignature($payload, '', '') === false);
t('راز مشتق ربات فرمت hex-32', preg_match('/^[a-f0-9]{32}$/', Security::derivedWebhookSecret('Demo_Bot', 'APP_SEC')) === 1);

/* ۵ — امتیاز ریسک (جایگزین بن کاراکتری) */
t('متن عادی فارسی کم‌ریسک است', Security::riskScore('سلام؟ خوبی دوست من')['score'] < 40);
t('کاراکترهای خاص به‌تنهایی بن نمی‌سازند (امتیاز < 75)',
    Security::riskScore("a'b\"c{d}e\$f=g,h")['score'] < 75);
t('الگوی حمله پرریسک است (امتیاز >= 75)',
    Security::riskScore('eval(base64_decode($x)) و system()')['score'] >= 75);

/* ۶ — رجیستری قالب */
$v = TemplateRegistry::validate('antispam');
t('اعتبارسنجی قالب antispam (منیفست + هش‌ها)', $v['ok']);
if (!$v['ok']) {
    echo '      دلایل: ' . implode(' | ', $v['errors']) . "\n";
}
t('رد قالب ناموجود', TemplateRegistry::templateFile('nonexistent', 'index.php') === null);
t('رد فایل اعلام‌نشده در منیفست', TemplateRegistry::templateFile('antispam', 'hacker.php') === null);

/* ۷ — ساخت ربات از قالب (placeholderها از منیفست خوانده می‌شوند) */
$mfAll = TemplateRegistry::available();
$mf = isset($mfAll['antispam']) ? $mfAll['antispam'] : null;
$phs = is_array($mf) && isset($mf['placeholders']) ? $mf['placeholders'] : [];
t('منیفست antispam چهار جایگاه دارد', count($phs) === 4);
$vals = ['123456:AA-tt', '111222333', '@testchannel', 'deadbeefdeadbeefdeadbeefdeadbeef'];
$reps = [];
foreach ($phs as $i => $p) {
    $reps[$p] = $vals[$i] ?? 'x';
}
$built = $phs !== [] ? TemplateRegistry::build('antispam', $reps) : null;
t('ساخت ربات از قالب موفق است', is_string($built));
t('هیچ جایگاه جایگزین‌نشده در خروجی نیست', is_string($built) && strpos($built, '[*[') === false);
t('توکن در ربات ساخته‌شده جایگزین شده است', is_string($built)
    && strpos($built, '123456:AA-tt') !== false);

/* ۸ — هیچ توکن واقعی در سورس نیست (قانون غیرقابل‌مذاکره) */
$leaks = [];
foreach (array_merge(glob($root . '/*.php'), glob($root . '/BotsSource/templates/*/*.php'),
                     glob($root . '/lib/*.php'), glob($root . '/tools/*.php'), glob($root . '/tests/*.php')) as $f) {
    if (@preg_match('/\d{8,12}:AA[A-Za-z0-9_-]{30,}/', (string)file_get_contents($f))) {
        $leaks[] = basename($f);
    }
}
t('هیچ توکن واقعی تلگرام در سورس نیست', $leaks === []);

/* ۹ — بلوک مخرب dlserv حذف شده */
$dl = [];
foreach (glob($root . '/*.php') as $f) {
    if (strpos((string)file_get_contents($f), 'dlserv') !== false) {
        $dl[] = basename($f);
    }
}
t('بلوک مخرب dlserv از همه فایل‌ها حذف شده', $dl === []);

/* ۱۰ — آدرس هاردکد حذف شده */
$wa = [];
foreach (glob($root . '/*.php') as $f) {
    if (strpos((string)file_get_contents($f), 'Crystal.megaranhost.ir') !== false) {
        $wa[] = basename($f);
    }
}
t('آدرس هاردکد Crystal.megaranhost.ir از همه فایل‌ها حذف شده', $wa === []);

/* ۱۱ — محافظت‌های مخزن */
$gi = (string)file_get_contents($root . '/.gitignore');
t('config.php در .gitignore است', strpos($gi, 'config.php') !== false);
t('پوشه data/ در .gitignore است', strpos($gi, 'data/*') !== false);
t('فایل data/.htaccess مسیر data را از وب می‌بندد',
    strpos((string)file_get_contents($root . '/data/.htaccess'), 'Require all denied') !== false);

/* ─── جمع‌بندی ─── */
echo "\n══════════════════════════════\n";
printf("نتیجه: %d موفق / %d شکست\n", $GLOBALS['t']['pass'], $GLOBALS['t']['fail']);
if ($GLOBALS['t']['fail'] > 0) {
    echo "شکست‌ها: " . implode(' ، ', $GLOBALS['t']['failed']) . "\n";
    exit(1);
}
echo "همه تست‌ها موفق بودند ✅\n";
exit(0);
