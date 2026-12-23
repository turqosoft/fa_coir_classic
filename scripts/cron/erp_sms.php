<?php
// $path_to_root = "/home/bitnami/htdocs/classiccoirprod";
$path_to_root = "/home/bitnami/htdocs";
//Reference
//https://github.com/kingster/Way2SMS-API

/*
 * Parameters
uid = LOGIN_ID ( Your Login ID [either nickname or 10 Digit mobile no] )
pwd = PASSWORD ( Your Login Password )
phone = 10 Digit Mobile number. Incase of multiple numbers then numbers separated by comma (,)
msg = Your Message.
 */

require $path_to_root . '/config_db.php';
require $path_to_root . '/sms/way2sms-api.php';

$client = new WAY2SMSClient();
$client->login($way2sms_id, $way2sms_password);


// Create connection
$conn = mysqli_connect($hostname, $username, $password, $db);

// Check connection
if (!$conn) {
    die("Connection failed: " . $conn->connect_error);
}

//Get the mobile number to send SMS to
$result_mobile = mysqli_query($conn, "SELECT value FROM 0_sys_prefs WHERE name = 'fax'");
$row_mobile = mysqli_fetch_assoc($result_mobile);
$sms_mobile = $row_mobile['value'];
//echo "Mobile#" . $sms_mobile, PHP_EOL;

$sql = "SELECT * FROM 0_audit_trail WHERE sms = 0 AND type in (30) AND stamp > DATE_SUB(now(), INTERVAL 5 MINUTE)";
//echo "Query#" . $sql, PHP_EOL;
$result = mysqli_query($conn, $sql);

$to_address = '';
if (mysqli_num_rows($result) > 0) {
    //echo "Record Count#" . mysqli_num_rows($result), PHP_EOL;
    while($row = mysqli_fetch_assoc($result)) {
        if ($row['type'] == 30)//Sales Order
        {
            //Get the sales order reference
            $so_sql = "SELECT reference FROM 0_sales_orders WHERE order_no = " . $row['trans_no'] . " AND trans_type =  30";
            $result_so_sql = mysqli_query($conn, $so_sql);
            $row_so_sql = mysqli_fetch_assoc($result_so_sql);
            $so_reference = $row_so_sql['reference'];
            
            $user_sql = "SELECT real_name FROM 0_users WHERE id = " . $row['user'];
            $result_user_sql = mysqli_query($conn, $user_sql);
            $row_user_sql = mysqli_fetch_assoc($result_user_sql);
            $user_name = $row_user_sql['real_name'];
            
            
            if ($row['action'] == 1)
            {
                $message = "New Sales Order Created : " . $so_reference . " By " . $user_name;
            } else if ($row['action'] == 2) {
                $message = "Sales Order Modified : " . $so_reference . " By " . $user_name;
            } else if ($row['action'] == 3) {
                $message = "Sales Order Deleted : " . $so_reference . " By " . $user_name;
            }
            //echo "Message#" . $message, PHP_EOL;
        }
        if (strlen($message) > 0 && strlen($sms_mobile) > 0)
        {
            $client->send($sms_mobile, $message);
            //echo "SMS sent!" , PHP_EOL;
            $update_sql = "UPDATE 0_audit_trail SET sms=1 WHERE id=" . $row['id'];
            mysqli_query($conn, $update_sql);
        }
    }
}
mysqli_close($conn);
$client->logout();