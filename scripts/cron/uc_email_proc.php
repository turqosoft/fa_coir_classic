<?php

require 'Send_Mail.php';

        $to = "roshrnair@gmail.com";
        $subject = "Auto E-Mail From Yukti Apps-";

         $header = "From:roshrnair@yuktiinfosys.com \r\n";
         //$header .= "Cc:admin@flamingoerp.com \r\n";
         $header .= "MIME-Version: 1.0\r\n";
         $header .= "Content-type: text/html\r\n";
         
         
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
                 }
                 //Get the user name
                 $user_sql = "SELECT real_name FROM 0_users WHERE id = " . $user;
                 $user_result = mysqli_query($conn, $user_sql);
                 $user = mysqli_fetch_assoc($user_result);
                 $user_name = $user["real_name"];
                 
                 $subject = $action_description . "  " . $type_description . "#" . $trans_no;
                 $message = $action_description . "  " . $type_description . " by " . $user_name . ". Transaction#" . $trans_no;
                 
                 //$retval = mail ($to_address,$subject,$message . "Address:: . " . $to_address,$header);
                 $retval = Send_Mail($to_address,$subject,$message);
                 
                 //If sent mail is true set the entry to Y
                 if( $retval == true ) {
                     $trans_update_sql = "UPDATE 0_emailer SET sent = 'Y', message = 'Email sent' WHERE id = " . $id;
                     mysqli_query($conn, $trans_update_sql);
                 } else {
                     $trans_update_sql = "UPDATE 0_emailer SET message = 'Email not sent' WHERE id = " . $id;
                     mysqli_query($conn, $trans_update_sql);
                 }
             }
         }
         
    mysqli_close($conn);
?>
