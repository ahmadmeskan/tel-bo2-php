<?php
/**
 * TemplateRegistry — رجیستری مرکزی قالب‌ها (اصلاح موضوع ۱).
 *
 * قالب‌های ساخت ربات فقط از BotsSource/templates/<id> خوانده می‌شوند و فقط
 * وقتی قبول می‌شوند که:
 *   ۱) manifest.json معتبر با فیلدهای id/name/version/entry/files داشته باشند
 *   ۲) هش SHA-256 همه فایل‌های اعلام‌شده با منیفست بخورد
 *   ۳) در محتوای قالب، الگوی خطرناکی (eval/exec/system/… یا توکن واقعی) یافت نشود
 *   ۴) فقط فایل‌هایی خوانده شوند که در منیفست اعلام شده‌اند
 * قالب تأییدنشده هرگز ایمپورت نمی‌شود.
 */
final class TemplateRegistry
{
    /** ریشه قالب‌های ثبت‌شده */
    public static function baseDir(): string
    {
        return __DIR__ . '/../BotsSource/templates';
    }

    /** فهرست قالب‌های ثبت‌شده با منیفست */
    public static function available(): array
    {
        $out = [];
        foreach (glob(self::baseDir() . '/*/manifest.json') ?: [] as $m) {
            $d = json_decode((string)file_get_contents($m), true);
            if (is_array($d) && !empty($d['id'])) {
                $out[$d['id']] = $d;
            }
        }
        return $out;
    }

    /**
     * اعتبارسنجی کامل یک قالب.
     * @return array ['ok' => bool, 'errors' => string[], 'manifest' => array]
     */
    public static function validate(string $id): array
    {
        $errors = [];
        $dir = self::baseDir() . '/' . $id;
        $mf = $dir . '/manifest.json';
        if (!is_dir($dir) || !is_file($mf)) {
            return ['ok' => false, 'errors' => ['قالب یافت نشد: ' . $id], 'manifest' => []];
        }
        $m = json_decode((string)file_get_contents($mf), true);
        if (!is_array($m)) {
            return ['ok' => false, 'errors' => ['منیفست نامعتبر (JSON خراب)'], 'manifest' => []];
        }
        foreach (['id', 'name', 'version', 'entry', 'files'] as $f) {
            if (!isset($m[$f]) || $m[$f] === '' || $m[$f] === []) {
                $errors[] = "فیلد منیفست «{$f}» ناقص است";
            }
        }
        if ((string)($m['id'] ?? '') !== $id) {
            $errors[] = 'ناسازگاری id منیفست با نام دایرکتوری';
        }
        $files = isset($m['files']) && is_array($m['files']) ? $m['files'] : [];
        foreach ($files as $f) {
            $rel = (string)($f['path'] ?? '');
            $p = $dir . '/' . $rel;
            if ($rel === '' || !is_file($p)) {
                $errors[] = 'فایل قالب یافت نشد: ' . ($rel === '' ? '?' : $rel);
                continue;
            }
            if (filesize($p) > 512 * 1024) {
                $errors[] = 'اندازه فایل بیش از حد مجاز: ' . $rel;
            }
            if (empty($f['sha256'])) {
                $errors[] = 'هش تعریف نشده: ' . $rel;
                continue;
            }
            if (!hash_equals((string)$f['sha256'], (string)hash_file('sha256', $p))) {
                $errors[] = 'هش فایل ناهمخوان: ' . $rel;
            }
        }
        // اسکن امنیتی محتوای قالب‌های متنی
        foreach ($files as $f) {
            $rel = (string)($f['path'] ?? '');
            if (substr($rel, -4) !== '.php') {
                continue; // فایل‌های باینری (مانند png) اسکن الگویی نمی‌شوند
            }
            $c = (string)file_get_contents($dir . '/' . $rel);
            foreach (self::forbiddenPatterns() as $rx => $label) {
                if (preg_match($rx, $c)) {
                    $errors[] = 'الگوی ممنوع «' . $label . '» در ' . $rel;
                }
            }
            if (preg_match('/\d{8,12}:AA[A-Za-z0-9_-]{30,}/', $c)) {
                $errors[] = 'توکن واقعی در قالب: ' . $rel;
            }
        }
        return ['ok' => $errors === [], 'errors' => $errors, 'manifest' => $m];
    }

    /** الگوهای ممنوع در قالب‌ها — قالب هرگز نباید فرمان سیستم اجرا کند */
    private static function forbiddenPatterns(): array
    {
        return [
            '/(?<![A-Za-z_])eval\s*\(/i'          => 'eval',
            '/shell_exec\s*\(|passthru\s*\(/i'    => 'فرمان سیستم',
            '/(?<![A-Za-z_])proc_open\s*\(|(?<![A-Za-z_])popen\s*\(/i' => 'فرمان سیستم',
            '/(?<![A-Za-z_])system\s*\(/i'       => 'system',
            '/(?<![A-Za-z_])exec\s*\(/i'         => 'exec',
        ];
    }

    /**
     * محتوای یک فایل قالب پس از اعتبارسنجی کامل؛ در صورت مشکل null.
     */
    public static function templateFile(string $id, string $file): ?string
    {
        $v = self::validate($id);
        if (!$v['ok']) {
            error_log('[TemplateRegistry] قالب نامعتبر ' . $id . ': ' . implode(' | ', $v['errors']));
            return null;
        }
        $allowed = false;
        foreach ($v['manifest']['files'] as $f) {
            if ((string)($f['path'] ?? '') === $file) {
                $allowed = true;
            }
        }
        if (!$allowed) {
            error_log("[TemplateRegistry] فایل «{$file}» در منیفست {$id} اعلام نشده است");
            return null;
        }
        $p = self::baseDir() . '/' . $id . '/' . $file;
        return is_file($p) ? (string)file_get_contents($p) : null;
    }

    /**
     * مثل templateFile اما با خروج صریح در صورت نبود قالب
     * (جلوگیری از ساخت ربات خراب/خالی با فایل قالب گم‌شده).
     */
    public static function templateFileOr404(string $id, string $file): string
    {
        $c = self::templateFile($id, $file);
        if ($c === null) {
            http_response_code(500);
            exit('template-unavailable:' . $id . '/' . $file);
        }
        return $c;
    }

    /**
     * ساخت ربات از قالب با جایگزینی امن جایگاه‌ها.
     * همه جایگاه‌های اعلام‌شده در منیفست باید مقدار بگیرند؛
     * خروجی نهایی نباید هیچ جایگاه جایگزین‌نشده‌ای داشته باشد.
     *
     * @param array $replacements نگاشت «جایگاه» => مقدار
     */
    public static function build(string $id, array $replacements): ?string
    {
        $v = self::validate($id);
        if (!$v['ok']) {
            error_log('[TemplateRegistry] ساخت رد شد؛ قالب نامعتبر: ' . $id . ' | ' . implode(' | ', $v['errors']));
            return null;
        }
        foreach ($v['manifest']['placeholders'] ?? [] as $ph) {
            if (!array_key_exists($ph, $replacements) || (string)$replacements[$ph] === '') {
                error_log("[TemplateRegistry] جایگاه «{$ph}» برای {$id} مقدار نگرفت");
                return null;
            }
        }
        $src = self::templateFile($id, 'index.php');
        if ($src === null) {
            return null;
        }
        $out = str_replace(array_keys($replacements), array_map('strval', array_values($replacements)), $src);
        if (strpos($out, '[*[') !== false) {
            error_log("[TemplateRegistry] جایگاه جایگزین‌نشده در خروجی قالب {$id}");
            return null;
        }
        return $out;
    }
}
