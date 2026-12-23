<?php
$app->get('/sales_get/{id}/{type}', function ($request, $response, $args)
{
    include_once (__DIR__. "/sales.inc");
    $sales_order= null;
    
    $selected_type=$args['type'];
    $selected_id=$args['id'];
    
    if ($selected_id == null) {
        $newResponse = $newResponse->withStatus(404);
    } else {
        $sales_order = sales_get($selected_id, $selected_type);
        $newResponse = $response->withJson($sales_order);
    }
    
    return $newResponse;
});

//Customer List
$app->get('/customer_list/{inactive}', function ($request, $response, $args)
{
    include_once (__DIR__. "/sales.inc");
    
    $inactive=$args['inactive'];
    
    if ($inactive != null && $inactive > 0)
    {
        $customer_list = customer_list(1);
    } else 
    {
        $customer_list = customer_list();
    }
    $newResponse = $response->withJson($customer_list);
    return $newResponse;
});


