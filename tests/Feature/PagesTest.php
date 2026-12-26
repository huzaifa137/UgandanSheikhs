<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PagesTest extends TestCase
{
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

        foreach ($pages as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/href=["\'`][^"\'`]*\.html/', $html, "$page still links to a .html address");
        }
    }

    public function test_admin_pages_and_states_are_hidden_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/states')->assertNotFound();
        $this->get('/admin/users')->assertNotFound();
        $this->get('/album')->assertOk();
    }

    public function test_old_upload_page_goes_to_the_lecture_editor(): void
    {
        $this->get('/admin/tracks-upload')->assertRedirect('/admin/lecture-editor');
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
