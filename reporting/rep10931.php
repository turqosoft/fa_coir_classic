<?php
/*
 * 04042017::Ticket#242 - Print Sales order in Excel
 * 17042017::Ticket#259 - Remove html special characaters in Sales Order Excel
 * 10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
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

print_sales_orders();

//----------------------------------------------------------------------------------------------------
function valueFormat($inputvalue, $currency, $dec=0) {
    if ($currency != LOCAL_CURRENCY) {
        return number_format2($inputvalue, $dec);
    } else {
        return formatInIndianStyle($inputvalue);
    }
}

//----------------------------------------------------------------------------------------------------
function print_sales_orders() {
    global $path_to_root;
    
    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $email = $_POST['PARAM_3'];
    $print_as_quote = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $orientation = $_POST['PARAM_6'];
    
    $dec = user_price_dec();
    
    $myrow = get_sales_order_header($from, ST_SALESORDER);
    $params['bankaccount'] = $baccount['id'];
    $branch = get_branch($myrow["branch_code"]);
    
    $currencysymbol = getBranchCurrencySymbol($myrow['curr_code']);
    
    //HSN Size
    $hsnsize = get_company_pref('hsn_size');
    //Show HSN on sales reports
    $show_hsn = get_company_pref('show_sales_hsn');
    $hsn = '';
    
    $contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
    
    $miscstring = get_misc_string(ST_SALESORDER, $from);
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
            }
        }
    }
    //$objReader = PHPExcel_IOFactory::createReader('Excel5');
    $objReader = PHPExcel_IOFactory::createReader('Excel2007');
    $objPHPExcel = $objReader->load("templates/template_pi_new.xlsx");
    //$objPHPExcel->getActiveSheet()->setCellValue('D1', PHPExcel_Shared_Date::PHPToExcel(time()));
    $objPHPExcel->getActiveSheet()->setCellValue('I3', $myrow['order_no']);
    $objPHPExcel->getActiveSheet()->setCellValue('K3', "Our Order#" . $myrow['order_no']);
    $objPHPExcel->getActiveSheet()->setCellValue('J3', sql2date($myrow['ord_date']));
    $objPHPExcel->getActiveSheet()->setCellValue('I5', $myrow['customer_ref']);
    $objPHPExcel->getActiveSheet()->setCellValue('B12', $myrow['delivery_address']);
    $supp_address = '';
    if ($myrow['address'] != null) {
        $supp_address = $myrow['notify_address'];
    } else if ($myrow['address'] != $myrow['delivery_address']) {
        $supp_address = $myrow['address'];
    }
    $objPHPExcel->getActiveSheet()->setCellValue('I12', $supp_address);
    
    $objPHPExcel->getActiveSheet()->setCellValue('K17', $myrow['area']);
    $objPHPExcel->getActiveSheet()->setCellValue('B20', $precarriageby);//PRE CARRIAGE BY
    $objPHPExcel->getActiveSheet()->setCellValue('D20', $placeofreceipt);//PLACE OF RECEIPT BY PRE-CARRIER
    $objPHPExcel->getActiveSheet()->setCellValue('B22', $vesselflightno);//VESSEL/FLIGHT#
    $objPHPExcel->getActiveSheet()->setCellValue('D22', $portofloading);//Port of loading
    $objPHPExcel->getActiveSheet()->setCellValue('B24', $portofdischarge);//Port of discharge
    $objPHPExcel->getActiveSheet()->setCellValue('D24', $finaldestination);//Final Destination
    
//     if ($incoterms) {
//         $objPHPExcel->getActiveSheet()->setCellValue('K27', $incoterms);
//     }
//     $objPHPExcel->getActiveSheet()->setCellValue('L26', $myrow['curr_code']);

    $result = get_sales_order_details($myrow['order_no'], ST_SALESORDER);
    $SubTotal = 0;
     
    $current_category = "";
    $current_size = "";
    $current_marks = "";
    $Discount = 0;
    $package_count = 0;
    
    
    //Write line items
    $row = 32;
    while ($myrow2=db_fetch($result)) {
        $hsn = '';
        $item_info = get_item_short_info($myrow2['stk_code']);
        if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
            $hsn = "(HSN:";
            $hsn .= substr($item_info[hscode], 0, $hsnsize);
            $hsn .= ")";
        }
        
        /*
         * Initialize total variables
         */
        if ($myrow2["package_quantity"] > 0) {
            $Net = round2(((1-$myrow2["discount_percent"]) * $myrow2["unit_price"] * $myrow2["quantity"] * $myrow2["package_quantity"]), user_price_dec());
            $Discount = $Discount + ($myrow2["discount_percent"] * $myrow2["unit_price"] * $myrow2["quantity"] * $myrow2["package_quantity"]);
        } else {
            $Net = round2(((1-$myrow2["discount_percent"]) * $myrow2["unit_price"] * $myrow2["quantity"]), user_price_dec());
            $Discount = $Discount + ($myrow2["discount_percent"] * $myrow2["unit_price"] * $myrow2["quantity"]);
        }
        $package_count += $myrow2["package_quantity"];
        
        $Discountpercent = $myrow2["discount_percent"];
        $prices[] = $Net;
        
        if ($current_category != $myrow2['category_description'] || $current_size != $myrow2['item_size']) {
            if (strlen($category_comments) > 0) {
                $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($category_comments));
                $row++;
            }
            if ($current_category != null && $current_category != "") {//Do not add a new line for the first category
                $row++;
            }
            $cat_description = $myrow2['category_description'] . ":SIZE:" . $myrow2['item_size'] . $hsn;
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($cat_description));
            $row++;
            
            $marksarray = explode("\n", $myrow2['marks']);
            foreach ($marksarray as $value) {
                $printval = explode(":", $value);
                switch (trim($printval[0])) {
                    case "Category":
                        if (strlen(trim($printval[1])) > 0) {
                            $marks = explode(",", trim($printval[1]));
                            $first_line = true;
                            foreach ($marks as $val) {
                                if ($first_line) {
                                    $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode(trim($val)));
                                    $row++;
                                } else {
                                    $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode(trim($val)));
                                    $row++;
                                }
                                $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, "MARKS: " . htmlspecialchars_decode(trim($printval[1])));
                                $row++;
                                $first_line = false;
                            }
                        }
                        break;
                    case "Comments":
                        $category_comments = trim($printval[1]);
                        break;
                }
            }
            
            $current_category = $myrow2['category_description'];
            $current_size = $myrow2['item_size'];
        }
        
        /*
         * Print item details
         */
        $SubTotal += $Net;
        $DisplayPrice = number_format2($myrow2["unit_price"],$dec);
        $DisplayQty = number_format2($myrow2["quantity"],get_qty_dec($myrow2['stk_code']));
        $DisplayNet = number_format2($Net,$dec);
        
        $marksarray = explode("\n", $myrow2['marks']);
        foreach ($marksarray as $value) {
            $printval = explode(":", $value);
            switch (trim($printval[0])) {
                case "Item":
                    if (strlen(trim($printval[1])) > 0) {
                        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode(trim($printval[1])));
                        $row++;
                    }
                    break;
            }
        }
        if ($myrow2['package_quantity'] > 0) {
            if ($myrow2['package_quantity'] > 1) {
                $pkgstring = $myrow2['package_quantity'] . " " .
                        $myrow2['packages'] . "S";
                        $common_pkg_uom = $myrow2['packages']. "S";
            } else {
                $pkgstring = $myrow2['package_quantity'] . " " .
                        $myrow2['packages'];
                        $common_pkg_uom = $myrow2['packages'];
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
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_string));

        if ($myrow2['package_quantity'] > 0) {
            $objPHPExcel->getActiveSheet()->setCellValue('J' . $row, $myrow2['package_quantity'] * $myrow2['quantity']);
        } else {
            $objPHPExcel->getActiveSheet()->setCellValue('J' . $row, $myrow2['quantity']);
        }
        $objPHPExcel->getActiveSheet()->setCellValue('K' . $row, $DisplayPrice);
        $objPHPExcel->getActiveSheet()->setCellValue('L' . $row, $DisplayNet);
        $row++;
        
