<?php

use IDevelopThings\TestStaticSite\Application;
use IDevelopThings\TestStaticSite\Loader;
use IDevelopThings\TestStaticSite\Router\HttpMethod;
use Illuminate\Container\Container;
use Illuminate\View\Compilers\BladeCompiler;


$startTime = microtime(true);

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
	require __DIR__ . '/../vendor/autoload.php';
}

$root = getcwd() . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR;

$application = (new Application())->initialize($root);

// getcwd() will be relative to public, so first we have to go back to root
(new Loader())->load($root . 'resources' . DIRECTORY_SEPARATOR . 'pages');

$application->getRouter()->add('/api', HttpMethod::GET, function () use ($application) {
	return $application->render('app', ['content' => 'hello!']);
});

$application->getRouter()->build();

$handler = $application->getRouter()->resolve($_SERVER['REQUEST_URI']);

if ($handler === null) {
	// http_response_code(404);
	echo '404';
	exit;
}

$result = $handler['closure']();

echo $result;

