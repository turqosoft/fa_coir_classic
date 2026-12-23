<?php
$path_to_root = "/home/bitnami/htdocs/classic-uat";

require $path_to_root . '/vendor/autoload.php';

$mail = new PHPMailer;
$mail->isSMTP();
$mail->setFrom('info@yuktiapps.com', 'Rosh Nair');

//$mail->addAddress('roshrnair@yuktiinfosys.com', 'Rosh Nair');
$mail->Username = 'AKIAIIBJDPX3CWECTEHA';
$mail->Password = 'AisQoDtkQKty4EKkgqnnrGiRNFg/7Jgiqa+AA2rddDRs';
$mail->Host = 'email-smtp.us-east-1.amazonaws.com';
$mail->Port = 465;

$mail->SMTPAuth = true;
$mail->SMTPSecure = 'ssl';
$mail->isHTML(true);

$servername = "localhost";
$username = "root";
$password = "ybc8Z21HPGRd";
$dbname = "classiccoir-uat";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $dbname);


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
    
    $mail->addAddress($to_address);
    
    while($row = mysqli_fetch_assoc($result)) {
        $id = $row["id"];
        $trans_no = $row["trans_no"];
        $type = $row["type"];
        $action = $row["action"];
        $user = $row["user"];
        $stamp = $row["stamp"];
        $sent = $row["sent"];
        
        if ($type == 30) {
            $type_description = "Sales Order";
        }
        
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
        
        $subject = 'Auto E-Mail From Yukti Apps-' . $action_description . "  " . $type_description . "#" . $trans_no;
        $message = $action_description . "  " . $type_description . " by " . $user_name . ". Transaction#" . $trans_no;
        
        $mail->Subject = $subject;
        $mail->Body = $message;
        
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

