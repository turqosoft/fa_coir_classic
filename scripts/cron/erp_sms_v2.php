<?php
/*
 * Change of SMS service to Adlinks
 * 19122021::Change of SMS template
 * 21122021::Action based DLT_TE_ID
 */
$path_to_root = "/home/ubuntu/apps/classiccoir";
// $path_to_root = "/home/bitnami/htdocs";
//$path_to_root = "/home/bitnami/htdocs/classicuat";
require $path_to_root . '/config_db.php';

require $path_to_root . '/includes/types.inc';
require $path_to_root . '/includes/sysnames.inc';

// Create connection
$conn = mysqli_connect($hostname, $username, $password, $db);

// Check connection
if (!$conn) {
    die("Connection failed: " . $conn->connect_error);
}

global $systypes_array;
global $audit_actions_array;

function sendMessage($conn, $senderId, $authKey, $message, $mobileNumber, $route="4", $country, $dltteid)
{
    //Define route
    //$route = "default";
    //$route = "4";//Transactional
    //Prepare you post parameters
    $postData = array(
        'authkey' => $authKey,
        'mobiles' => $mobileNumber,
        'message' => $message,
        'sender' => $senderId,
        'route' => $route,
        'country' => $country,
        'DLT_TE_ID' => $dltteid
    );
    
    $url = "http://adlinks.websmsc.com/api/sendhttp.php?";
    $url .= "authkey=" . $authKey;
    $url .= "&mobiles=".$mobileNumber;
    $url .= "&message=".urlencode($message);
    $url .= "&sender=".$senderId;
    $url .= "&route=".$route;
    $url .= "&country=".$country;
    $url .= "&DLT_TE_ID=".$dltteid;
    
    
    //$url = "http://adlinks.websmsc.com/api/postsms.php";
    //API URL
//     $url="http://adlinks.websmsc.com/api/sendhttp.php";
    // init the resource
    $ch = curl_init();
//     curl_setopt_array($ch, array(
//         CURLOPT_URL => $url,
//         CURLOPT_RETURNTRANSFER => true,
//         CURLOPT_POST => true,
//         CURLOPT_POSTFIELDS => $postData
//         //,CURLOPT_FOLLOWLOCATION => true
//     ));
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true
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
//     echo $output;
    log_message($conn, $url, $output);
    
    return $output;
}

function log_message($conn, $message, $result)
{
    $sql = "INSERT INTO 0_message_log (message, result) VALUES (" . $message . "," . $result . ")";
    mysqli_query($conn, $sql);
}


//Get the data to send SMS
// $sql = "SELECT at.id, tmm.mobile, at.trans_no, at.user, at.stamp, at.gl_date, at.fiscal_year, at.action, at.type 
//     FROM 0_text_message_management tmm, 0_audit_trail at 
//     WHERE tmm.trans_type=at.type 
//     AND tmm.action=at.action AND at.stamp > tmm.updated_on
//     AND at.sms=0";
$sql = "SELECT at.id, tmm.mobile, at.trans_no, at.user, at.stamp, at.gl_date, at.fiscal_year, at.action, at.type
    FROM 0_text_message_management tmm, 0_audit_trail at
    WHERE tmm.trans_type=at.type
    AND tmm.action=at.action AND at.sms=0 AND at.stamp > '2022-06-20 00:00:00'";


// echo "Query#" . $sql, PHP_EOL;
$result = mysqli_query($conn, $sql);

if($result === FALSE) {
    die(mysqli_error($conn));
}

// echo "Row Count::: " . mysqli_num_rows($result), PHP_EOL;

$msg_count = 0;
if (mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        
        $user_sql = "SELECT real_name FROM 0_users WHERE id = " . $row['user'];
        $result_user_sql = mysqli_query($conn, $user_sql);
        $row_user_sql = mysqli_fetch_assoc($result_user_sql);
        $user_name = $row_user_sql['real_name'];
        
        
        $sql = "SELECT * FROM 0_refs WHERE type=".$row['type']." AND id=".$row['trans_no'];
        $ref_result = mysqli_query($conn, $sql);
        if (mysqli_num_rows($ref_result) > 0)
        {
            $row_ref = mysqli_fetch_assoc($ref_result);
            $reference = $row_ref['reference'];
        } else $reference = '';
        
        //$sales_order = sales_order($conn, $row['trans_no'], $row['type']);
        $action_dltteid = $dltteid;
        if ($audit_actions_array[$row['action']] == _("NEW")) {
            $action_dltteid = $new_dltteid;
        } else if ($audit_actions_array[$row['action']] == _("MODIFY")) {
            $action_dltteid = $modify_dltteid;
        } else if ($audit_actions_array[$row['action']] == _("DELETE")) {
            $action_dltteid = $delete_dltteid;
        }
        
        $msg = $audit_actions_array[$row['action']] . " - ";
        $msg .= $systypes_array[$row['type']] . " Number: " . $row['trans_no'];
        $ref = 'NA';
        if (strlen($reference) > 0)
        {
            $msg .= "/Ref:" . $reference;
            $ref = "/Ref:" . $reference;
        }
        $msg .= " By: " . $user_name . " - Classic Coir";
        
        $format = '%s - %s Number: %s By: %s - Classic Coir';
        $msg = sprintf($format, $audit_actions_array[$row['action']], $systypes_array[$row['type']], $ref, $user_name);
        
//         echo "Message Count : " . $msg_count++, PHP_EOL;
        //$admin_mobile = ",9841205845";
        $admin_mobile = "";
        
        //echo "Message::: " . $msg, PHP_EOL;
        if (strlen($msg) > 0 && strlen($row['mobile']) > 0)
        {
            //Way2SMS Call
            //$sendmessage_result = sendMessage($conn, $way2sms_id, $way2sms_user, $way2sms_password, $msg, $row['mobile'].$admin_mobile);
            //Adlinks SMS call
            $sendmessage_result = sendMessage($conn, $senderId, $authKey, $msg, $row['mobile'].$admin_mobile, $route, $country, $action_dltteid);
//             echo "Sending Message::: " . $sendmessage_result, PHP_EOL;
            $update_sql = "UPDATE 0_audit_trail SET sms=1, sms_result=' . $sendmessage_result . ' WHERE id=" . $row['id'];
            mysqli_query($conn, $update_sql);
        }
    }
}

