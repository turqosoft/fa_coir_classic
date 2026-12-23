<?php
$path_to_root = "/home/bitnami/htdocs";
// $path_to_root = "/home/bitnami/htdocs/classiccoirprod";
//$path_to_root = "/Users/roshrnair/eclipseworkspace/Classic_Dev_v22-12";

require $path_to_root . '/vendor/autoload.php';

require $path_to_root . '/config_db.php';

require $path_to_root . '/includes/types.inc';

require $path_to_root . '/email/new_sales_order_email_class.php';
require $path_to_root . '/email/new_sales_order_notes_email_class.php';


require $path_to_root . '/includes/db/comments_db.inc';

define('TB_PREF', '0_');


$mail = new PHPMailer;
$mail->isSMTP();
$mail->setFrom($smtp_sentfrom_email, $smtp_sentfrom_name);

//$mail->addAddress('roshrnair@yuktiinfosys.com', 'Rosh Nair');
$mail->Username = $smtp_user;
$mail->Password = $smtp_password;
$mail->Host = $smtp_host;
$mail->Port = $smtp_port;

$mail->SMTPAuth = true;
$mail->SMTPSecure = 'ssl';
$mail->isHTML(true);

// Create connection
$conn = mysqli_connect($hostname, $username, $password, $db);


// Check connection
if (!$conn) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT * FROM 0_emailer WHERE sent = 'N'";
$result = mysqli_query($conn, $sql);

$to_address = '';
if (mysqli_num_rows($result) > 0) {
    //Get the list of email ids to send the email
    //$email_sql = "SELECT email FROM 0_users WHERE rold_id = 10";//All sub-admins
    $email_sql = "SELECT email FROM 0_users WHERE role_id = 10";//All sub-admins
    $result_email = mysqli_query($conn, $email_sql);
    $separator='';
    while($row_email = mysqli_fetch_assoc($result_email)) {
        $to_address .= $separator;
        $to_address .= $row_email["email"];
        $separator = ",";
    }
    
    while($row = mysqli_fetch_assoc($result)) {
        $id = $row["id"];
        $trans_no = $row["trans_no"];
        $type = $row["type"];
        $action = $row["action"];
        $user = $row["user"];
        $stamp = $row["stamp"];
        $sent = $row["sent"];
        
        if ($action == 0) {
            $action_description = "Unknown";
        } else if ($action == 1) {
            $action_description = "New";
        } else if ($action == 2) {
            $action_description = "Update";
        } else if ($action == 3) {
            $action_description = "Delete";
        } else if ($action == 4) {
            $action_description = "Notes";
        }
        
        
        //Get the user name
        $user_sql = "SELECT real_name FROM 0_users WHERE id = " . $user;
        $user_result = mysqli_query($conn, $user_sql);
        $user = mysqli_fetch_assoc($user_result);
        $user_name = $user["real_name"];
        
        if ($type == ST_SALESORDER && $action == 4)
        {
            $email = new NewSalesOrderNotesEmail($trans_no, $type, $action, $user);
        }
        else if ($type == ST_SALESORDER)
        {
            $email = new NewSalesOrderEmail($trans_no, $type, $action, $user);
        } else 
        {
            $message = $action_description . "  " . $type_description . " by " . $user_name . ". Transaction#" . $trans_no;
            $type_description = "Order";
        }
        
        $mail->addAddress($email->get_receipiants());
        $mail->Subject = $email->get_subject();
        $mail->Body = $email->get_html_content();
        
        $mail->headerLine('MIME-Version', '1.0');
        $mail->headerLine('Content-type', 'text/html');
        $mail->headerLine('charset', 'UTF-8');
        
        if($mail->send()) {
            $trans_update_sql = "UPDATE 0_emailer SET sent = 'Y', message = 'Email sent' WHERE id = " . $id;
            mysqli_query($conn, $trans_update_sql);
            echo "Email sent!" , PHP_EOL;
        } else {
            $trans_update_sql = "UPDATE 0_emailer SET message = 'Email not sent' WHERE id = " . $id;
            mysqli_query($conn, $trans_update_sql);
            echo "Email not sent. " , $mail->ErrorInfo , PHP_EOL;
        }
    }
}

mysqli_close($conn);

