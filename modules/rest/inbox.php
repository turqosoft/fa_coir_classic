<?php
// ------------------------------- Inbox -------------------------------
// Get all requets for approval
$app->get('/approvals/', function ($request, $response, $args)
{
    include_once (__DIR__. "/inbox.inc");
    $approvals = null;
    
    $page=null;
    if ($request->hasHeader('page')) {
        $page = $request->getHeader('page')[0];
    }
    
    if ($page == null) {
        $approvals = approvls_all();
    } else {
        // If page = 1 the value will be 0, if page = 2 the value will be 1, ...
        $from = $page * RESULTS_PER_PAGE;
        $approvals = approvls_all($from);
    }
    
    $newResponse = $response->withJson($approvals);
    return $newResponse;
});
    
// Get a list of requets using multiple filter conditions
$app->put('/approvals_filter', function ($request, $response, $args)
{
    include_once (__DIR__. "/inbox.inc");
    $approvals = null;
    
    $page=null;
    if ($request->hasHeader('page')) {
        $page = $request->getHeader('page')[0];
    }
    
    $transstatus = null;
    $transypes = null;
    $dimension = null;
    $supplier_id = null;
    $customer_id = null;
    
    $data = $request->getParsedBody();
    foreach($data as $item) {
        $transstatus = ($item['transstatus'] != '' ? filter_var($item['transstatus'], FILTER_SANITIZE_STRING) : null);
        
        $transypes = ($item['transypes'] != '' ? filter_var($item['transypes'], FILTER_SANITIZE_STRING) : null);
        $dimension = ($item['dimension'] != '' ? filter_var($item['dimension'], FILTER_SANITIZE_STRING) : null);
        $supplier_id = ($item['supplier_id'] != '' ? filter_var($item['supplier_id'], FILTER_SANITIZE_STRING) : null);
        $customer_id = ($item['customer_id'] != '' ? filter_var($item['customer_id'], FILTER_SANITIZE_STRING) : null);
    }
    
    if ($page == null) {
        $from = 0;
    } else {
        // If page = 1 the value will be 0, if page = 2 the value will be 1, ...
        $from = $page * RESULTS_PER_PAGE;
    }
    $approvals = approvals_filter_form($from, $transstatus, $transypes, $dimension, $supplier_id, $customer_id);
    $newResponse = $response->withJson($approvals);
    return $newResponse;
});




// Get a list of requets in a particular STATUS for approval
$app->get('/approvals_filter/{status}', function ($request, $response, $args)
{
    include_once (__DIR__. "/inbox.inc");
    $approvals = null;
    
    $page=null;
    if ($request->hasHeader('page')) {
        $page = $request->getHeader('page')[0];
    }
    
    $selected_status=$args['status'];
    
    if ($page == null) {
        $approvals = approvls_all();
    } else {
        // If page = 1 the value will be 0, if page = 2 the value will be 1, ...
        $from = $page * RESULTS_PER_PAGE;
        $approvals = approvls_all($from);
    }
    
    $from = null;
    if ($page != nulll)
    {
        $from = $page * RESULTS_PER_PAGE;
    }
    if ($selected_status == null)
    {
        $approvals = approvls_all($from);
    } else 
    {
        $approvals = approvals_filter($selected_status, $from);
    }
    
    $newResponse = $response->withJson($approvals);
    return $newResponse;
});

// Get a particular request for approval
$app->get('/approvals/{id}', function ($request, $response, $args)
{
    include_once (__DIR__. "/inbox.inc");
    $approvals = null;
    
    $selected_id=$args['id'];
    
    if ($selected_id == null) {
        $approvals = approvls_all();
    } else {
        $approvals = get_wf_item($selected_id);
    }
    
    $newResponse = $response->withJson($approvals);
    return $newResponse;
});

//Update single or multiple transactions
$app->put('/update_approvals', function ($request, $response, $args) {
    include_once (__DIR__. "/inbox.inc");
    
    $approval_data = [];
    $data = $request->getParsedBody();
    $count = 1;
    $status = false;
    foreach($data as $item) {
        $approval_data['case_id'] = filter_var($item['case_id'], FILTER_SANITIZE_STRING);
        $approval_data['case_status'] = filter_var($item['case_status'], FILTER_SANITIZE_STRING);
        $approval_data['memo'] = filter_var($item['memo'], FILTER_SANITIZE_STRING);
        $status = update_wf_case($approval_data['case_id'], $approval_data['case_status'], $approval_data['memo']);
        $count++;
    }
    
    $newResponse = $response->withJson($status);
    if ($status == true)
        $newResponse = $newResponse->withStatus(200);
    else 
        $newResponse = $newResponse->withStatus(500);
    return $newResponse;
});

