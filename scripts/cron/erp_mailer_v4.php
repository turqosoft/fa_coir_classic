<?php
/*
 * New email client based on AWS SDK
 *  php composer.phar require aws/aws-sdk-php
 */
$path_to_root = "/home/bitnami/htdocs";
// $path_to_root = "/home/bitnami/htdocs/classiccoirprod";
//$path_to_root = "/home/bitnami/htdocs/classicuat";

require $path_to_root . '/vendor/autoload.php';

require $path_to_root . '/config_db.php';

require $path_to_root . '/includes/types.inc';
require $path_to_root . '/includes/sysnames.inc';

use Aws\Ses\SesClient;
use Aws\Exception\AwsException;

define('TB_PREF', '0_');

// $mail = new PHPMailer;
// $mail->isSMTP();
// $mail->setFrom($smtp_sentfrom_email, $smtp_sentfrom_name);

// $mail->Username = $smtp_user;
// $mail->Password = $smtp_password;
// $mail->Host = $smtp_host;
// $mail->Port = $smtp_port;

// $mail->SMTPAuth = true;
// $mail->SMTPSecure = 'ssl';
// $mail->isHTML(true);


//echo "DB#" . $db, PHP_EOL;
// Create connection
$conn = mysqli_connect($hostname, $username, $password, $db);

// Check connection
if (!$conn) {
    die("Connection failed: " . $conn->connect_error);
}

global $systypes_array;
global $audit_actions_array;

function sendMessage($mail, $message, $address)
{
    //Reference::
    //https://docs.aws.amazon.com/ses/latest/DeveloperGuide/send-using-sdk-php.html
    
    $SesClient = new SesClient([
        'profile' => 'default',
        'version' => '2010-12-01',
        'region'  => 'ap-south-1'
    ]);
    
    $sender_email = 'no-reply@turqosoft.com';
    $recipient_emails = array();
    if (strlen($message) > 0 && strlen($address) > 0)
    {
        $addresses = explode(",", $address);
        foreach($addresses as $item)
        {
            $recipient_emails[] = $item;
        }
        
        
        //$mail->addBCC($email_bcc);
        $subject = $message;
        $html_body = $message;
        $plaintext_body = '';
        $char_set = 'UTF-8';
        
        try {
            $result = $SesClient->sendEmail([
                'Destination' => [
                    'ToAddresses' => $recipient_emails,
                ],
                'ReplyToAddresses' => [$sender_email],
                'Source' => $sender_email,
                'Message' => [
                    'Body' => [
                        'Html' => [
                            'Charset' => $char_set,
                            'Data' => $html_body,
                        ],
                        'Text' => [
                            'Charset' => $char_set,
                            'Data' => $plaintext_body,
                        ],
                    ],
                    'Subject' => [
                        'Charset' => $char_set,
                        'Data' => $subject,
                    ],
                ],
                // If you aren't using a configuration set, comment or delete the
                // following line
                // 'ConfigurationSetName' => $configuration_set,
            ]);
            $messageId = $result['MessageId'];
            echo("Email sent! Message ID: $messageId"."\n");
            return true;
        } catch (AwsException $e) {
            // output error message if fails
            echo $e->getMessage();
            echo("The email was not sent. Error message: ".$e->getAwsErrorMessage()."\n");
            echo "\n";
            return false;
        }
    }
    return false;
}

function sendMessagePHPMailer($mail, $message, $address)
{
    if (strlen($message) > 0 && strlen($address) > 0)
    {
        $addresses = explode(",", $address);
        foreach($addresses as $item)
        {
            $mail->addAddress($item);
        }
        
        
        //$mail->addBCC($email_bcc);
        $mail->Subject = $message;
        $mail->Body = $message;
        
        $mail->headerLine('MIME-Version', '1.0');
        $mail->headerLine('Content-type', 'text/html');
        $mail->headerLine('charset', 'UTF-8');
        if($mail->send()) {
            return true;
        } else {
            return false;
        }
    }
    return $result;
}


//Get the data to send SMS
$sql = "SELECT at.id, tmm.email, at.trans_no, at.user, at.stamp, at.gl_date, at.fiscal_year, at.action, at.type 
    FROM 0_email_management tmm, 0_audit_trail at 
    WHERE tmm.trans_type=at.type 
    AND tmm.action=at.action AND at.stamp > tmm.updated_on
    AND at.email=0";


//echo "Query#" . $sql, PHP_EOL;
$result = mysqli_query($conn, $sql);

if($result === FALSE) {
    die(mysqli_error($conn));
}

//echo "Row Count::: " . mysqli_num_rows($result), PHP_EOL;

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
        
        $msg = $audit_actions_array[$row['action']] . " - ";
        //$msg .= $systypes_array[$row['type']] . "#" . $row['trans_no'];
        $msg .= $systypes_array[$row['type']] . " Number: " . $row['trans_no'];
        if (strlen($reference) > 0)
        {
            $msg .= "/Ref:" . $reference;
        }
//         $msg .= " By: " . $user_name;
        $msg .= " By: " . $user_name . " - Classic Coir";
        
        //echo "Message::: " . $msg, PHP_EOL;
        if (strlen($msg) > 0 && strlen($row['email']) > 0)
        {
            $sendemail_result = sendMessage($mail, $msg, $row['email']);
            //echo "Sending Message::: " . "Successful", PHP_EOL;
            if ($sendemail_result)
            {
                $update_sql = "UPDATE 0_audit_trail SET email=1 WHERE id=" . $row['id'];
                mysqli_query($conn, $update_sql);
            }
        }
    }
}

mysqli_close($conn);