//         $objPHPExcel->getActiveSheet()->setCellValue('A'.$row, $r+1)
//         ->setCellValue('B'.$row, $dataRow['title'])
//         ->setCellValue('C'.$row, $dataRow['price'])
//         ->setCellValue('D'.$row, $dataRow['quantity'])
//         ->setCellValue('E'.$row, '=C'.$row.'*D'.$row);
    }
    
    if ($Discount > 0) {
        $objPHPExcel->getActiveSheet()->setCellValue('L80', $SubTotal);
    }
    if ($DisplayFreight > 0) {
        
    }
    if ($DisplayServiceCharge > 0) {
        
    }
    $DisplayTotal = valueFormat($myrow["freight_cost"] + $SubTotal + $myrow["service_charge"], $myrow['curr_code'], $dec);
    //Consider tax items later
    
    $objPHPExcel->getActiveSheet()->setCellValue('D75', "Total Package Count: " . $package_count . " " . $common_pkg_uom);
    if ($myrow['comments'] != "") {
        $objPHPExcel->getActiveSheet()->setCellValue('D76', $myrow['comments'] );
    }
    $objPHPExcel->getActiveSheet()->setCellValue('L80', $DisplayTotal);
    $words =convertCurrencyToWords($myrow["freight_cost"] + $SubTotal + $myrow["service_charge"], $myrow['curr_code']);
    
    if ($words != "") {
        $objPHPExcel->getActiveSheet()->setCellValue('B80', $words);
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