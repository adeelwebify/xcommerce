<?php

use Xcommerce\Core\App;

$ROOT = dirname(__DIR__) . '/';

require_once $ROOT . 'vendor/autoload.php';

require_once $ROOT . 'app/core/helper.php';

require_once $ROOT . 'app/routes/web.php';


/**
 * App::run should be called after all routes are registered so,
 * that it can find the route and execute the handler
 */
App::run();
