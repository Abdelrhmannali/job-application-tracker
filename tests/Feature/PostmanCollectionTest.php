<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PostmanCollectionTest extends TestCase
{
    public function test_the_postman_collection_is_valid_and_covers_every_api_route(): void
    {
        $path = base_path('docs/postman_collection.json');

        $this->assertFileExists($path);

        $collection = json_decode((string) file_get_contents($path), true);

        $this->assertIsArray($collection);
        $this->assertSame(
            'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            $collection['info']['schema'] ?? null
        );

        $urls = $this->collectUrls($collection['item'] ?? []);

        $routes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->uri())
            ->filter(fn (string $uri) => $uri === 'api' || str_starts_with($uri, 'api/'))
            ->unique()
            ->values();

        $this->assertNotEmpty($routes);

        foreach ($routes as $uri) {
            $pattern = '#^'.preg_replace('/\\\\{[^}]+\\\\}/', '[0-9]+', preg_quote($uri, '#')).'$#';

            $this->assertTrue(
                in_array(true, array_map(fn (string $url) => preg_match($pattern, $url) === 1, $urls), true),
                "docs/postman_collection.json has no request for [{$uri}]"
            );
        }
    }

    /**
     * Flatten the collection folders into request URLs without the base
     * variable or query string.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, string>
     */
    private function collectUrls(array $items): array
    {
        $urls = [];

        foreach ($items as $item) {
            if (isset($item['item']) && is_array($item['item'])) {
                $urls = array_merge($urls, $this->collectUrls($item['item']));

                continue;
            }

            $raw = $item['request']['url']['raw'] ?? null;

            if (is_string($raw)) {
                $urls[] = rtrim(explode('?', (string) preg_replace('#^\{\{base_url\}\}/#', '', $raw))[0], '/');
            }
        }

        return $urls;
    }
}
