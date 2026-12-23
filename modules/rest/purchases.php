<?php
//Supplier List
$app->get('/supplier_list/{inactive}', function ($request, $response, $args)
{
    include_once (__DIR__. "/purchases.inc");
    
    $inactive=$args['inactive'];
    
    if ($inactive != null && $inactive > 0)
    {
        $supplier_list = supplier_list(1);
    } else
    {
        $supplier_list= supplier_list();
    }
    $newResponse = $response->withJson($supplier_list);
    return $newResponse;
});

