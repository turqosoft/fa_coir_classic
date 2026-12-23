<?php
class Emailer
{
    var $recipients = array();
    var $EmailTemplate;
    var $EmailContents;
    
//     var $smtp_user = "AKIAW4TU6QW5REDO6VOI";
//     var $smtp_password = 'BDMxnmUqyv85ttZB6zpbemHqUilcVb43+/9jtxeUOn1v';
//     var $smtp_host = 'email-smtp.ap-south-1.amazonaws.com';
//     var $smtp_port = 465;
    
//     var $smtp_sentfrom_email = "no-reply@turqosoft.com";
//     var $smtp_sentfrom_name = 'berryERP';
    
//     var $subject = 'Morning Report';
    var $smtp_user;
    var $smtp_password;
    var $smtp_host;
    var $smtp_port;
    
    var $smtp_sentfrom_email;
    var $smtp_sentfrom_name;
    var $smtp_secure;
    
    var $subject = 'Morning Report';
    
    public function __construct($to = false)
    {
        if($to !== false)
        {
            if(is_array($to))
            {
                foreach($to as $_to){ $this->recipients[$_to] = $_to; }
            }else
            {
                $this->recipients[$to] = $to; //1 Recip
            }
        }
    }

    function SetTemplate(EmailTemplate $EmailTemplate)
    {
        $this->EmailTemplate = $EmailTemplate;            
    }

    function send($subject='') 
    {
        $email_content = $this->EmailTemplate->compile();
        //email send code.
        
        $mail = new PHPMailer;
        //$mail->SMTPDebug = SMTP::DEBUG_SERVER;
        $mail->isSMTP();
        $mail->setFrom($this->smtp_sentfrom_email, $this->smtp_sentfrom_name);
        
        $mail->Username = $this->smtp_user;
        $mail->Password = $this->smtp_password;
        $mail->Host = $this->smtp_host;
        $mail->Port = $this->smtp_port;
        
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = $this->smtp_secure;
        $mail->isHTML(true);
        
        foreach($this->recipients as $address)
        {
            $mail->addAddress($address);
        }
        $mail->Subject = $this->subject;
        $mail->Body = $email_content;
        
        echo $email_content  . PHP_EOL;
        
        $mail->headerLine('MIME-Version', '1.0');
        $mail->headerLine('Content-type', 'text/html');
        $mail->headerLine('charset', 'UTF-8');
        if($mail->send()) {
            return true;
        } else {
            return false;
        }
    }
}