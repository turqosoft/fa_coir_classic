<?php
$path_to_root = "../..";

global $security_areas, $security_groups, $security_headings, $path_to_root, $db, $db_connections, $systypes_array;

$page_security = 'SA_CREATECOMPANY';

include_once (__DIR__. "/session-custom.inc");
include_once ($path_to_root . "/includes/sysnames.inc");

if (PHP_SAPI == 'cli-server') {
    // To help the built-in PHP dev server, check if the request was actually for
    // something which should probably be served as a static file
    $url  = parse_url($_SERVER['REQUEST_URI']);
    $file = __DIR__ . $url['path'];
    if (is_file($file)) {
        return false;
    }
}

require __DIR__ . '/../../vendor/autoload.php';

session_start();

define("RESULTS_PER_PAGE", 10);

// Instantiate the app
$settings = require __DIR__ . '/settings.php';
$app = new \Slim\App($settings);

// Set up dependencies
require __DIR__ . '/dependencies.php';

// Register middleware
require __DIR__ . '/middleware.php';

// Register routes
require __DIR__ . '/routes.php';

$app->get('/ping/', function (Request $request, Response $response) {
    $response->getBody()->write("Hello from Yukti ERP");
    
    return $response;
});
    

// Run app
$app->run();
