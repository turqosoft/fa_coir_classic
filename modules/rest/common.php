<?php
$app->get('/systypes[/{type}]', function ($request, $response, $args)
{
    global $systypes_array;
    
    if ($args['type']) {
        $ret[] = array(
                $args['type']=> $systypes_array[$args['type']]
        );
        $newResponse = $response->withJson($ret);
    } else {
        $newResponse = $response->withJson($systypes_array);
    }
    return $newResponse;
});

$app->get('/wfstatus[/{status_code}]', function ($request, $response, $args)
{
    global $wf_status_array;
    
    if ($args['status_code']) {
        $ret[] = array(
                $args['status_code']=> $wf_status_array[$args['status_code']]
        );
        $newResponse = $response->withJson($ret);
    } else {
        $newResponse = $response->withJson($wf_status_array);
    }
    return $newResponse;
});
