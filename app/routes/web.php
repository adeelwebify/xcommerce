<?php

use Xcommerce\Core\App;

App::get('/', fn() => App::view('home', ['name' => 'Adeel']));
