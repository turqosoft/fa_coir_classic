<?php
    // ------------------------------- Inventory Movements -------------------------------
    // Get Inventory Movement Types
    $app->get('/movementtypes/', function ($request, $response, $args)
    {
        include_once (__DIR__. "/inventory.inc");
        $movementtypes = inventory_movementstype_all();
        $newResponse = $response->withJson($movementtypes);
        return $newResponse;
    });
    
    // Get Inventory Items
    $app->get('/inventory/{from}', function ($request, $response, $args)
    {
        $from = $args['from'];
        if ($from == null) $from = 0;
        include_once (__DIR__. "/inventory.inc");
        $inventory = inventory_all($from);
        $newResponse = $response->withJson($inventory);
        return $newResponse;
    });
    