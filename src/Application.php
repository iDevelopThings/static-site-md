<?php

namespace IDevelopThings\TestStaticSite;

use IDevelopThings\TestStaticSite\Router\HttpMethod;
use IDevelopThings\TestStaticSite\Router\RouteContainer;
use IDevelopThings\TestStaticSite\Router\Router;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\Events\Dispatcher;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\PhpEngine;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Torchlight\Manager;


class Application
{

	public static Application $instance;
	public static Container   $container;

	public static function initialize(string $cwd): Application
	{

		

		self::$instance  = new self();
		self::$container = new Container;
		self::$container->setInstance(self::$container);
		self::$container->instance('cwd', $cwd);
		self::$container->instance('view_cache_path', $cwd . DIRECTORY_SEPARATOR . 'cache');
		self::$container->instance('views_path', $cwd . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views');

		Facade::setFacadeApplication(self::$container);

		self::$container->singleton(Manager::class, function () {
			$manager = (new Manager());
			$manager->getConfigUsing(function ($key, $default = null) {
				$conf = [
					// The Torchlight client caches highlighted code blocks. Here
					// you can define which cache driver you'd like to use. If
					// leave this blank your default app cache will be used.
					'cache'               => env('TORCHLIGHT_CACHE_DRIVER'),

					// Cache blocks for 30 days.
					'cache_seconds'       => env('TORCHLIGHT_CACHE_TTL', 60 * 60 * 24 * 30),

					// Which theme you want to use. You can find all of the themes at
					// https://torchlight.dev/docs/themes.
					'theme'               => 'material-theme-ocean',

					// If you want to use two separate themes for dark and light modes,
					// you can use an array to define both themes. Torchlight renders
					// both on the page, and you will be responsible for hiding one
					// or the other depending on the dark / light mode via CSS.
					// 'theme' => [
					//     'dark' => 'github-dark',
					//     'light' => 'github-light',
					// ],

					// Your API token from torchlight.dev.
					'token'               => env('TORCHLIGHT_TOKEN'),

					// If you want to register the blade directives, set this to true.
					'blade_components'    => true,

					// The Host of the API.
					'host'                => env('TORCHLIGHT_HOST', 'https://api.torchlight.dev'),

					// We replace tabs in your code blocks with spaces in HTML. Set
					// the number of spaces you'd like to use per tab. Set to
					// `false` to leave literal tabs in the HTML.
					'tab_width'           => 4,

					// If you pass a filename to the code component or in a markdown
					// block, Torchlight will look for code snippets in the
					// following directories.
					'snippet_directories' => [],

					// Global options to control blocks-level settings.
					// https://torchlight.dev/docs/options
					'options'             => [
						// Turn line numbers on or off globally.
						// 'lineNumbers' => false,

						// Control the `style` attribute applied to line numbers.
						// 'lineNumbersStyle' => '',

						// Turn on +/- diff indicators.
						// 'diffIndicators' => true,

						// If there are any diff indicators for a line, put them
						// in place of the line number to save horizontal space.
						// 'diffIndicatorsInPlaceOfLineNumbers' => true,

						// When lines are collapsed, this is the text that will
						// be shown to indicate that they can be expanded.
						// 'summaryCollapsedIndicator' => '...',
					],
				];

				return $conf[$key] ?? $default;
			});

			return $manager;
		});

		self::$container->singleton(RouteContainer::class, function () {
			$rc       = new RouteContainer();
			$rc->path = '/';

			return $rc;
		});

		self::$container->singleton(Router::class, function (Container $container) {
			return new Router($container[RouteContainer::class]);
		});

		self::$container->bind(FileSystem::class, function () {
			return new FileSystem();
		});
		self::$container->bind(BladeCompiler::class, function (Container $container) {
			return new BladeCompiler($container[FileSystem::class], $container['view_cache_path']);
		});
		self::$container->bind(EngineResolver::class, function (Container $container) {
			$viewResolver = new EngineResolver;
			$viewResolver->register('blade', function () {
				return new CompilerEngine(self::$container[BladeCompiler::class]);
			});
			$viewResolver->register('php', function () {
				return new PhpEngine(self::$container[FileSystem::class]);
			});

			return $viewResolver;
		});

		self::$container->instance(Dispatcher::class, new Dispatcher(self::$container));

		self::$container->bind(Factory::class, function (Container $container) {
			return new Factory(
				$container[EngineResolver::class],
				new FileViewFinder($container[FileSystem::class], [$container['views_path']]),
				$container[Dispatcher::class]
			);
		});

		$router = self::$container[Router::class];

		return self::$instance;
	}

	public static function get(): Application
	{
		return self::$instance;
	}

	public function render(string $viewName, array $templateData = []): string
	{
		return self::$container[Factory::class]->make($viewName, $templateData)->render();
	}

	public function getRouter(): Router
	{
		return Application::$container[Router::class];
	}
}
