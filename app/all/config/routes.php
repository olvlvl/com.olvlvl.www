<?php

use ICanBoogie\Routing\ConfigBuilder;

return fn(ConfigBuilder $config) => $config
	->enable_discovery();
