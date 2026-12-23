<?php
class newsalesorderemail
{
    var $trans_no;
    var $trans_type;
    var $action;
    var $user;
    
    function NewSalesOrderEmail($trans_no, $trans_type, $action, $user)
    {
        $this->trans_no = $trans_no;
        $this->trans_type = $trans_type;
        $this->action = $action;
        $this->user = $user;
    }
    
    function get_html_content()
    {
        
        $header_sql = "SELECT * FROM 0_sales_orders WHERE order_no = " . $this->trans_no . " AND trans_type = " . $this->trans_type;
        //error_log(sprintf(_("YIS::comments_db.inc::get_html_content()::SQL:: %s "), $header_sql));
        $header_result = mysqli_query($GLOBALS['conn'], $header_sql);
        if ($header_result !=  FALSE && mysqli_num_rows($header_result) > 0) {
            $header_row = mysqli_fetch_assoc($header_result);
            $header_content = '
            <table width="640" cellpadding="0" cellspacing="0" border="0" class="wrapper" bgcolor="#FFFFFF">
                                          <tr>
                                            <td align="center" valign="top" style="padding:10px;">
                                              <table width="600" cellspacing="0" cellpadding="0" border="0" align="center" style="max-width:600px; width:100%;">
                                                <th>Order#</th><th>Order Ref.</th><th>Date</th><th>Due Date</th><th>Project</th>
                                                <tr>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . $header_row['order_no']. '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . $header_row['reference']. '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . date('d/M/Y', strtotime($header_row['ord_date'])). '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . date('d/M/Y', strtotime($header_row['delivery_date'])). '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . $header_row['dimension_id']. '
                                                  </td>
                                                </tr>
                                              </table>
                                        
                                            </td>
                                          </tr>
                                        </table>
            ';
        } else {
            $header_content = "NIL";
        }
        
        $detail_sql = "SELECT * FROM 0_sales_order_details WHERE order_no = " . $this->trans_no . " AND trans_type = " . $this->trans_type;
        $detail_result = mysqli_query($GLOBALS['conn'], $detail_sql);
        if ($detail_result !=  FALSE && mysqli_num_rows($detail_result) > 0) {
            $detail_row = mysqli_fetch_assoc($detail_result);
            $header_content = '
            <table width="640" cellpadding="0" cellspacing="0" border="0" class="wrapper" bgcolor="#FFFFFF">
                                          <tr>
                                            <td align="center" valign="top" style="padding:10px;">
                                              <table width="600" cellspacing="0" cellpadding="0" border="0" align="center" style="max-width:600px; width:100%;">
                                                <th>Order#</th><th>Order Ref.</th><th>Date</th><th>Due Date</th><th>Project</th>
                                                <tr>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . $header_row['order_no']. '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . $header_row['reference']. '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . date('d/M/Y', strtotime($header_row['ord_date'])). '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . date('d/M/Y', strtotime($header_row['delivery_date'])). '
                                                  </td>
                                                  <td align="center" valign="top" style="padding:10px;">
                                                    ' . $header_row['dimension_id']. '
                                                  </td>
                                                </tr>
                                              </table>
                                                            
                                            </td>
                                          </tr>
                                        </table>
            ';
        }
        
        $htmlContent = '
            <html>
            <head>
                <title>Yukti ERP</title>
            </head>
            <body>
                <h1>Sales Order</h1>' . $header_content .
                
                '
                <br>
                <table cellspacing="0" style="border: 2px dashed #FB4314; width: 300px; height: 200px;">
                    <tr>
                        <th>Order#:</th><td>' . $this->trans_no . '</td>
                    </tr>

                    <tr style="background-color: #e0e0e0;">
                        <th>Email:</th><td>info@yuktiinfosys.com</td>
                    </tr>
                    <tr>
                        <th>Website:</th><td><a href="http://www.yuktiinfosys.com">www.yuktiinfosys.com</a></td>
                    </tr>
                </table>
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
        return "New Sales Order Added";
    }
    
}