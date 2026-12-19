<?php
/**
 * InternalApi — فراخوانی امن درون‌سروری اندپوینت‌های حساس (اصلاح موضوع ۳).
 *
 * کد قدیمی *Api.php را با file_get_contents("...?token=...") بدون هیچ احراز هویتی
 * صدا می‌زد؛ حالا کل query با HMAC-SHA256 از APP_SECRET امضا می‌شود و
 * اندپوینت‌ها فقط درخواست امضاشده را می‌پذیرند.
 */
final class InternalApi
{
    /** امضای query (بدون بخش sig) با کلید داده‌شده */
    public static function signQuery(string $query, string $appSecret): string
    {
        return hash_hmac('sha256', $query, $appSecret);
    }

    /**
     * فراخوانی درون‌سروری با امضا.
     * @param string $file  نام فایل اندپوینت (مثلاً BotSazApi.php)
     * @param string $query query string بدون sig
     * @return string|bool پاسخ اندپوینت
     */
    public static function call(string $file, string $query)
    {
        $base = Config::baseUrl();
        $secret = Config::appSecret();
        if ($base === '') {
            error_log('[InternalApi] base_url تنظیم نشده است');
            return false;
        }
        $url = $base . '/' . $file . '?' . $query;
        if ($secret !== '') {
            $url .= '&sig=' . self::signQuery($query, $secret);
        }
        $ctx = stream_context_create(['http' => ['timeout' => 30, 'ignore_errors' => true]]);
        return @file_get_contents($url, false, $ctx);
    }
}
