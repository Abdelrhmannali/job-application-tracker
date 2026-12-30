<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class OpenApiSpecTest extends TestCase
{
    /**
     * The HTTP methods an OpenAPI operation can document.
     */
    private const OPERATIONS = ['get', 'post', 'patch', 'put', 'delete'];

    public function test_the_spec_declares_openapi_three_and_its_info(): void
    {
        $spec = $this->spec();

        $this->assertStringStartsWith('3.', (string) ($spec['openapi'] ?? ''));
        $this->assertNotEmpty($spec['info']['title'] ?? null);
        $this->assertNotEmpty($spec['info']['version'] ?? null);
        $this->assertNotEmpty($spec['paths'] ?? null);
    }

    public function test_every_api_route_is_documented_and_nothing_extra_is(): void
    {
        $missing = array_diff($this->routes(), $this->documented());
        $unexpected = array_diff($this->documented(), $this->routes());

        $this->assertSame([], array_values($missing), 'Routes missing from docs/openapi.yaml: '.implode(', ', $missing));
        $this->assertSame([], array_values($unexpected), 'Documented operations with no route: '.implode(', ', $unexpected));
    }

    public function test_every_operation_has_a_summary_and_a_response(): void
    {
        foreach ($this->spec()['paths'] as $path => $operations) {
            foreach (self::OPERATIONS as $method) {
                if (! isset($operations[$method])) {
                    continue;
                }

                $this->assertNotEmpty($operations[$method]['summary'] ?? null, "$method $path has no summary");
                $this->assertNotEmpty($operations[$method]['responses'] ?? null, "$method $path has no responses");
            }
        }
    }

    public function test_every_response_has_a_description_or_a_reference(): void
    {
        foreach ($this->spec()['paths'] as $path => $operations) {
            foreach (self::OPERATIONS as $method) {
                foreach ($operations[$method]['responses'] ?? [] as $status => $response) {
                    $documented = isset($response['$ref']) || ! empty($response['description']);

                    $this->assertTrue($documented, "$method $path $status has no description or reference");
                }
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function spec(): array
    {
        $path = base_path('docs/openapi.yaml');
        $this->assertFileExists($path);

        return Yaml::parseFile($path);
    }

    /**
     * Every method and path the API serves, with the /api prefix removed.
     *
     * @return array<int, string>
     */
    private function routes(): array
    {
        $operations = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if ($uri !== 'api' && ! str_starts_with($uri, 'api/')) {
                continue;
            }

            $path = '/'.ltrim(substr($uri, 3), '/');

            foreach ($route->methods() as $method) {
                $method = strtolower($method);

                if (in_array($method, self::OPERATIONS, true)) {
                    $operations[] = strtoupper($method).' '.$path;
                }
            }
        }

        sort($operations);

        return $operations;
    }

    /**
     * Every operation docs/openapi.yaml documents.
     *
     * @return array<int, string>
     */
    private function documented(): array
    {
        $operations = [];

        foreach ($this->spec()['paths'] as $path => $methods) {
            foreach (self::OPERATIONS as $method) {
                if (isset($methods[$method])) {
                    $operations[] = strtoupper($method).' '.$path;
                }
            }
        }

        sort($operations);

        return $operations;
    }
}
