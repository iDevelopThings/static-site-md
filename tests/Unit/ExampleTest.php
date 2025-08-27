<?php

use IDevelopThings\TestStaticSite\Application;
use IDevelopThings\TestStaticSite\Router\HttpMethod;
use IDevelopThings\TestStaticSite\Router\Router;

beforeEach(fn() => Application::initialize(getcwd() . DIRECTORY_SEPARATOR . '..'));

test('application', function () {
	$application = Application::get();
	expect(true)->toBeTrue();
});

it('create route scaffold', function () {

	$application = Application::get();
	/** @var Router $router */
	$router = Application::$container->make(Router::class);

	$router->add('/api', HttpMethod::GET, function () {
		return '/api';
	});

	$router->add('/api/user/testing', HttpMethod::GET, function () {
		return 'testing';
	});

	$router->build();
	$handlerOne   = $router->resolve('/api');
	$handlerTwo   = $router->resolve('/api/user/testing');
	$handlerThree = $router->resolve('/nah');

	$routes = $router->listRoutes();
	dd('');
});
