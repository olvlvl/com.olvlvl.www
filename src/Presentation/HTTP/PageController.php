<?php

namespace App\Presentation\HTTP;

use App\Application\Markdown;
use ICanBoogie\HTTP\Request;
use ICanBoogie\HTTP\Response;
use ICanBoogie\Routing\Attribute\Get;
use ICanBoogie\Routing\Attribute\Name;
use ICanBoogie\View\ViewConfigurator;
use ICanBoogie\View\ViewProvider;

use function file_get_contents;

/**
 * The name is the one of the actions (`pages:me`) that the stylesheet relies on, through the class of the body.
 */
#[Name('pages')]
final readonly class PageController
{
	private const PAGES = "content/pages";

	public function __construct(
		private ViewProvider $view_provider,
		private Markdown $markdown
	) {
	}

	#[Get("/resume.html")]
	public function me(Request $request): Response
	{
		$view = $this->view_provider->view(
			$this,
			content: $this->render_markdown(self::PAGES . '/resume.md'),
			locals: [
				'page_title' => "Olivier Laviale",
				'document_title' => "Olivier Laviale, Staff Engineer",
				'nav_link' => 'resume',
			],
			configure: fn(ViewConfigurator $view) => $view->template('page/show'),
		);

		return CachedResponse::from($view, $request);
	}

	private function render_markdown(string $filename): string
	{
		return $this->markdown->text(file_get_contents($filename));
	}
}
