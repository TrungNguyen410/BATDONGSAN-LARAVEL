<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The rules of .claude/rules/design.md that a stylesheet can break, checked on every file in
 * public/css so the drift the redesign removed cannot creep back.
 */
class DesignRulesTest extends TestCase
{
    private const TYPE_SCALE_PX = [28, 20, 16, 14, 13, 11];

    private const SPACING_PROPERTY = '/^(margin|padding)(-(top|right|bottom|left|inline|block)(-(start|end))?)?$|^(row-|column-)?gap$/';

    /** Visually hidden text keeps the standard 1px clip pattern. */
    private const SPACING_EXEMPT_SELECTORS = ['.sr-only'];

    public function test_font_sizes_stay_on_the_six_step_scale(): void
    {
        $this->assertSame([], $this->violations(function (string $selector, string $property, string $value): ?string {
            if ($property !== 'font-size') {
                return null;
            }
            preg_match_all('/(\d*\.?\d+)px/', $value, $px);
            foreach ($px[1] as $size) {
                if (! in_array((float) $size, self::TYPE_SCALE_PX, false)) {
                    return "font-size {$value} is not one of the six sizes";
                }
            }

            return null;
        }));
    }

    public function test_colours_come_from_tokens(): void
    {
        $this->assertSame([], $this->violations(function (string $selector, string $property, string $value): ?string {
            // Custom properties are the token definitions; everything else must reference them.
            return ! str_starts_with($property, '--') && preg_match('/#[0-9a-f]{3,8}\b/i', $value) === 1
                ? "{$property}: {$value} uses a raw hex colour"
                : null;
        }));
    }

    public function test_spacing_uses_the_space_scale(): void
    {
        $this->assertSame([], $this->violations(function (string $selector, string $property, string $value): ?string {
            if (preg_match(self::SPACING_PROPERTY, $property) !== 1 || in_array(trim($selector), self::SPACING_EXEMPT_SELECTORS, true)) {
                return null;
            }

            return preg_match('/(?<![\w-])-?\d*\.?\d+px/', $value) === 1 ? "{$property}: {$value} uses raw px" : null;
        }));
    }

    public function test_badges_use_the_badge_size_and_never_wrap(): void
    {
        $badges = ['.badge', '.specialty-tag', '.dashboard-status-tab-count'];
        $found = array_fill_keys($badges, ['font-size' => null, 'white-space' => null]);
        $this->violations(function (string $selector, string $property, string $value) use (&$found): ?string {
            if (isset($found[$selector]) && array_key_exists($property, $found[$selector])) {
                $found[$selector][$property] = $value;
            }

            return null;
        });

        $expected = array_fill_keys($badges, ['font-size' => 'var(--text-badge)', 'white-space' => 'nowrap']);
        $this->assertSame($expected, $found);
    }

    public function test_the_listing_description_keeps_a_readable_line_length(): void
    {
        $found = [];
        $this->violations(function (string $selector, string $property, string $value) use (&$found): ?string {
            if ($selector === '.detail-description' && $property === 'max-width') {
                $found[] = $value;
            }

            return null;
        });

        $this->assertSame(['68ch'], $found);
    }

    /**
     * @param  callable(string, string, string): ?string  $check  selector, property, value → message
     * @return list<string>
     */
    private function violations(callable $check): array
    {
        $found = [];
        foreach (glob(dirname(__DIR__, 2).'/public/css/*.css') as $file) {
            $css = preg_replace('#/\*.*?\*/#s', '', file_get_contents($file));
            // Innermost rule blocks, so rules inside @media are seen with their own selector.
            preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $blocks, PREG_SET_ORDER);
            foreach ($blocks as [, $selector, $body]) {
                preg_match_all('/([\w-]+)\s*:\s*([^;]+);?/', $body, $declarations, PREG_SET_ORDER);
                foreach ($declarations as [, $property, $value]) {
                    $message = $check(trim($selector), strtolower($property), trim($value));
                    if ($message !== null) {
                        $found[] = basename($file).' '.trim($selector).' → '.$message;
                    }
                }
            }
        }

        return $found;
    }
}
