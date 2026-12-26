<?php

namespace Tests\Feature;

use App\Support\Icons;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_listener_layout_draws_menus_on_the_server(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="shell-sidebar"', false)
            ->assertSee('id="shell-mobilenav"', false)
            ->assertSee('<a class="nav-link active" href="'.url('/').'">', false)
            ->assertSee('Create Collection');
    }

    public function test_sign_in_screens_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in to the admin');
    }

    public function test_admin_layout_renders_for_signed_in_staff(): void
    {
        $this->asStaff($this->makeStaff())
            ->get('/admin/dashboard')->assertOk()
            ->assertSee('data-page="trash"', false)
            ->assertSee('Change password');
    }

    public function test_old_html_addresses_redirect(): void
    {
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/login.html')->assertRedirect('/login');
        $this->get('/album.html?id=3')->assertRedirect('/album?id=3');
        $this->get('/admin/login.html?next=dashboard')->assertRedirect('/admin/login?next=dashboard');
    }

    public function test_every_menu_icon_exists(): void
    {
        $nav = config('navigation');
        $items = array_merge($nav['primary'], $nav['library'], $nav['mobile'], ...array_values($nav['admin']));

        foreach ($items as $item) {
            $this->assertStringStartsWith('<svg', Icons::svg($item['icon']));
        }
    }
}
