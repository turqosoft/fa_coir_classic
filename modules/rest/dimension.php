<?php
//Project List
$app->get('/dimension_list/{closed}', function ($request, $response, $args)
{
    include_once (__DIR__. "/dimension.inc");
    
    $inactive=$args['closed'];
    
    if ($closed!= null && $closed > 0)
    {
        $dimension_list = dimension_list(1);
    } else
    {
        $dimension_list= dimension_list();
    }
    $newResponse = $response->withJson($dimension_list);
    return $newResponse;
});

