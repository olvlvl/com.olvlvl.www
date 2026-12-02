<?php

use ICanBoogie\Binding\Routing\Prototype\UrlMethod;
use ICanBoogie\Prototype\ConfigBuilder;

return fn(ConfigBuilder $config) => UrlMethod::bind($config);
