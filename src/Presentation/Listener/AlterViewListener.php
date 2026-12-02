<?php

namespace App\Presentation\Listener;

use App\Presentation\HTTP\ArticleController;
use App\Presentation\HTTP\PageController;
use ICanBoogie\Event\Listener;
use ICanBoogie\Routing\Route;
use ICanBoogie\View\View;

use function ICanBoogie\normalize;
use function ICanBoogie\trim_prefix;

/**
 * Adds a CSS class to the body, named after the route.
 *
 * The controllers have no common parent, and the sender of the event must be a class, hence a listener for each.
 */
final class AlterViewListener
{
	#[Listener]
	public static function on_article(View\AlterEvent $event, ArticleController $sender): void
	{
		self::alter($event);
	}

	#[Listener]
	public static function on_page(View\AlterEvent $event, PageController $sender): void
	{
		self::alter($event);
	}

	private static function alter(View\AlterEvent $event): void
	{
		$route = $event->request->context->get(Route::class);

		$slug = trim_prefix(normalize($route->id ?? $route->action), 'pages-');

		$view = $event->view;
		$view['body_css'] = 'page-' . $slug;
	}
}
