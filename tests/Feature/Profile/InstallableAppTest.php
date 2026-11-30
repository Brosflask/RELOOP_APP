<?php

namespace Tests\Feature\Profile;

use Tests\TestCase;

/** Developer 1: the files that make Reloop installable on a phone. */
class InstallableAppTest extends TestCase
{
    public function test_manifest_is_valid_and_points_at_existing_icons(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Reloop', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty(array_filter($manifest['icons'], fn ($i) => $i['purpose'] === 'maskable'));
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_never_caches_pages_or_data(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        // Only navigations fall back to the offline page; only versioned static files are stored.
        $this->assertStringContainsString("caches.match('/offline.html')", $sw);
        $this->assertSame(1, substr_count($sw, 'cache.put('));
        $this->assertStringContainsString("url.pathname.startsWith('/build/assets/')", $sw);
        $this->assertFileExists(public_path('offline.html'));
    }

    public function test_every_page_links_the_manifest_without_external_fonts(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
            ->assertSee('<meta name="theme-color" content="#15803d">', false)
            ->assertDontSee('fonts.bunny.net');
    }
}
