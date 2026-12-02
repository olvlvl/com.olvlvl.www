<?php

namespace App\Presentation\HTTP;

use App\Modules\Articles\Article;
use ICanBoogie\ActiveRecord\Model;
use ICanBoogie\Binding\ActiveRecord\Record;
use ICanBoogie\HTTP\NotFound;
use ICanBoogie\HTTP\RedirectResponse;
use ICanBoogie\HTTP\Request;
use ICanBoogie\HTTP\Response;
use ICanBoogie\HTTP\Status;
use ICanBoogie\Routing\Attribute\Get;
use ICanBoogie\Routing\Attribute\Name;
use ICanBoogie\View\ViewConfigurator;
use ICanBoogie\View\ViewProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use function array_merge;
use function count;
use function html_entity_decode;
use function reset;
use function str_replace;
use function strip_tags;

/**
 * The name is the one of the actions (`articles:show`) that the stylesheet relies on, through the class of the body.
 */
#[Name('articles')]
final readonly class ArticleController
{
	private const int CONTINUE_READING_COUNT = 3;

	/**
	 * @param Model<Article> $model
	 */
	public function __construct(
		private ViewProvider $view_provider,
		#[Record(Article::class)]
		private Model $model,
		#[Autowire(param: 'articles.minimum_visibility.show')]
		private int $min_visibility_show,
		#[Autowire(param: 'articles.minimum_visibility.list')]
		private int $min_visibility_list,
	) {
	}

	#[Get('/')]
	public function list(Request $request): Response
	{
		$articles = $this->model
			->where('visibility >= ?', $this->min_visibility_list)
			->order('-date');

		$view = $this->view_provider->view(
			$this,
			content: $articles,
			locals: [
				'page_title' => 'Olivier Laviale',
				'document_title' => 'Olivier Laviale, Staff Engineer',
				'nav_link' => 'articles',
			],
		);

		return CachedResponse::from($view, $request);
	}

	#[Get('/highlights.html')]
	public function highlights(Request $request): Response
	{
		$articles = $this->model
			->where('visibility >= ?', $this->min_visibility_list)
			->and("is_highlighted = true")
			->order('-date');

		$view = $this->view_provider->view(
			$this,
			content: $articles,
			locals: [
				'page_title' => 'Olivier Laviale',
				'document_title' => 'Olivier Laviale, Staff Engineer',
				'nav_link' => 'highlights',
			],
			configure: fn(ViewConfigurator $view) => $view->template('articles/list'),
		);

		return CachedResponse::from($view, $request);
	}

	/**
	 * @throws NotFound
	 */
	#[Get("/<year:\d{4}>-<month:\d{2}>-:slug.html")]
	public function show(Request $request, string $year, string $month, string $slug): Response
	{
		$article = $this->find_one($year, $month, $slug);

		$view = $this->view_provider->view(
			$this,
			content: $article,
			locals: [
				'page_title' => $article->title,
				'og_url' => $article->url,
				'og_description' => $this->format_description($article->excerpt),
				'continue_reading' => $this->find_continue_reading($article),
			],
		);

		return CachedResponse::from($view, $request);
	}

	/**
	 * @throws NotFound
	 */
	private function find_one(string $year, string $month, string $slug): Article
	{
		return $this->model
			->where('visibility >= ?', $this->min_visibility_show)
			->and('strftime("%Y", `date`) = ? AND strftime("%m", `date`) = ? AND slug = ?', $year, $month, $slug)
			->one ?: throw new NotFound();
	}

	/**
	 * @return iterable<Article>
	 */
	private function find_continue_reading(Article $record): iterable
	{
		$articles = $this->model
			->where('visibility >= ?', $this->min_visibility_list)
			->and('{primary} != ? AND date < ?', $record->article_id, $record->date)
			->order('-date')
			->take(self::CONTINUE_READING_COUNT)
			->all;

		$more = self::CONTINUE_READING_COUNT - count($articles);

		if ($more) {
			$articles = array_merge(
				$articles,
				$this->model
					->where('visibility >= ?', $this->min_visibility_list)
					->order('-date')
					->take($more)
					->all,
			);
		}

		return $articles;
	}

	/**
	 * @throws NotFound
	 */
	#[Get("/<year:\d{4}>-<month:\d{2}>-:slug")]
	public function show_redirect(string $year, string $month, string $slug): RedirectResponse
	{
		$record = $this->find_one($year, $month, $slug);

		return new RedirectResponse($record->url, Status::MOVED_PERMANENTLY);
	}

	#[Get("/index.atom")]
	public function feed(Request $request): Response
	{
		$articles = $this->model
			->where('visibility >= ?', $this->min_visibility_list)
			->take(20)
			->order('-date')
			->all;

		/* @var Article $first_article */
		$first_article = reset($articles);

		$view = $this->view_provider->view(
			$this,
			content: $articles,
			locals: [
				'updated' => $first_article->date,
			],
			configure: fn(ViewConfigurator $view) => $view
				->layout('feed')
				->content_type('application/atom+xml; charset=UTF-8'),
		);

		return CachedResponse::from($view, $request, '+1 week');
	}

	private function format_description(string $excerpt): string
	{
		return str_replace("\n", " ", html_entity_decode(strip_tags($excerpt)));
	}
}
