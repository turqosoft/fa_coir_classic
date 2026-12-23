<?php

// Register functional routes

require __DIR__ . '/common.php';

require __DIR__ . '/inventory.php';

require __DIR__ . '/inbox.php';

require __DIR__ . '/sales.php';

require __DIR__ . '/purchases.php';

require __DIR__ . '/dimension.php';

require __DIR__ . '/dashboard.php';

// Routes

$app->get('/hello/{name}', function ($request, $response, $args) {
    $name = $request->getAttribute('name');
    $response->getBody()->write("Hello " . $args['name']);
    
    return $response;
});
    