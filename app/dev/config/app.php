<?php

use ICanBoogie\AppConfigBuilder;

return fn(AppConfigBuilder $config) => $config
	->use_config_caching(false);
