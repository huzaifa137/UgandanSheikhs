<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    /** Addresses of every page route (no parameters). */
    private function pages(): array
    {
        return collect(Route::getRoutes()->getRoutesByName())
            ->keys()
            ->filter(fn ($name) => isset(Route::getRoutes()->getByName($name)->defaults['view']))
            ->map(fn ($name) => route($name, [], false))
            ->values()
            ->all();
    }

    public function test_every_page_opens(): void
    {
        $pages = $this->pages();
        $this->assertGreaterThanOrEqual(43, count($pages));
        $this->asStaff($this->makeStaff())->asListener($this->makeListener());

        foreach ($pages as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/href=["\'`][^"\'`]*\.html/', $html, "$page still links to a .html address");
        }
    }

    public function test_states_is_hidden_and_admin_needs_sign_in_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/states')->assertNotFound();
        $this->get('/admin/users')->assertRedirect();
        $this->get('/album')->assertOk();
    }

    public function test_old_upload_page_goes_to_the_lecture_editor(): void
    {
        $this->asStaff($this->makeStaff())->get('/admin/tracks-upload')->assertRedirect('/admin/lecture-editor');
    }

    public function test_no_public_folder_hides_a_page(): void
    {
        foreach ($this->pages() as $page) {
            if ($page !== '/') {
                $this->assertDirectoryDoesNotExist(public_path(ltrim($page, '/')));
            }
        }
    }

    public function test_sample_book_file_exists(): void
    {
        $this->assertFileExists(public_path('files/books/bidayat-al-mutafaqqih.pdf'));
    }
}
