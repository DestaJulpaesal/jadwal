<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicInformationPagesTest extends TestCase
{
    public function test_public_information_pages_are_available_without_sign_in(): void
    {
        foreach ([
            ['public.privacy', 'Kebijakan Privasi'],
            ['public.terms', 'Syarat Penggunaan'],
            ['public.help', 'Bantuan & FAQ'],
            ['public.contact', 'Kontak'],
        ] as [$route, $title]) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($title)
                ->assertSee('Tautan informasi');
        }
    }

    public function test_contact_page_uses_the_configured_public_support_email(): void
    {
        config(['support.email' => 'help@example.test']);

        $this->get(route('public.contact'))
            ->assertOk()
            ->assertSee('mailto:help@example.test', false)
            ->assertSee('help@example.test');
    }

    public function test_landing_footer_links_to_public_information_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('public.help'))
            ->assertSee(route('public.contact'))
            ->assertSee(route('public.privacy'))
            ->assertSee(route('public.terms'));
    }

    public function test_landing_does_not_link_to_registration_when_registration_is_disabled(): void
    {
        config(['auth.registration_enabled' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee(route('register'))
            ->assertSee(route('login'));
    }
}
