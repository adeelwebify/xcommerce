<?php

$ROOT = dirname(__DIR__) . '/';

require_once $ROOT . 'app/core/helper.php';

$routes = include($ROOT . '/app/routes/web.php');

dd($routes);