<?php
// Application middleware

// e.g: $app->add(new \Slim\Csrf\Guard);

// API Login Hook
$app->add(function ($request, $response, $next) {
    //$response->getBody()->write('<br>BEFORE::Logging In...');
    
    //Permission checking example available at
    //https://www.slimframework.com/docs/objects/request.html#the-request-headers
    
    if ($request->hasHeader('X-USER')) {
        $user = $request->getHeader('X-USER')[0];
    }
    if ($request->hasHeader('X-PASSWORD')) {
        $password= $request->getHeader('X-PASSWORD')[0];
    }
    if ($request->hasHeader('X-COMPANY')) {
        $company= $request->getHeader('X-COMPANY')[0];
    }
    
    //Hard coded for development only
//     $company = 0;
//     $user = 'admin';
//     $password = 'demo';//Login failure not handled properly
    
    if ($user != null && $password != null && $company != null) {
        //error_log(sprintf(_("YIS::index.php::add()::Logging In User - %s , Company - %s, Password - %s"), $user, $company, $password));
        $succeed = $_SESSION["wa_current_user"]->login($company, $user, $password, 1);
    } else {
        $succeed = false;
    }
    
    if (!$succeed)
    {
        error_log("middleware.php::Login::Failed");
    }
    
    if(!$succeed){
        $response->getBody()->write('Failed Login');
        $newResponse = $response->withStatus(403);
        $newResponse = $newResponse->withHeader('Reason', 'Invalid Credentials');
        return $newResponse;
    } else {
        //$response->getBody()->write('<br>BEFORE::Logged In...');
    }
    
   // error_log(sprintf(_("YIS::index.php::add()::Before ***:: %s "), "Loggin in.. in the REST Before"));
    $response = $next($request, $response);
    return $response;
});
    
