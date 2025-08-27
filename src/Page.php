<?php

namespace IDevelopThings\TestStaticSite;

use IDevelopThings\TestStaticSite\Router\HttpMethod;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use Michelf\Markdown;
use Michelf\MarkdownExtra;
use Spatie\YamlFrontMatter\Document;
use Spatie\YamlFrontMatter\YamlFrontMatter;
use Throwable;
use Torchlight\Block;
use Torchlight\Client;
use Torchlight\Commonmark\V2\TorchlightExtension;
use Torchlight\Manager;
use Torchlight\Torchlight;

class Page
{

	public string       $fullPath;
	public string       $path;
	public string|false $content;
	public Document     $data;
	public ?string      $pageContent = null;

	public function __construct(string $path, string $fullPath)
	{
		$this->path     = $path;
		$this->fullPath = $fullPath;

		$this->content = file_get_contents($fullPath);
		$this->data    = YamlFrontMatter::parse($this->content);

		Application::get()->getRouter()->add($this->getRoutePath(), HttpMethod::GET,
			fn() => Application::get()->render('app', [
				'page'    => $this,
				'content' => $this->getPageContent(),
			])
		);
	}

	public function getPageContent(): string
	{
		if ($this->pageContent !== null) {
			return $this->pageContent;
		}

		$md                          = new MarkdownExtra();
		$md->code_block_content_func = function ($codeblock, $class) {

			$block = (new Block())->code($codeblock)->language($class);
			try {

				// TODO: We should be caching this here so we're not doing this for every incoming request.
				// TODO: We could optionally have a script we run to "transpile" and cache processed pages.

				$response = Http::baseUrl('https://api.torchlight.dev')
					->withOptions(['verify' => false])
					->timeout(5)
					->withToken(env('TORCHLIGHT_TOKEN'))
					->post('highlight', [
						'blocks'  => [$block->toRequestParams()],
						'options' => [],
					]);

				if ($response->failed()) {
					$response = [];
				} else {
					$response = $response->json();

					return $response['blocks'][0]['highlighted'];
				}
			} catch (Throwable $e) {
				$response = [];
			}

			return null;
		};

		$this->pageContent = $md->transform($this->data->body());

		return $this->pageContent;
	}

	public function getRoutePath(): string
	{
		if ($route = $this->data->matter('route')) {
			return $route;
		}
		$segments = explode(DIRECTORY_SEPARATOR, $this->path);

		$segments = array_map(function ($segment) {
			if (strpos($segment, '.') !== false) {
				$segment = substr($segment, 0, strpos($segment, '.'));
			}

			return Str::slug($segment);
		}, $segments);

		return implode("/", $segments);
	}

}
