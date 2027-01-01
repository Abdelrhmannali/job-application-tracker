<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ReadmeEndpointsTest extends TestCase
{
    /**
     * The methods the endpoint table documents.
     */
    private const METHODS = ['GET', 'POST', 'PATCH', 'PUT', 'DELETE'];

    public function test_the_endpoint_table_matches_the_router(): void
    {
        $documented = $this->documented();
        $this->assertNotEmpty($documented, 'No endpoint rows found in README.md.');

        $routes = $this->routes();

        $missing = array_diff(array_keys($routes), array_keys($documented));
        $unexpected = array_diff(array_keys($documented), array_keys($routes));

        $this->assertSame([], array_values($missing), 'Routes missing from the README table: '.implode(', ', $missing));
        $this->assertSame([], array_values($unexpected), 'README rows with no route: '.implode(', ', $unexpected));
    }

    public function test_every_row_says_whether_the_endpoint_needs_a_token(): void
    {
        $routes = $this->routes();

        foreach ($this->documented() as $operation => $needsToken) {
            $this->assertSame(
                $routes[$operation],
                $needsToken,
                "The README says [$operation] needs a token: ".($needsToken ? 'yes' : 'no'),
            );
        }
    }

    /**
     * The table rows, keyed by "METHOD /path", mapped to whether they need a token.
     *
     * @return array<string, bool>
     */
    private function documented(): array
    {
        $contents = (string) file_get_contents(base_path('README.md'));
        $documented = [];

        foreach (explode("\n", $contents) as $line) {
            $line = str_replace('\\|', '¦', trim($line));

            if (preg_match('/^\| ('.implode('|', self::METHODS).') \| `([^`]+)` \| [^|]* \| (Yes|No) \|$/', $line, $matches) !== 1) {
                continue;
            }

            $documented[$matches[1].' '.$this->normalise($matches[2])] = $matches[3] === 'Yes';
        }

        return $documented;
    }

    /**
     * The router's operations, keyed the same way, mapped to whether they need a token.
     *
     * @return array<string, bool>
     */
    private function routes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if ($uri !== 'api' && ! str_starts_with($uri, 'api/')) {
                continue;
            }

            $needsToken = in_array('auth:sanctum', $route->gatherMiddleware(), true);

            foreach ($route->methods() as $method) {
                if (in_array($method, self::METHODS, true)) {
                    $routes[$method.' '.$this->normalise('/'.$uri)] = $needsToken;
                }
            }
        }

        return $routes;
    }

    /**
     * Compare paths by shape, so {id} in the README matches {application} in the router.
     */
    private function normalise(string $path): string
    {
        return (string) preg_replace('/\{[^}]+\}/', '{}', $path);
    }
}
