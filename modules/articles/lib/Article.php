<?php

namespace App\Modules\Articles;

use ICanBoogie\ActiveRecord;
use ICanBoogie\ActiveRecord\Property\DateTimePropertySupport;
use ICanBoogie\ActiveRecord\Schema\Boolean;
use ICanBoogie\ActiveRecord\Schema\Character;
use ICanBoogie\ActiveRecord\Schema\Date;
use ICanBoogie\ActiveRecord\Schema\Id;
use ICanBoogie\ActiveRecord\Schema\Index;
use ICanBoogie\ActiveRecord\Schema\Integer;
use ICanBoogie\ActiveRecord\Schema\Serial;
use ICanBoogie\ActiveRecord\Schema\Text;
use ICanBoogie\Binding\Routing\Prototype\UrlTrait;
use ICanBoogie\DateTime;
use ICanBoogie\Routing\Attribute\Name;

use function strip_tags;

/**
 * The name makes the URLs of an article use the actions of `ArticleController`, which is named `articles`.
 */
#[Name('articles')]
#[Index('visibility')]
#[Index('is_highlighted')]
class Article extends ActiveRecord
{
	use UrlTrait;

	/**
	 * The article is discarded and not visible.
	 */
	public const int VISIBILITY_NONE = 0;

	/**
	 * The article is only visible for local development.
	 */
	public const int VISIBILITY_PRIVATE = 1;

	/**
	 * The article is only visible with a direct link.
	 */
	public const int VISIBILITY_PROTECTED = 2;

	/**
	 * The article is public.
	 */
	public const int VISIBILITY_PUBLIC = 3;

	#[Id, Serial]
	public int $article_id;
	#[Character]
	public string $title;
	#[Character(unique: true)]
	public string $slug;
	#[Text]
	public string $body;
	#[Text]
	public string $excerpt;
	#[Character(size: 64, fixed: true)]
	public string $hash;

	#[Date]
    public DateTime $date {
        get => $this->date ??= DateTime::none();
        set(\DateTimeInterface|DateTime|string|null $value) => DateTimePropertySupport::adapt($value);
    }

	/**
	 * @var self::VISIBILITY_*
	 */
	#[Integer(size: Integer::SIZE_TINY)]
	public int $visibility = self::VISIBILITY_NONE;

    #[Boolean]
    public bool $is_highlighted = false;

	public static function assignable(): array
	{
		return [ 'title', 'slug', 'body', 'excerpt', 'hash', 'visibility', 'is_highlighted' ];
	}

	/**
	 * Returns a four-digit year.
	 */
	public int $year
	{
		get => $this->date->year;
	}

	/**
	 * Returns a two-digit month.
	 */
	public string $month
	{
		get => $this->date->format('m');
	}

	public string $safe_title
	{
		get => strip_tags($this->title);
	}

	/**
	 * @inheritdoc
	 */
	public function create_validation_rules(): array
	{
		return [

			'title' => 'required',
			'slug' => 'required',
			'body' => 'required',
			'excerpt' => 'required',
			'hash' => 'required',
			'visibility' => 'min:0;max:3',

		];
	}
}
