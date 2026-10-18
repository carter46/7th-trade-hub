<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DashboardModalComponentTest extends TestCase
{
    public function test_form_modal_renders_form_action_label_method_fields_and_extra_attributes(): void
    {
        $html = Blade::render(
            '<x-dashboard.modal name="t" title="T" confirm-label="Go now" variant="danger" :form-action="$url" method="DELETE" x-init="foo = 1">'
            .'Body text<x-slot:form><input name="new_owner_email"></x-slot:form></x-dashboard.modal>',
            ['url' => 'https://example.test/post'],
        );

        $this->assertStringContainsString('<form method="POST" action="https://example.test/post"', $html);
        $this->assertStringContainsString('value="DELETE"', $html);
        $this->assertStringContainsString('Go now', $html);
        $this->assertStringContainsString('name="new_owner_email"', $html);
        $this->assertStringContainsString('x-init="foo = 1"', $html);
        $this->assertStringContainsString('Body text', $html);
        $this->assertStringContainsString('type="submit"', $html);
    }

    public function test_info_modal_without_form_action_has_no_form(): void
    {
        $html = Blade::render('<x-dashboard.modal name="n" title="Info" :show-actions="false"><p>Just info</p></x-dashboard.modal>');

        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringContainsString('Just info', $html);
    }
}
