<?php

namespace App\Modules\Articles\Listener;

use App\Modules\Articles\Article;
use App\Modules\Articles\ArticleSynchronizer;
use ICanBoogie\ActiveRecord\Model;
use ICanBoogie\Binding\ActiveRecord\Record;
use ICanBoogie\Event\Listener;
use ICanBoogie\HTTP\Responder\WithEvent\BeforeRespondEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use function file_exists;
use function filemtime;

final readonly class SynchronizeOnTheFly
{
	public function __construct(
		#[Autowire(param: 'article_location')]
		private string $article_location,
		#[Autowire(param: 'database_location')]
		private string $database_location,
		private ArticleSynchronizer $synchronizer,
		#[Record(Article::class)]
		private Model $model,
	) {
	}

	#[Listener]
	public function __invoke(BeforeRespondEvent $event): void
	{
		if (!$this->should_update( $database_exists)) {
			return;
		}

		if (!$database_exists) {
			$this->model->install();
		}

		$this->synchronizer->synchronize();
	}

	private function should_update(&$database_exists): bool
	{
		$database_exists = file_exists($this->database_location);

		if (!$database_exists) {
			return true;
		}

		$database_mtime = filemtime($this->database_location);

        if ($database_mtime < filemtime($this->article_location)) {
            return true;
        }

		return false;
	}
}
