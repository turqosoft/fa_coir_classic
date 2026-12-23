<?php
// $path_to_root = "/home/bitnami/htdocs/classiccoirprod";
$path_to_root = "/home/bitnami/htdocs";

require $path_to_root . '/vendor/autoload.php';

require $path_to_root . '/config_db.php';
require $path_to_root . '/email/new_sales_order_email_class.php';
require $path_to_root . '/email/new_sales_order_notes_email_class.php';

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

//Get the BCC Email
$result_bcc = mysqli_query($conn, "SELECT value FROM 0_sys_prefs WHERE name = 'bcc_email'");
$row_bcc = mysqli_fetch_assoc($result_bcc);
$email_bcc = $row_bcc['value'];
//echo "BCC Email#" . $email_bcc, PHP_EOL;

//Get the Email
$result_email = mysqli_query($conn, "SELECT value FROM 0_sys_prefs WHERE name = 'email'");
$row_email = mysqli_fetch_assoc($result_email);
$email = $row_email['value'];
//echo "Email#" . $email, PHP_EOL;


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
        if (strlen($message) > 0 && strlen($email) > 0)
        {
            $mail->addAddress($email);
            $mail->addBCC($email_bcc);
            $mail->Subject = $message;
            $mail->Body = $message;
            
            $mail->headerLine('MIME-Version', '1.0');
            $mail->headerLine('Content-type', 'text/html');
            $mail->headerLine('charset', 'UTF-8');
            
            if($mail->send()) {
                //echo "Email sent!" , PHP_EOL;
                $update_sql = "UPDATE 0_audit_trail SET email=1 WHERE id=" . $row['id'];
                mysqli_query($conn, $update_sql);
            }
        }
    }
}
mysqli_close($conn);