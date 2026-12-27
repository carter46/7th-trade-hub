<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardUserNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('user');

        return $user;
    }

    public function test_top_level_pages_have_no_back_button(): void
    {
        $user = $this->member();

        foreach (['dashboard', 'dashboard.services', 'dashboard.my-tools', 'dashboard.account.profile', 'dashboard.account.security'] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertDontSee('data-dashboard-back', false);
        }
    }

    public function test_sub_pages_link_back_to_their_parent(): void
    {
        $user = $this->member();

        $this->actingAs($user)
            ->get(route('dashboard.support.create'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.support.index').'" class="dashboard-back', false);

        $this->actingAs($user)
            ->get(route('dashboard.my-tools.domains'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.my-tools').'" class="dashboard-back', false);
    }

    public function test_member_dashboard_has_mobile_bottom_bar(): void
    {
        $html = $this->actingAs($this->member())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['data-dashboard-bottom-bar', 'Home', 'My Tools', 'Services', 'Profile', 'Menu'], false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'aria-label="Open menu"'));
    }

    public function test_overview_stat_cards_only_link_through_their_buttons(): void
    {
        $html = $this->actingAs($this->member())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('View wallet')
            ->assertSee('View tools')
            ->assertSee('View orders')
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<a[^>]*class="[^"]*dashboard-card/', $html);
    }

    public function test_member_dashboard_pages_have_no_breadcrumbs(): void
    {
        $user = $this->member();

        foreach (['dashboard', 'dashboard.services', 'dashboard.wallet', 'dashboard.service-orders', 'dashboard.notifications', 'dashboard.support.create'] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertDontSee('aria-label="Breadcrumb"', false);
        }
    }

    public function test_admin_dashboard_keeps_topbar_menu_button(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin'))
            ->assertOk()
            ->assertSee('aria-label="Open menu"', false)
            ->assertDontSee('data-dashboard-bottom-bar', false);

        $this->actingAs($admin)
            ->get(route('admin.inbox'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false);
    }
}
