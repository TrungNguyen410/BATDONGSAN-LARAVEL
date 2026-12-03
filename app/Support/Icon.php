<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Port of components/ui/Icon.jsx: lucide icons by PascalCase name, plus the hand-drawn TikTok mark. */
class Icon
{
    private const TIKTOK_BODY = '<path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />';

    /** @var array<string, string>|null */
    private static ?array $bodies = null;

    public static function svg(string $name, int $size = 20, string $class = '', float $strokeWidth = 1.75): HtmlString
    {
        $body = $name === 'TikTok' ? self::TIKTOK_BODY : (self::bodies()[$name] ?? null);
        if ($body === null) {
            // Icon.jsx renders nothing for an unknown name.
            return new HtmlString('');
        }

        return new HtmlString(sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none"'
            .' stroke="currentColor" stroke-width="%2$s" stroke-linecap="round" stroke-linejoin="round"'
            .' class="%3$s" aria-hidden="true">%4$s</svg>',
            $size,
            rtrim(rtrim(number_format($strokeWidth, 2, '.', ''), '0'), '.'),
            e(trim('lucide '.$class)),
            $body,
        ));
    }

    /** @return array<string, string> */
    private static function bodies(): array
    {
        return self::$bodies ??= require resource_path('icons/lucide.php');
    }
}
