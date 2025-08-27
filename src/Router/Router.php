<?php

namespace IDevelopThings\TestStaticSite\Router;

use Illuminate\Support\Str;

class Router
{

	/**
	 * @var Route[] $routes
	 */
	public array $routes = [];

	public RouteContainer $routeContainer;

	public function __construct(RouteContainer $routeContainer)
	{
		$this->routeContainer = $routeContainer;
	}

	public function add(string $path, HttpMethod $method, ?\Closure $handler = null): Route
	{
		$route          = new Route();
		$route->method  = $method;
		$route->path    = $path;
		$route->handler = $handler;
		$this->routes[] = $route;

		return $route;
	}

	public function listRoutes()
	{
		$routes = [];
		function addRoute(RouteContainer $container, &$routes)
		{
			$routes[] = $container->fullPath;
			foreach ($container->children as $child) {
				addRoute($child, $routes);
			}
		}

		addRoute($this->routeContainer, $routes);

		return $routes;
	}

	public function resolve(string $url)
	{
		$parts = explode('/', $url);
		$parts = array_filter($parts, fn($part) => $part !== '');

		$container = $this->routeContainer;
		foreach ($parts as $part) {
			if (!$container->hasChild($part) && $container->fullPath !== $url) {
				return null;
			}

			$container = $container->children[$part];
		}

		return $container->handler;
	}

	private function bindRoute(Route $route)
	{
		$segments = array_filter(explode('/', $route->path), fn($segment) => !empty($segment));

		$currentContainer = $this->routeContainer;

		foreach ($segments as $segment) {
			$currentContainer = $this->bindRoutePath($currentContainer, $route, $segment);
		}
	}

	private function bindRoutePath(RouteContainer $routeContainer, Route $initialRoute, string $segment): RouteContainer
	{
		if ($routeContainer->hasChild($segment)) {
			return $routeContainer->children[$segment];
		}

		$finalSegment = empty($segment) ? '/' : $segment;
		if (!str_starts_with($finalSegment, '/')) {
			$finalSegment = '/' . $finalSegment;
		}

		$segmentContainer         = new RouteContainer();
		$segmentContainer->path   = $finalSegment;
		$segmentContainer->parent = $routeContainer;
		if (str_ends_with($initialRoute->path, $finalSegment) && $initialRoute->handler !== null) {
			$segmentContainer->handler = ['type' => 'closure', 'closure' => $initialRoute->handler];
		}
		$segmentContainer->build();

		$routeContainer->children[$segment] = $segmentContainer;

		return $routeContainer->children[$segment];
	}

	public function build()
	{
		foreach ($this->routes as $route) {
			$this->bindRoute($route);
		}
	}

}

