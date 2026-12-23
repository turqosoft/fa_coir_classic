<?php
// DIC configuration

$container = $app->getContainer();

// view renderer
$container['renderer'] = function ($c) {
    $settings = $c->get('settings')['renderer'];
    return new Slim\Views\PhpRenderer($settings['template_path']);
};

// monolog
$container['logger'] = function ($c) {
    $settings = $c->get('settings')['logger'];
    $logger = new Monolog\Logger($settings['name']);
    $logger->pushProcessor(new Monolog\Processor\UidProcessor());
    $logger->pushHandler(new Monolog\Handler\StreamHandler($settings['path'], $settings['level']));
    return $logger;
};

//Custom Not Allowed handler
//YIS::Added::02082017::https://www.slimframework.com/docs/handlers/not-allowed.html
$container['notAllowedHandler'] = function ($c) {
    return function ($request, $response, $methods) use ($c) {
        return $c['response']
        ->withStatus(405)
        ->withHeader('Allow', implode(', ', $methods))
        ->withHeader('Content-type', 'text/html')
        ->write('Method must be one of: ' . implode(', ', $methods));
    };
};

//YIS::Added::02082017::https://www.slimframework.com/docs/handlers/not-found.html
//Override the default Not Found Handler
$c['notFoundHandler'] = function ($c) {
    return function ($request, $response) use ($c) {
        return $c['response']
        ->withStatus(404)
        ->withHeader('Content-Type', 'text/html')
        ->write('Page not found');
    };
};

