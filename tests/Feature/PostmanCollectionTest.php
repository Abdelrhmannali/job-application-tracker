<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class PostmanCollectionTest extends TestCase
{
    public function test_the_postman_collection_covers_every_api_method_and_path(): void
    {
        $path = base_path('docs/postman_collection.json');
        $this->assertFileExists($path);

        $collection = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(
            'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            $collection['info']['schema'] ?? null
        );

        $routes = Route::getRoutes();
        $expected = [];

        foreach ($routes as $route) {
            $uri = $route->uri();

            if ($uri !== 'api' && ! str_starts_with($uri, 'api/')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($method !== 'HEAD') {
                    $expected[] = "$method $uri";
                }
            }
        }

        $actual = [];
        foreach ($this->requests($collection['item']) as $request) {
            $method = $request['method'];
            $raw = $request['url']['raw'];
            $this->assertStringStartsWith('{{base_url}}/api', $raw);
            $url = substr($raw, strlen('{{base_url}}'));

            try {
                $route = $routes->match(Request::create($url, $method));
            } catch (HttpExceptionInterface $exception) {
                $this->fail("The Postman request [$method $raw] does not match an API route ({$exception->getStatusCode()}).");
            }

            $actual[] = $method.' '.$route->uri();
        }

        $this->assertNotEmpty($expected);
        $missing = array_diff($expected, $actual);
        $unexpected = array_diff($actual, $expected);
        $this->assertSame([], array_values($missing), 'Missing Postman requests: '.implode(', ', $missing));
        $this->assertSame([], array_values($unexpected), 'Unexpected Postman requests: '.implode(', ', $unexpected));
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return iterable<array{method: string, url: array{raw: string}}>
     */
    private function requests(array $items): iterable
    {
        foreach ($items as $item) {
            if (isset($item['item'])) {
                yield from $this->requests($item['item']);
            } else {
                yield $item['request'];
            }
        }
    }
}
