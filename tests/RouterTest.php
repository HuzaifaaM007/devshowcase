<?php

namespace DevShowcase\Tests;

use PHPUnit\Framework\TestCase;
use DevShowcase\Classes\Router;

class RouterTest extends TestCase
{
    public function testRoutePatternMatchesSimplePath(): void
    {
        $router = new Router('/api');
        $matched = false;

        $router->get('/projects', function () use (&$matched) {
            $matched = true;
        });

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/api/projects';

        // Use reflection to test pattern matching
        $reflection = new \ReflectionClass($router);
        $routes = $reflection->getProperty('routes');
        $routes->setAccessible(true);
        $routeList = $routes->getValue($router);

        $pattern = $routeList[0]['pattern'];
        $this->assertMatchesRegularExpression($pattern, '/api/projects');
        $this->assertDoesNotMatchRegularExpression($pattern, '/api/users');
    }

    public function testRoutePatternMatchesSlugParam(): void
    {
        $router = new Router('/api');
        $capturedParams = [];

        $router->get('/projects/:slug', function (array $params) use (&$capturedParams) {
            $capturedParams = $params;
        });

        $reflection = new \ReflectionClass($router);
        $routes = $reflection->getProperty('routes');
        $routes->setAccessible(true);
        $routeList = $routes->getValue($router);

        $pattern = $routeList[0]['pattern'];

        $this->assertMatchesRegularExpression($pattern, '/api/projects/my-cool-project');
        $this->assertMatchesRegularExpression($pattern, '/api/projects/hello-world-123');
        $this->assertDoesNotMatchRegularExpression($pattern, '/api/projects/foo/bar');
    }

    public function testMultipleRoutesRegistered(): void
    {
        $router = new Router();
        $router->get('/a', fn() => null);
        $router->post('/b', fn() => null);
        $router->delete('/c', fn() => null);
        $router->patch('/d', fn() => null);

        $reflection = new \ReflectionClass($router);
        $routes = $reflection->getProperty('routes');
        $routes->setAccessible(true);

        $this->assertCount(4, $routes->getValue($router));
    }

    public function testMethodsAreStoredCorrectly(): void
    {
        $router = new Router();
        $router->get('/test', fn() => null);
        $router->post('/test', fn() => null);

        $reflection = new \ReflectionClass($router);
        $routes = $reflection->getProperty('routes');
        $routes->setAccessible(true);
        $routeList = $routes->getValue($router);

        $this->assertEquals('GET', $routeList[0]['method']);
        $this->assertEquals('POST', $routeList[1]['method']);
    }
}
