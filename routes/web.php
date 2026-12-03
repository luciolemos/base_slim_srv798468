<?php

use App\Controllers\HomeController;
use Slim\App;

return function (App $app, HomeController $controller): void {
    $app->get('/', [$controller, 'home']);
    $app->get('/favicon.ico', [$controller, 'favicon']);
    $app->get('/privacidade', [$controller, 'privacy']);
    $app->post('/contato', [$controller, 'contact']);
};
