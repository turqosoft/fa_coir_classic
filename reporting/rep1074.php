<?php
/*
 * 04042017::Ticket#242 - Print Sales order in Excel
 * 17042017::Ticket#259 - Remove html special characaters in Sales Order Excel
 * 10072017::Ticket#333 - Show HSN code in sales and purchase transaction reports
 * 27102017::Ticket#455 - Tax Invoice for Sales - item tax not calculated properly
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';

// ----------------------------------------------------------------
// Creator:	Yukti
// date_:	04/04/2017
// Title:	Print Sales Orders
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_category_db.inc");

include_once($path_to_root . "/includes/number_to_word.inc");

/** PHPExcel_IOFactory */
//require_once dirname(__FILE__) . '/../Classes/PHPExcel/IOFactory.php';
//include_once($path_to_root . "/reporting/Classes/PHPExcel/IOFactory.php");
include_once($path_to_root . "/reporting/Classes/PHPExcel.php");


//----------------------------------------------------------------------------------------------------

print_sales_invoice();

//----------------------------------------------------------------------------------------------------
function valueFormat($inputvalue, $currency, $dec=0) {
    if ($currency != LOCAL_CURRENCY) {
        return number_format2($inputvalue, $dec);
    } else {
        return formatInIndianStyle($inputvalue);
    }
}

