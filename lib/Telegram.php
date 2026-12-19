<?php
/**
 * Telegram — کلاینت مرکزی Bot API با تفکیک روشن خطاها (اصلاح موضوع ۲).
 * خطا هرگز به‌صورت var_dump به کاربر نشت نمی‌کند؛ همیشه آرایه ساخت‌یافته برمی‌گردد:
 *   ['ok' => bool, 'result' => mixed|null, 'error' => string|null]
 */
final class Telegram
{
    /** فراخوانی عمومی متد Bot API */
    public static function api(string $token, string $method, array $params = []): array
    {
        $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'result' => null, 'error' => 'curl-init'];
        }
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS      => $params,
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_CONNECTTIMEOUT  => 10,
            CURLOPT_TIMEOUT         => 20,
            CURLOPT_SSL_VERIFYPEER  => true,
        ]);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $errmsg = curl_error($ch);
        curl_close($ch);
        if ($body === false || $errno !== 0) {
            return ['ok' => false, 'result' => null, 'error' => 'network:' . $errno . ' ' . $errmsg];
        }
        $d = json_decode((string)$body, true);
        if (!is_array($d)) {
            return ['ok' => false, 'result' => null, 'error' => 'bad-json'];
        }
        if (empty($d['ok'])) {
            return ['ok' => false, 'result' => null, 'error' => ($d['error_code'] ?? '?') . ' ' . ($d['description'] ?? '')];
        }
        return ['ok' => true, 'result' => $d['result'] ?? null, 'error' => null];
    }

    /** ثبت وبهوک ربات اصلی با Secret Token */
    public static function setWebhook(string $token, string $url, string $secret): array
    {
        return self::api($token, 'setWebhook', [
            'url'             => $url,
            'secret_token'    => $secret,
            'allowed_updates' => json_encode(['message', 'callback_query', 'edited_message']),
        ]);
    }

    /** وضعیت فعلی وبهوک */
    public static function webhookInfo(string $token): array
    {
        return self::api($token, 'getWebhookInfo');
    }

    /**
     * ثبت وبهوک ربات‌های ساخته‌شده (فرزند) همراه secret_token مشتق از APP_SECRET.
     * (به‌جای فراخوانی خام setwebhook بدون راز در کد قدیمی)
     */
    public static function setChildWebhook(string $token, string $url, string $secret): array
    {
        $api = 'https://api.telegram.org/bot' . $token . '/setwebhook?url=' . rawurlencode($url);
        if ($secret !== '') {
            $api .= '&secret_token=' . $secret;
        }
        $body = @file_get_contents($api);
        $d = $body === false ? null : json_decode((string)$body, true);
        if (is_array($d)) {
            return $d;
        }
        return ['ok' => false, 'description' => 'network'];
    }
}
