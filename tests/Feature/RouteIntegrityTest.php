<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class RouteIntegrityTest extends TestCase
{
    public function test_every_route_points_to_an_existing_action(): void
    {
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();

            if (str_starts_with($action, 'App\\')) {
                [$class, $method] = explode('@', $action) + [1 => '__invoke'];

                $this->assertTrue(method_exists($class, $method), "{$route->uri()} points to $action");
            }
        }
    }

    public function test_views_only_use_existing_routes_and_views(): void
    {
        foreach (Finder::create()->files()->in(resource_path('views'))->exclude('_unused')->name('*.blade.php') as $file) {
            $source = preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents());

            preg_match_all("/\broute\(\s*'([\w.\-]+)'/", $source, $routes);
            preg_match_all("/@(?:include|extends)\(\s*'([\w.\-:]+)'/", $source, $views);

            foreach ($routes[1] as $name) {
                $this->assertTrue(Route::has($name), "{$file->getRelativePathname()} uses route $name");
            }

            foreach ($views[1] as $name) {
                $this->assertTrue(View::exists($name), "{$file->getRelativePathname()} uses view $name");
            }
        }
    }
}