mysqli_close($conn);

function get_purchase_order_info($conn, $order_no)
{
    $sql = "SELECT 0_purch_orders.*, 0_suppliers.supp_name,  
        0_suppliers.supp_account_no,0_suppliers.tax_included,0_suppliers.gst_no AS tax_id,
   		0_suppliers.curr_code, 0_suppliers.payment_terms, 0_locations.location_name,
   		0_suppliers.address, 0_suppliers.contact, 0_suppliers.tax_group_id
		FROM 0_purch_orders, 0_suppliers, 0_locations
		WHERE 0_purch_orders.supplier_id = 0_suppliers.supplier_id
		AND 0_locations.loc_code = into_stock_location
		AND 0_purch_orders.order_no = ".$order_no;
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($result);
}
function get_so_header ($conn, $order_no, $trans_type)
{
    $sql = "SELECT sorder.*, " . "cust.name, " . "cust.curr_code, " .
            "cust.address, " . "loc.location_name, " . "cust.discount, " .
            "stype.sales_type, " . "stype.id AS sales_type_id, " .
            "stype.tax_included, " . "stype.factor, " . "ship.shipper_name, " .
            "tax_group.name AS tax_group_name , " .
            "tax_group.id AS tax_group_id, " . "cust.tax_id, " .
            "areas.description AS area 
            FROM 0_sales_orders sorder 
            LEFT JOIN 0_shippers ship ON  ship.shipper_id = sorder.ship_via,0_debtors_master cust,
            0_sales_types stype, 0_tax_groups tax_group, 0_cust_branch branch,
            0_locations loc,0_areas areas
	WHERE sorder.order_type=stype.id
		AND branch.branch_code = sorder.branch_code
		AND branch.tax_group_id = tax_group.id
		AND areas.area_code = branch.area
		AND sorder.debtor_no = cust.debtor_no
		AND loc.loc_code = sorder.from_stk_loc
		AND sorder.trans_type = " . $trans_type . "
		AND sorder.order_no = " . $order_no;
    
    // error_log(sprintf(_("YIS::sales_order_db.inc::get_so_header()::SQL::%s "), $sql));
    
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($result);
}


function sales_order($conn, $trans_no, $trans_type)
{
    switch ($trans_type)
    {
        case 32://ST_SALESQUOTE
        case 30://ST_SALESORDER
        case 10://ST_SALESINVOICE
        case 11://ST_CUSTCREDIT
        case 12://ST_CUSTPAYMENT
        case 13://ST_CUSTDELIVERY
            return "NA";
            break;
        case 18://ST_PURCHORDER
            $po = get_purchase_order_info($conn, $trans_no);
            if ($po['sales_order'] > 0)
            {
                $so = get_so_header($conn, $po['sales_order'], 30);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        case 22://ST_SUPPAYMENT
        case 21://ST_SUPPCREDIT
        case 20://ST_SUPPINVOICE
        case 25://ST_SUPPRECEIVE
            return "NA";
            break;
        case 47://ST_SERVICEORDER
            $seo = get_service_order_info($conn, $trans_no);
            if ($seo['sales_order'] > 0)
            {
                $so = get_so_header($conn, $seo['sales_order'], ST_SALESORDER);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        case 26://ST_WORKORDER
            $wo = get_work_order($trans_no);
            if ($wo['sales_order_id'] > 0)
            {
                $so = get_so_header($conn, $wo['sales_order_id'], ST_SALESORDER);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        case 49://ST_SOISSUE
            $so_issue = get_service_order_issue($trans_no);
            $so_info = get_service_order_info($conn, $so_issue['order_no']);
            $sales_orer = $so_info['sales_order'];
            if ($sales_orer > 0)
            {
                $so = get_so_header($conn, $sales_orer, ST_SALESORDER);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        default:
            return "NA";
    }
}

function get_service_order_info($conn, $order_no)
{
    $sql = "SELECT 0_service_orders.*, 0_suppliers.supp_name, 
        0_suppliers.supp_account_no,0_suppliers.tax_included,0_suppliers.gst_no AS tax_id,
   		0_suppliers.curr_code, 0_suppliers.payment_terms, 0_locations.location_name,
   		0_suppliers.address, 0_suppliers.contact, 0_suppliers.tax_group_id
		FROM 0_service_orders, 0_suppliers, 0_locations
		WHERE 0_service_orders.supplier_id = 0_suppliers.supplier_id
		AND 0_locations.loc_code = into_stock_location
		AND 0_service_orders.order_no = '".$order_no . "'";
//         error_log(sprintf(_("YIS::so_db.inc::get_service_order_info()::SQL::: %s"), $sql));
        
        $result = mysqli_query($conn, $sql);
        return mysqli_fetch_assoc($result);
}

