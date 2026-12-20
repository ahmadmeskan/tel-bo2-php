<?php
/**
 * قالب «antispam» — ربات ضداسپم امن (نسخه ۱.۰.۰)
 * --------------------------------------------------------
 * این فایل یک قالب رجیستری است. هنگام ساخت ربات، چهار جایگاه زیر
 * توسط رباتساز با مقادیر واقعی جایگزین می‌شوند:
 *   توکن ربات، شناسه عددی مالک، کانال اجباری (اختیاری)، راز وبهوک.
 * تغییر دستی این فایل بدون به‌روزرسانی هش در manifest.json
 * باعث شکست اعتبارسنجی رجیستری می‌شود.
 */

$BOT_TOKEN      = '[*[9090359329:AAGyJxo-LsS_ggYNwKGAp9-8kmM8yYKdcT0]*]';
$BOT_ADMIN      = (int)'[*[7556656227]*]';
$FORCE_CHANNEL  = '[*[CHENNEL]*]';
$WEBHOOK_SECRET = '[*[WEBHOOKSECRET]*]';

/* ۱) راستی‌آزمایی Secret Token وبهوک — درخواست جعلی رد می‌شود */
if (is_string($WEBHOOK_SECRET) && $WEBHOOK_SECRET !== '' && $WEBHOOK_SECRET[0] !== '[') {
    $hdr = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
    if (!is_string($hdr) || $hdr === '' || !hash_equals($WEBHOOK_SECRET, $hdr)) {
        http_response_code(403);
        exit;
    }
}

/* ۲) کلاینت تلگرام با تفکیک خطا */
function tg(string $method, array $params = []): array
{
    $ch = @curl_init('https://api.telegram.org/bot' . $GLOBALS['BOT_TOKEN'] . '/' . $method);
    if ($ch === false) {
        return ['ok' => false, 'error' => 'curl-init'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST          => true,
        CURLOPT_POSTFIELDS   => $params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT       => 20,
    ]);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    curl_close($ch);
    if ($body === false || $errno !== 0) {
        return ['ok' => false, 'error' => 'network'];
    }
    $d = json_decode((string)$body, true);
    if (!is_array($d)) {
        return ['ok' => false, 'error' => 'bad-json'];
    }
    if (empty($d['ok'])) {
        return ['ok' => false, 'error' => (string)($d['description'] ?? 'api-error')];
    }
    return ['ok' => true, 'result' => isset($d['result']) ? $d['result'] : []];
}

/* ۳) امتیاز ریسک — به‌جای بن خودکار روی کاراکترها */
function risk_score(string $text): int
{
    $score = 0;
    $special = substr_count($text, "'") + substr_count($text, '"')
             + substr_count($text, '{') + substr_count($text, '}')
             + substr_count($text, '$') + substr_count($text, '=')
             + substr_count($text, ',');
    if ($special > 0) {
        $score += min(18, $special * 2);
    }
    $danger = [
        '/(?<![A-Za-z_])eval\s*\(/i',
        '/base64_decode\s*\(/i',
        '/\<\?php/i',
        '/(?<![A-Za-z_])(system|shell_exec|passthru|proc_open|popen)\s*\(/i',
        '/\$\{[A-Za-z_]/',
        '/(union\s+select|drop\s+table)/i',
    ];
    foreach ($danger as $rx) {
        if (preg_match($rx, $text)) {
            $score += 25;
        }
    }
    $len = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    if ($len > 3000) {
        $score += 8;
    }
    return min(100, $score);
}

/* ۴) دریافت و اعتبارسنجی آپدیت */
$update = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($update)) {
    echo 'ok';
    exit;
}
$cbq = isset($update['callback_query']) && is_array($update['callback_query'])
    ? $update['callback_query'] : null;
if ($cbq !== null) {
    tg('answerCallbackQuery', ['callback_query_id' => $cbq['id']]);
    echo 'ok';
    exit;
}
$message = isset($update['message']) && is_array($update['message'])
    ? $update['message'] : (isset($update['edited_message']) && is_array($update['edited_message'])
        ? $update['edited_message'] : null);
