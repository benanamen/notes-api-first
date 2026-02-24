<?php
// public/index.php
require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Application;

// Create and run the application
$app = new Application();
$app->run();
