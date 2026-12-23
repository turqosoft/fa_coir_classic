<?php
/*
 * Change of SMS service to Adlinks
 */

//$path_to_root = "/home/bitnami/htdocs";
$path_to_root = "/home/bitnami/htdocs/matsnmore-test";
require $path_to_root . '/config_db.php';

require $path_to_root . '/includes/types.inc';
require $path_to_root . '/includes/sysnames.inc';

function sendMessage($senderId, $authKey, $message, $mobileNumber)
{
    //Define route
    //$route = "default";
    $route = "4";
    //Prepare you post parameters
    $postData = array(
        'authkey' => $authKey,
        'mobiles' => $mobileNumber,
        'message' => $message,
        'sender' => $senderId,
        'route' => $route
    );
    
    //API URL
    $url="http://adlinks.websmsc.com/api/sendhttp.php";
    // init the resource
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData
        //,CURLOPT_FOLLOWLOCATION => true
    ));
    //Ignore SSL certificate verification
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    //get response
    $output = curl_exec($ch);
    //Print error if any
    if(curl_errno($ch))
    {
        echo 'error:' . curl_error($ch);
    }
    curl_close($ch);
    return $output;
}

//Your authentication key
$authKey = "1566Ao98dpW8i62Q5d32bbb1";
//Multiple mobiles numbers separated by comma
$mobileNumber = "9841205845";
//Sender ID,While using route4 sender id should be 6 characters long.
$senderId = "CCFERP";
//Your message to send, Add URL encoding here.
$message = urlencode("Test message");

$sendmessage_result = sendMessage($senderId, $authKey, $message, $mobileNumber);

error_log("Result::: " . $sendmessage_result);