if ($message === null) {
    echo 'ok';
    exit;
}

$chat_id = (int)($message['chat']['id'] ?? 0);
$from_id = (int)($message['from']['id'] ?? 0);
$msg_id  = (int)($message['message_id'] ?? 0);
$text    = trim((string)($message['text'] ?? ''));
$is_group = $chat_id < 0;

/* ۵) دستورها */
if ($text === '/start' || $text === '/help') {
    $me = tg('getMe');
    $name = $me['ok'] && isset($me['result']['first_name']) ? $me['result']['first_name'] : 'ربات';
    tg('sendMessage', [
        'chat_id' => $chat_id,
        'text'    => "سلام! من «{$name}» هستم؛ ربات ضداسپم امن‌شده.\n"
            . "در گروه‌ها پیام‌های پرریسک را با امتیاز ریسک ارزیابی می‌کنم — بدون بن ناعادلانه.\n"
            . ($is_group ? '' : "دستورها: /help — /panel (فقط مالک)"),
    ]);
    echo 'ok';
    exit;
}
if ($text === '/panel' && $from_id === $BOT_ADMIN && $BOT_ADMIN !== 0) {
    tg('sendMessage', [
        'chat_id' => $chat_id,
        'text'    => "📊 تنظیمات ربات شما\nوضعیت ریسک: فعال (پاسخ تدریجی)\nنسخه قالب: 1.0.0",
    ]);
    echo 'ok';
    exit;
}

/* ۶) عضویت اجباری (فقط اگر کانال تنظیم شده باشد) */
if ($FORCE_CHANNEL !== '' && $FORCE_CHANNEL[0] !== '[' && !$is_group) {
    $m = tg('getChatMember', ['chat_id' => $FORCE_CHANNEL, 'user_id' => $from_id]);
    if ($m['ok'] && !in_array((string)($m['result']['status'] ?? ''), ['member', 'administrator', 'creator'], true)) {
        tg('sendMessage', [
            'chat_id' => $chat_id,
            'text'    => "برای استفاده از ربات ابتدا در {$FORCE_CHANNEL} عضو شوید.",
        ]);
        echo 'ok';
        exit;
    }
}

/* ۷) ارزیابی ریسک در گروه‌ها — پاسخ تدریجی */
if ($is_group && $text !== '') {
    $score = risk_score($text);
    if ($score >= 75) {
        tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $msg_id]);
        $file = __DIR__ . '/risk.json';
        $state = is_file($file) ? json_decode((string)file_get_contents($file), true) : [];
        if (!is_array($state)) {
            $state = [];
        }
        $e = isset($state[$from_id]) && is_array($state[$from_id]) ? $state[$from_id] : ['strikes' => 0, 'ts' => 0];
        if (time() - (int)$e['ts'] > 86400) {
            $e['strikes'] = 0;
        }
        $e['strikes'] = ((int)$e['strikes']) + 1;
        $e['ts'] = time();
        $state[$from_id] = $e;
        @file_put_contents($file, json_encode($state, JSON_UNESCAPED_UNICODE), LOCK_EX);
        if ((int)$e['strikes'] >= 3) {
            tg('restrictChatMember', [
                'chat_id'    => $chat_id,
                'user_id'   => $from_id,
                'permissions' => json_encode(['can_send_messages' => false]),
                'until_date' => time() + 600,
            ]);
            tg('sendMessage', [
                'chat_id' => $chat_id,
                'text'    => '⛔️ کاربر پس از تکرار پیام پرریسک، ۱۰ دقیقه محدود شد (بدون بن دائمی).',
            ]);
        } else {
            tg('sendMessage', [
                'chat_id' => $chat_id,
                'text'    => '⚠️ پیام شما امتیاز ریسک بالایی داشت و حذف شد؛ تکرار آن محدودیت موقت در پی دارد.',
            ]);
        }
    }
}
echo 'ok';
