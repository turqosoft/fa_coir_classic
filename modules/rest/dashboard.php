<?php
$app->get('/top_customers/', function ($request, $response, $args)
{
    include_once (__DIR__. "/dashboard.inc");
    
    $top_customers = top_customers();
    
    if (sizeof($top_customers) == 0) {
        $newResponse = $newResponse->withStatus(404);
    } else {
        $newResponse = $response->withJson($top_customers);
    }
    
    return $newResponse;
});

$app->get('/top_suppliers/', function ($request, $response, $args)
{
    include_once (__DIR__. "/dashboard.inc");
    
    $top_suppliers= top_suppliers();
    
    if (sizeof($top_suppliers) == 0) {
        $newResponse = $newResponse->withStatus(404);
    } else {
        $newResponse = $response->withJson($top_suppliers);
    }
    
    return $newResponse;
});

$app->get('/overdue_sales_invoices/', function ($request, $response, $args)
{
    include_once (__DIR__. "/dashboard.inc");
    
    $overdue_sales_invoices= overdue_sales_invoices();
    
    if (sizeof($overdue_sales_invoices) == 0) {
        $newResponse = $newResponse->withStatus(404);
    } else {
        $newResponse = $response->withJson($overdue_sales_invoices);
    }
    
    return $newResponse;
});

$app->get('/overdue_purchase_invoices/', function ($request, $response, $args)
{
    include_once (__DIR__. "/dashboard.inc");
    
    $overdue_purchase_invoices= overdue_purchase_invoices();
    
    if (sizeof($overdue_purchase_invoices) == 0) {
        $newResponse = $newResponse->withStatus(404);
    } else {
        $newResponse = $response->withJson($overdue_purchase_invoices);
    }
    
    return $newResponse;
});

