<?php
/**
 * Membership — سرویس مرکزی عضویت (اصلاح موضوع ۲).
 * توکن هاردکد ربات عضویت حذف شد؛ توکن از config.php یا متغیر محیطی
 * MEMBERSHIP_BOT_TOKEN می‌آید. خطاها صریح تفکیک می‌شوند:
 *   token | network | unknown
 */
final class Membership
{
    public const ERR_TOKEN   = 'token';
    public const ERR_NETWORK = 'network';
    public const ERR_UNKNOWN = 'unknown';

    /**
     * بررسی عضویت در همه کانال‌ها.
     * نکته: کد قدیمی سه بار status را بازنویسی می‌کرد و عملاً فقط کانال سوم چک می‌شد؛
     * اینجا هر سه کانال واقعاً بررسی می‌شوند.
     *
     * @return array ['ok','member','statuses','errors']
     */
    public static function checkAll(string $token, array $channels, int $userId): array
    {
        $statuses = [];
        $errors = [];
        foreach ($channels as $ch) {
            $ch = trim((string)$ch);
            if ($ch === '') {
                continue;
            }
            $one = self::check($token, $ch, $userId);
            if (!$one['ok']) {
                $errors[$ch] = $one['error'];
                continue;
            }
            $statuses[$ch] = $one['status'];
        }
        $member = false;
        if ($statuses !== []) {
            $member = true;
            foreach ($statuses as $s) {
                if (!in_array($s, ['member', 'administrator', 'creator'], true)) {
                    $member = false;
                    break;
                }
            }
        }
        return ['ok' => $errors === [], 'member' => $member, 'statuses' => $statuses, 'errors' => $errors];
    }

    /**
     * بررسی عضویت در یک کانال.
     * @return array ['ok','member','status','error']
     */
    public static function check(string $token, $chatId, int $userId): array
    {
        if ($token === '') {
            return ['ok' => false, 'member' => false, 'status' => null, 'error' => self::ERR_TOKEN];
        }
        $r = Telegram::api($token, 'getChatMember', ['chat_id' => $chatId, 'user_id' => $userId]);
        if (!$r['ok']) {
            $e = (string)$r['error'];
            if (strpos($e, 'network:') === 0) {
                return ['ok' => false, 'member' => false, 'status' => null, 'error' => self::ERR_NETWORK];
            }
            if (strpos($e, '401 ') === 0 || strpos($e, '404 ') === 0) {
                return ['ok' => false, 'member' => false, 'status' => null, 'error' => self::ERR_TOKEN];
            }
            return ['ok' => false, 'member' => false, 'status' => null, 'error' => self::ERR_UNKNOWN];
        }
        $status = (string)($r['result']['status'] ?? 'unknown');
        $member = in_array($status, ['member', 'administrator', 'creator'], true);
        return ['ok' => true, 'member' => $member, 'status' => $status, 'error' => null];
    }
}
