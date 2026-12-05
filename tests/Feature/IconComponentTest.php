<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class IconComponentTest extends TestCase
{
    public function test_legacy_icon_names_render_from_the_concept_sprite(): void
    {
        $html = Blade::render('<x-icon name="tugas" class="h-5 w-5" />');

        $this->assertStringContainsString('href="#tk"', $html);
        $this->assertStringContainsString('class="h-5 w-5 concept-icon shrink-0"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    public function test_item_titles_and_manual_overrides_use_the_shared_icon_component(): void
    {
        $automatic = Blade::render('<x-icon text="Minum air putih" fallback="spark" />');
        $manual = Blade::render('<x-icon text="Belajar" override="ic-phone" />');

        $this->assertStringContainsString('href="#ic-bottle"', $automatic);
        $this->assertStringContainsString('href="#ic-phone"', $manual);
    }

    public function test_shared_sprite_registers_concept_item_and_action_symbols(): void
    {
        $sprite = Blade::render('<x-icon-sprite />');

        foreach (['tk', 'ic-bottle', 'ui-check', 'ui-minus', 'ui-repeat', 'ui-transfer'] as $symbol) {
            $this->assertStringContainsString("id=\"{$symbol}\"", $sprite);
        }
    }
}
