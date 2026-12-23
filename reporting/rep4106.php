<?php
/*
 * 07122017::Ticket#482: Print service order in Excel
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
// ----------------------------------------------------------------
// Creator:	Yukti
// date_:	07/12/2017
// Title:	Print service order in Excel
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

include_once($path_to_root . "/hrm/employee_db.inc");
include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");


/** PHPExcel_IOFactory */
//require_once dirname(__FILE__) . '/../Classes/PHPExcel/IOFactory.php';
//include_once($path_to_root . "/reporting/Classes/PHPExcel/IOFactory.php");
include_once($path_to_root . "/reporting/Classes/PHPExcel.php");

//----------------------------------------------------------------------------------------------------
function get_so($order_no)
{
    $sql = "SELECT ".TB_PREF."service_orders.*, ".TB_PREF."suppliers.supp_name,  "
            .TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."service_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."service_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."service_orders.order_no = ".db_escape($order_no);
            
    error_log(sprintf(_("YIS::rep4106.php::get_so()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
}
//----------------------------------------------------------------------------------------------------

print_service_order_excel();

//----------------------------------------------------------------------------------------------------
function valueFormat($inputvalue, $currency, $dec=0) {
    if ($currency != LOCAL_CURRENCY) {
        return number_format2($inputvalue, $dec);
    } else {
        return formatInIndianStyle($inputvalue);
    }
}

//----------------------------------------------------------------------------------------------------
function print_service_order_excel() {
    global $path_to_root;
    
    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $email = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $orientation = $_POST['PARAM_4'];
    
    $dec = user_price_dec();
    
    if (!$from || !$to) return;
    
    $params = array('comments' => $comments);
    $cur = get_company_Pref('curr_default');
    $hsnsize = get_company_pref('hsn_size');//HSN Size
    $show_hsn = get_company_pref('show_purchase_hsn');//Show HSN on sales reports
    $hsn = '';
    
    $myrow = get_so($from);
    $cart = new service_order();
    $cart->trans_type = ST_SERVICEORDER;
    $cart->order_no = $i;
    read_so($from, $cart);
    
    $baccount = get_default_bank_account($cart->curr_code);
    $params['bankaccount'] = $baccount['id'];
    
    //$objReader = PHPExcel_IOFactory::createReader('Excel5');
    $objReader = PHPExcel_IOFactory::createReader('Excel2007');
    $objPHPExcel = $objReader->load("templates/template_so.xlsx");
    //$objPHPExcel->getActiveSheet()->setCellValue('D1', PHPExcel_Shared_Date::PHPToExcel(time()));
    
    $objPHPExcel->getActiveSheet()->setCellValue('F11', sql2date($myrow['ord_date']));
    $objPHPExcel->getActiveSheet()->setCellValue('F12', $myrow['reference']);
    $objPHPExcel->getActiveSheet()->setCellValue('F13', sql2date($myrow['required_by']));
    
    
    $user = get_user($myrow['created_by']);
    $objPHPExcel->getActiveSheet()->setCellValue('C76', $user["real_name"]);
    
    $approver = get_approver(ST_SERVICEORDER, $cart->order_no);
    $user_details = get_user_by_login($approver);
    $objPHPExcel->getActiveSheet()->setCellValue('F76', $user_details["real_name"]);
    
    if ($myrow['dimension_id'] > 0)
    {
        $dimension = get_dimension($myrow['dimension_id']);
        $objPHPExcel->getActiveSheet()->setCellValue('F14', $dimension['reference']);
    }
    if ($myrow['sales_order'] > 0)
    {
        $sales_order = get_sales_order_header($myrow['sales_order'], ST_SALESORDER);
        $objPHPExcel->getActiveSheet()->setCellValue('F15', $sales_order['reference']);
    }
    //Supplier Name & Address
    $supplier = get_supplier($myrow['supplier_id']);
    $objPHPExcel->getActiveSheet()->setCellValue('B12', $supplier['supp_name']);
    $supplier_address = $supplier['supp_address'];
    $split_address = explode(",", $supplier_address);
    $addr_row = 13;
    foreach ($split_address as $addr)
    {
        $objPHPExcel->getActiveSheet()->setCellValue('B'.$addr_row, $addr);
        $addr_row++;
    }
    
    $current_category = "";
    //Write line items
    $row = 20;
    foreach ($cart->line_items as $line)
    {
        $hsn = '';
        $item_info = get_item_short_info($line->stock_id);
        if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
            $hsn = substr($item_info['hscode'], 0, $hsnsize);
        }
        
        if ($current_category == "" || $current_category != $item_info['category'])
        {
            $objPHPExcel->getActiveSheet()->getStyle('B' . $row)->getFont()->setBold(true);
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_info['category']));
            $current_category = $item_info['category'];
            $row++;
        }
        
        $Net= round2(get_item_line_price_total($line->stock_id, $line->quantity, $line->price), user_price_dec());
        $DisplayPrice = price_decimal_format($line->price,$dec2) . "/" . get_item_service_rate_uom($line->stock_id);
        $DisplayQty = number_format2($line->quantity,get_qty_dec($line->stock_id));
        $DisplayWeightQty = number_format2($line->unit_weight,get_qty_dec($line->stock_id));
        $item_description = $item_info['description'];
        $DisplayUnit = $line->units;
        $DisplayNet = price_decimal_format($Net,$dec2);
        
        
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_description, ENT_NOQUOTES));
        $objPHPExcel->getActiveSheet()->setCellValue('C' . $row, htmlspecialchars_decode($DisplayWeightQty));
        $objPHPExcel->getActiveSheet()->setCellValue('D' . $row, htmlspecialchars_decode($DisplayQty . " " . $DisplayUnit));
        $objPHPExcel->getActiveSheet()->setCellValue('E' . $row, htmlspecialchars_decode($DisplayPrice));
        $objPHPExcel->getActiveSheet()->setCellValue('F' . $row, htmlspecialchars_decode($DisplayNet));
        
        $row++;
        
        $size = "Size: " . $item_info['item_size'] . "(" . $item_info['m_size'] . " " . $item_info['m_units'] . ")";
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($size));
        //$row++;
        
        $current_line_comments = $line->comments;
        if ($current_line_comments != "")
        {
            $row++;
            $print_comment = false;
            $commentList = preg_split("/\\r\\n|\\r|\\n/", $current_line_comments);
            foreach($commentList as $commentLine) {
                $commentLine = trim(htmlspecialchars_decode($commentLine));
                $comment = explode(":", $commentLine);
                
                //Print the comments only if WARP value is available, else ignore everything.
                //So for common comments, for multiple items, comments will be entered only for the last item row.
                
                    if (strtoupper($comment[0]) == "WARP")
                    {
                        if (strlen(trim($comment[1])) > 0)
                        {
                            $print_comment = true;
                            $row++;
                        }
                        $comment_key = $objPHPExcel->getActiveSheet()->getCell('I30');
                    } else if (strtoupper($comment[0]) == "WEFT"){
                        $comment_key = $objPHPExcel->getActiveSheet()->getCell('I31');
                    }  else if (strtoupper($comment[0]) == "WEIGHT"){
                        $comment_key = $objPHPExcel->getActiveSheet()->getCell('I32');
                    } else {
                        $comment_key = $comment[0];
                    }
                    
                    if ($print_comment == true)
                    {
                        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($comment_key));
                        $objPHPExcel->getActiveSheet()->setCellValue('C' . $row, htmlspecialchars_decode($comment[1]));
                        $row++;
                    }
            }
        }
        $row++;
    }
    
    $objPHPExcel->getActiveSheet()->getStyle('B' . $row)->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, "Material Issue");
    $row++;
    $so_issues = get_service_order_issue_summary($from);
    
    $count = 0;
    while ($so_issues_items = db_fetch($so_issues))
    {
        $count++;
        $item = get_item($so_issues_items['stock_id']);
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, $count . ". " . strtoupper(htmlspecialchars_decode($item['description'])));
        
        if ($item['units'] != "Kg")
            $objPHPExcel->getActiveSheet()->setCellValue('C' . $row, $so_issues_items['total_wht_issued']. "Kg ");
        
        $objPHPExcel->getActiveSheet()->setCellValue('D' . $row, $so_issues_items['total_qty_issued']. " " . $item['units']);
        $row++;
    }
    
    
    
   // $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, "Excel2007");
    $fileName = uniqid('').".xlsx";
    $filePath = company_path(). '/pdf_files';
    //$objWriter->save(str_replace('.php', '.xls', __FILE__));
//     $objWriter->save(str_replace('.php', '.xls', $filePath . "/" . $fileName));
    $objWriter->save($filePath . "/" . $fileName);
    if (file_exists($filePath . "/" . $fileName)) {
        //meta_forward($path_to_root.'/reporting/prn_redirect.php', "xls=1&filename=$this->filename&unique=$this->unique_name");
        meta_forward($path_to_root.'/reporting/prn_redirect.php', "xls=1&filename=$fileName&unique=$fileName");
        exit();
    }
}