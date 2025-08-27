<?php

use IDevelopThings\TestStaticSite\Application;
use IDevelopThings\TestStaticSite\Loader;
use IDevelopThings\TestStaticSite\Router\HttpMethod;
use IDevelopThings\TestStaticSite\Router\Router;

beforeEach(fn() => Application::initialize(getcwd() . DIRECTORY_SEPARATOR . '..'));

it('can load paths', function () {

	$loader = new Loader();
	$loader->load(getcwd()  . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'pages');

	$page = $loader->paths[array_key_first($loader->paths)];
	$body = $page->getPageContent();

	dd('');
});
