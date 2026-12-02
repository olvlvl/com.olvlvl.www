<?php

use ICanBoogie\Event\ConfigBuilder;

return fn(ConfigBuilder $config) => $config
	->enable_discovery();
