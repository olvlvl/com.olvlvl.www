<?php

namespace App\Presentation\HTTP;

use ICanBoogie\HTTP\Request;
use ICanBoogie\HTTP\Response;
use ICanBoogie\View\View;

/**
 * Turns a view into a response that anyone may cache.
 */
final class CachedResponse
{
	public static function from(View $view, Request $request, string $expires = '+3 hour'): Response
	{
		$response = $view->into_response($request);
		$response->headers->cache_control = 'public';
		$response->expires = $expires;

		return $response;
	}
}