//----------------------------------------------------------------------------------------------------
function print_sales_invoice() {
    global $path_to_root;
    
    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $email = $_POST['PARAM_3'];
    $print_as_quote = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $orientation = $_POST['PARAM_6'];
    
    $dec = user_price_dec();
    
    //$myrow = get_sales_order_header($from, ST_SALESORDER);
    $myrow = get_customer_trans($from, ST_SALESINVOICE);
    $sales_order = get_sales_order_header($myrow["order_"], ST_SALESORDER);
    
    $params['bankaccount'] = $baccount['id'];
    $branch = get_branch($myrow["branch_code"]);
    $area_name = get_area_name($branch['area']);
    
    $currencysymbol = getBranchCurrencySymbol($myrow['curr_code']);
    $exchange_rate = get_exchange_rate_from_home_currency($myrow['curr_code'], sql2date($myrow['tran_date']));
    
    $package_count = 0;
    
    //HSN Size
    $hsnsize = get_company_pref('hsn_size');
    //Show HSN on sales reports
    $show_hsn = get_company_pref('show_sales_hsn');
    $hsn = '';
    
    $contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
    
    $miscstring = get_misc_string(ST_SALESINVOICE, $from);
    if ($miscstring != '') {
        $miscstringarray = explode("\n", $miscstring);
        foreach ($miscstringarray as $value) {
            $printval = explode(":", $value);
            switch (trim($printval[0])) {
                case "Pre-Carriage by":
                    $precarriageby = trim($printval[1]);
                    break;
                case "Place of Receipt by Pre-carrier":
                    $placeofreceipt = trim($printval[1]);
                    break;
                case "Vessel/Flight No.":
                    $vesselflightno = trim($printval[1]);
                    break;
                case "Port of Loading":
                    $portofloading = trim($printval[1]);
                    break;
                case "Port of Discharge":
                    $portofdischarge = trim($printval[1]);
                    break;
                case "Final Destination":
                    $finaldestination = trim($printval[1]);
                    break;
                case "Other References":
                    $otherref = trim($printval[1]);
                    break;
                case "Exporter Reference":
                    $exporterref = trim($printval[1]);
                    break;
                case "Incoterms":
                    $incoterms = trim($printval[1]);
                    break;
                case "Additional Terms":
                    $additionalterms = trim($printval[1]);
                    break;
                case "Additional Claim Info":
                    $additionalclaiminfo = trim($printval[1]);
                    break;
                case "Order Description":
                    $orderdescription = trim($printval[1]);
                    break;
                case "Invoice Date"://Will be used in print order as invoice.
                    $invoicedate = trim($printval[1]);
                    break;
                case "Container No.":
                    $containerno = trim($printval[1]);
                    break;
                case "Seal No.":
                    $sealno = trim($printval[1]);
                    break;
                case "Additional Terms":
                    $Additional_Terms .= ", " . trim($info_content);
                    break;	
            }
        }
    }
    
    //$objReader = PHPExcel_IOFactory::createReader('Excel5');
    $objReader = PHPExcel_IOFactory::createReader('Excel2007');
    //$objPHPExcel = $objReader->load("templates/template_sales_tax_invoice.xlsx");
    $objPHPExcel = $objReader->load("templates/template_final_packing_list.xlsx");
    //$objPHPExcel->getActiveSheet()->setCellValue('D1', PHPExcel_Shared_Date::PHPToExcel(time()));
    $objPHPExcel->getActiveSheet()->setCellValue('G3', $myrow['reference']);
    $objPHPExcel->getActiveSheet()->setCellValue('I3', sql2date($myrow['tran_date']));

    $objPHPExcel->getActiveSheet()->setCellValue('K3', "Our Order#" . $sales_order['reference'] . " " . sql2date($sales_order['ord_date']));
    
    //$objPHPExcel->getActiveSheet()->setCellValue('K3', "Our Order#" . $sales_order['reference']);
    //$objPHPExcel->getActiveSheet()->setCellValue('O3', sql2date($sales_order['ord_date']));
    $objPHPExcel->getActiveSheet()->setCellValue('I5', $sales_order['customer_ref']);
    
    $objPHPExcel->getActiveSheet()->setCellValue('J3', sql2date($myrow['ord_date']));
    $objPHPExcel->getActiveSheet()->setCellValue('H5', $sales_order['customer_ref']);
    //$objPHPExcel->getActiveSheet()->setCellValue('B12', $myrow['delivery_address']);
    
    $memo = db_fetch(get_comments(ST_SALESINVOICE, $myrow['trans_no']));
    $objPHPExcel->getActiveSheet()->setCellValue('H7', $memo['memo_']);
    
    $supp_address = '';
    if ($myrow['address'] != null) {
        $supp_address = $myrow['address'];
    } else if ($myrow['address'] != $myrow['delivery_address']) {
        $supp_address = $myrow['address'];
    }
    
    $split_address = explode(",", $myrow['address']);
    $addr_row = 12;
    $objPHPExcel->getActiveSheet()->setCellValue('B'.$addr_row, $myrow['DebtorName']);
    $addr_row++;
    foreach ($split_address as $addr)
    {
        $objPHPExcel->getActiveSheet()->setCellValue('B'.$addr_row, $addr);
        $addr_row++;
    }
    
    //$objPHPExcel->getActiveSheet()->setCellValue('B12', $myrow['address']);
    if ($myrow['address'] != $myrow['delivery_address']) {
        $addr_row = 12;
        $split_address = explode(",", $myrow['delivery_address']);
        foreach ($split_address as $addr)
        {
            $objPHPExcel->getActiveSheet()->setCellValue('I'.$addr_row, $addr);
            $addr_row++;
        }
    }
    
    $sales_area = get_sales_area($myrow['area']);
    $objPHPExcel->getActiveSheet()->setCellValue('K17', $sales_area['description']);
    $objPHPExcel->getActiveSheet()->setCellValue('B20', $precarriageby);//PRE CARRIAGE BY
    $objPHPExcel->getActiveSheet()->setCellValue('D20', $placeofreceipt);//PLACE OF RECEIPT BY PRE-CARRIER
    $objPHPExcel->getActiveSheet()->setCellValue('B22', $vesselflightno);//VESSEL/FLIGHT#
    $objPHPExcel->getActiveSheet()->setCellValue('D22', $portofloading);//Port of loading
    $objPHPExcel->getActiveSheet()->setCellValue('B24', $portofdischarge);//Port of discharge
    $objPHPExcel->getActiveSheet()->setCellValue('D24', $finaldestination);//Final Destination
    
    
    $payment_terms = get_payment_terms($myrow['payment_terms']);
    $objPHPExcel->getActiveSheet()->setCellValue('J19', $payment_terms['terms']);//TERMS OF PAYMENT
    
    $result = get_customer_trans_details(ST_SALESINVOICE, $myrow['trans_no']);
    
    $SubTotal = 0;
     
    $current_category = "";
    $current_size = "";
    $current_marks = "";
    $Discount = 0;
    $package_count = 0;
    
    $gross_weight = 0;
    $net_weight = 0;
    
    $uom = '';
    
    $objPHPExcel->getActiveSheet()->setCellValue('R20', $exchange_rate);
    
    //Write line items
    $row = 28;
    while ($myrow2=db_fetch($result)) {
        $hsn = '';
        $sku = '';
        $item_net_weight = 0;
        $item_gross_weight = 0;
        $total_qty = 0;
        $pkg_dimension = 0;
        
        $item_info = get_item_short_info($myrow2['stock_id']);
        if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
            $hsn = substr($item_info['hscode'], 0, $hsnsize);
        }
        $item_size = strlen($item_info['item_size']) > 0 && $item_info['item_size'] != 0 ? $item_info['item_size'] : '';
        $item_dimension = $item_info['item_length']*$item_info['item_width'];
        
        
//         $item_description = ($myrow2["package_quantity"] > 0 ? $myrow2["package_quantity"] . " " . $myrow2['packages'] . " (" . $item_size . ") @ " . $myrow2["quantity"] . " " . $myrow2["units"] : 
//                 $item_size . " @ " . $myrow2["quantity"] . " " . $myrow2["units"]);
        $item_description = $item_info['description'];
        
        if ($current_category != $myrow2['category_description'] || $current_size != $myrow2['item_size']) {
            if (strlen($category_comments) > 0) {
                $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($category_comments));
                $row++;
            }
            if ($current_category != null && $current_category != "") {//Do not add a new line for the first category
                $row++;
            }

            $cat_description = $myrow2['category_description'];
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($cat_description));
            $row++;
            
            $current_category = $myrow2['category_description'];
            $current_size = $myrow2['item_size'];
        }
        
        /*
         * Print item details
         */
        if ($myrow2['package_quantity'] > 0) {
            if ($myrow2['package_quantity'] > 1) {
                $pkgstring = $myrow2['package_quantity'] . " " .
                        $myrow2['packages'] . "S";
                        $common_pkg_uom = $myrow2['packages']. "S";
                $total_qty = $myrow2['package_quantity'] * $myrow2['quantity'];
            } else {
                $pkgstring = $myrow2['package_quantity'] . " " .
                        $myrow2['packages'];
                        $common_pkg_uom = $myrow2['packages'];
                $total_qty = $myrow2['quantity'];
            }
        }
        	
        if ($DisplayQty > 1) {
            $qtystring = $DisplayQty . " " . $myrow2['units'] . "S";
            $common_uom = $myrow2['units']. "S";//Used for printing quantity column sub-heading
        } else {
            $qtystring = $DisplayQty . " " . $myrow2['units'];
            $common_uom = $myrow2['units'];//Used for printing quantity column sub-heading
        }
        
        if ($myrow2['package_quantity'] > 0) {
            $item_string = $myrow2['description'] . " " . $pkgstring . " @ " . $qtystring;
        } else {
            $item_string = $myrow2['description'];
        }
        
        $marksarray = explode("\n", $myrow2['marks']);
        foreach ($marksarray as $value) {
            $printval = explode(":", $value);
            switch (trim($printval[0])) {
                case "Customer SKU":
                    if (strlen(trim($printval[1])) > 0) {
                        $sku .= htmlspecialchars_decode(trim($printval[1]));
                    }
                    break;
                case "Net Weight(Kg)":
                    if (strlen(trim($printval[1])) > 0) {
                        $objPHPExcel->getActiveSheet()->setCellValue('L' . $row, trim($printval[1]));
                        $objPHPExcel->getActiveSheet()->setCellValue('N' . $row, trim($printval[1]) * $myrow2["package_quantity"]);
                        $objPHPExcel->getActiveSheet()->setCellValue('G' . $row, trim($printval[1]) / $myrow2["quantity"]);
                        $net_weight += trim($printval[1]);
                        $item_net_weight = trim($printval[1]);
                    }
                    break;
                case "Gross Weight(Kg)":
                    if (strlen(trim($printval[1])) > 0) {
                        $objPHPExcel->getActiveSheet()->setCellValue('M' . $row, trim($printval[1]));
                        $objPHPExcel->getActiveSheet()->setCellValue('O' . $row, trim($printval[1]) * $myrow2["package_quantity"]);
                        $gross_weight += trim($printval[1]);
                        $item_gross_weight = trim($printval[1]);
                    }
                    break;
                case "Pkg. Dimension":
                    if (strlen(trim($printval[1])) > 0) {
                        $pkg_dimension = trim($printval[1]);
                    }
                    break;
            }
        }
        
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_description));
        $objPHPExcel->getActiveSheet()->setCellValue('E' . $row, $sku);
        $objPHPExcel->getActiveSheet()->setCellValue('F' . $row, htmlspecialchars_decode($item_size));
        $objPHPExcel->getActiveSheet()->setCellValue('H' . $row, $total_qty);
        $objPHPExcel->getActiveSheet()->setCellValue('I' . $row, $myrow2['quantity']);
        $objPHPExcel->getActiveSheet()->setCellValue('J' . $row, $myrow2['package_quantity']);
        $objPHPExcel->getActiveSheet()->setCellValue('K' . $row, $total_qty * $item_dimension);
        $objPHPExcel->getActiveSheet()->setCellValue('P' . $row, $pkg_dimension);
        $objPHPExcel->getActiveSheet()->setCellValue('Q' . $row, $pkg_dimension * $myrow2['package_quantity']);
        
        $uom = $myrow2['units'];
        $row++;
    }
    
    $objPHPExcel->getActiveSheet()->setCellValue('C61', $net_weight);
    $objPHPExcel->getActiveSheet()->setCellValue('C62', $gross_weight);
    $objPHPExcel->getActiveSheet()->setCellValue('C63', $package_count);
    
    $objPHPExcel->getActiveSheet()->setCellValue('D60', "Total Package Count: " . $package_count . " " . $common_pkg_uom);
    if ($myrow['comments'] != "") {
        $objPHPExcel->getActiveSheet()->setCellValue('D61', $myrow['comments'] );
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