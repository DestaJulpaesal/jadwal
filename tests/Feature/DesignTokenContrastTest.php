<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignTokenContrastTest extends TestCase
{
    public function test_light_and_dark_text_and_control_tokens_meet_contrast_targets(): void
    {
        $tokens = (string) file_get_contents(resource_path('css/tokens.css'));
        preg_match('/:root\s*\{([^}]+)\}/', $tokens, $lightMatch);
        preg_match('/html\[data-color-scheme="dark"\]\s*\{([^}]+)\}/', $tokens, $darkMatch);

        $this->assertNotEmpty($lightMatch[1] ?? null);
        $this->assertNotEmpty($darkMatch[1] ?? null);

        $light = $this->tokens($lightMatch[1]);
        $dark = $this->tokens($darkMatch[1]);

        $contrastPairs = [
            ['color-ink', 'color-surface', 4.5],
            ['color-muted', 'color-surface', 4.5],
            ['color-primary', 'color-surface', 4.5],
            ['color-primary-foreground', 'color-primary', 4.5],
            ['color-success', 'color-success-soft', 4.5],
            ['color-success-foreground', 'color-success', 4.5],
            ['color-warning', 'color-warning-soft', 4.5],
            ['color-danger', 'color-danger-soft', 4.5],
            ['color-danger-foreground', 'color-danger', 4.5],
            ['color-info', 'color-info-soft', 4.5],
            ['color-control-border', 'color-surface', 3],
        ];

        foreach ($contrastPairs as [$foreground, $background, $minimum]) {
            $this->assertGreaterThanOrEqual(
                $minimum,
                $this->contrast($light[$foreground], $light[$background]),
                "Light theme {$foreground} on {$background} is below {$minimum}:1."
            );

            $this->assertGreaterThanOrEqual(
                $minimum,
                $this->contrast($dark[$foreground], $dark[$background]),
                "Dark theme {$foreground} on {$background} is below {$minimum}:1."
            );
        }

        foreach ([$lightMatch[1], $darkMatch[1]] as $themeTokens) {
            foreach (['cute-grad-hero', 'cute-grad-action', 'cute-grad-action-hover', 'cute-grad-banner'] as $gradientToken) {
                preg_match('/--'.preg_quote($gradientToken, '/').'\s*:\s*([^;]+);/', $themeTokens, $gradientMatch);
                $this->assertNotEmpty($gradientMatch[1] ?? null, "Missing gradient token {$gradientToken}.");
                preg_match_all('/#[0-9a-f]{6}/i', $gradientMatch[1], $colors);

                foreach ($colors[0] as $background) {
                    $this->assertGreaterThanOrEqual(
                        4.5,
                        $this->contrast('#ffffff', $background),
                        "White text on {$gradientToken} stop {$background} is below 4.5:1."
                    );
                }
            }
        }
    }

    private function tokens(string $block): array
    {
        preg_match_all('/--([a-z0-9-]+)\s*:\s*(#[0-9a-f]{6})\s*;/i', $block, $matches);

        return array_combine($matches[1], $matches[2]) ?: [];
    }

    private function contrast(string $foreground, string $background): float
    {
        $luminances = [
            $this->luminance($foreground),
            $this->luminance($background),
        ];
        rsort($luminances);

        return ($luminances[0] + 0.05) / ($luminances[1] + 0.05);
    }

    private function luminance(string $color): float
    {
        $channels = array_map(
            static fn (int $offset): float => hexdec(substr($color, $offset, 2)) / 255,
            [1, 3, 5]
        );
        $channels = array_map(
            static fn (float $channel): float => $channel <= 0.04045
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4,
            $channels
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
