<?php
$path_to_root = "/home/ubuntu/apps/classiccoir";
//$path_to_root = "/home/bitnami/htdocs/classicuat";
// $path_to_root = "/Users/roshrnair/eclipseworkspace/Classic_Dev_v22-12";

require $path_to_root . '/vendor/autoload.php';
require $path_to_root . '/config_db.php';

require $path_to_root . '/email/emailer.php';
require $path_to_root . '/email/email_template.php';

$emails = array();

$conn = mysqli_connect($hostname, $username, $password, $db);

/*
 * MORNING REPORT
 * Report to be sent 12AM every day to all users
 */

//Get all email ids set for NEW sales order in
$sql = "SELECT email FROM 0_users WHERE inactive = 0";
$result = mysqli_query($conn, $sql);
$count = 0;
while($row = mysqli_fetch_assoc($result))
{
    if (strlen(trim($row['email'])) > 0)
    {
        $emails[$count] = $row['email'];
        $count++;
    }
}
//Send email only if email id count is greater than zero
if (sizeof($emails) > 0)
{
    $Template = new EmailTemplate($path_to_root . '/email/template/morning_report.php');
    $Template->Title = 'Morning Report';
    $Template->hostname = $hostname;
    $Template->username = $username;
    $Template->password = $password;
    $Template->db = $db;
    
    $Emailer = new Emailer($emails);
    $Emailer->SetTemplate($Template); //Email runs the compile
    
    $Emailer->smtp_user = $smtp_user;
    $Emailer->smtp_password = $smtp_password;
    $Emailer->smtp_host = $smtp_host;
    $Emailer->smtp_port = $smtp_port;
    $Emailer->smtp_secure = $smtp_secure;
    
    $Emailer->smtp_sentfrom_email = $smtp_sentfrom_email;
    $Emailer->smtp_sentfrom_name = $smtp_sentfrom_name;
    
    $Emailer->subject = "Classic Coir - Morning Report";
    $success = $Emailer->send();
    if ($success) echo "Morning Report Sent.."  . PHP_EOL;
    else echo "Morning Report Delivery Failed.."  . PHP_EOL;
}
