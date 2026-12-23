<?php
class newsalesordernotesemail
{
    var $trans_no;
    var $trans_type;
    var $action;
    var $user;
    
    function NewSalesOrderNotesEmail($trans_no, $trans_type, $action, $user)
    {
        $this->trans_no = $trans_no;
        $this->trans_type = $trans_type;
        $this->action = $action;
        $this->user = $user;
    }
    
    function get_html_content()
    {
        $sql = "SELECT tn.*, u.real_name FROM 0_trans_notes tn, 0_users u WHERE trans_type = " . $this->trans_type. "
            AND trans_no = " . $this->trans_no. " AND u.id = tn.created_user_id ORDER BY id DESC LIMIT 1";
        //$conn = mysqli_connect($GLOBALS['hostname'], $GLOBALS['username'], $GLOBALS['password'], $GLOBALS['db']);
        $result = mysqli_query($GLOBALS['conn'], $sql);
        $memo = null;
        if (mysqli_num_rows($result) > 0) {
            while($row_comments = mysqli_fetch_assoc($result)) {
                $memo = $row_comments['notes'];
            }
        }
        
        $htmlContent = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
                        <html lang="en">
                        <head>
                          <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
                          <meta name="viewport" content="width=device-width, initial-scale=1">
                          <meta http-equiv="X-UA-Compatible" content="IE=edge">
                        
                          <title>Yukti ERP</title>
                        
                          <style type="text/css">
                        
                          </style>    
                        </head>
                        <body style="margin:0; padding:0; background-color:#F2F2F2;">
                          <center>
                            <h1>Sales Order#' . $this->trans_no . '</h1>
                            <table width="640" cellpadding="0" cellspacing="0" border="0" class="wrapper" bgcolor="#FFFFFF">
                              <tr>
                                <td align="center" valign="top" style="padding:10px;">
      
                                  <table width="600" cellspacing="0" cellpadding="0" border="0" align="center" style="max-width:600px; width:100%;">
                                    <th>
                                        Notes
                                    </th>
                                    <tr>
                                      <td align="center" valign="top" style="padding:10px;">
                                        ' . $memo . '
                                      </td>
                                    </tr>
                                  </table>
                            
                                </td>
                              </tr>
                            </table>
                          </center>
                        </body>
                        </html>';
        return $htmlContent;
    }
    
    function get_receipiants()
    {
        return "roshrnair@yuktiinfosys.com";
    }
    
    function get_subject()
    {
        return "Notes Added for Sales Order#" . $this->trans_no;
    }
}