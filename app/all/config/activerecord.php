<?php

use App\Modules\Articles\Article;
use ICanBoogie\ActiveRecord\Config;
use ICanBoogie\ActiveRecord\ConfigBuilder;

return fn(ConfigBuilder $config) => $config
	->add_connection(Config::DEFAULT_CONNECTION_ID, 'sqlite:var/db.sqlite')
	->add_record(Article::class);
