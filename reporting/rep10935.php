<?php
/*
 * 21062017::Ticket#312-Handle assortment packages in Sales Orders - Assorted order report Excel with item list
 * 10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_category_db.inc");

include_once($path_to_root . "/includes/number_to_word.inc");
include_once($path_to_root . "/sales/includes/cart_class.inc");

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

function nextrow($row) {
    $tmprow = $row++;
    if ($tmprow> 76 && $tmprow< 118) {
        return 118;
    }
    return $tmprow;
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
    
    //HSN Size
    $hsnsize = get_company_pref('hsn_size');
    //Show HSN on sales reports
    $show_hsn = get_company_pref('show_sales_hsn');
    $hsn = '';
    
    $params['bankaccount'] = $baccount['id'];
    $branch = get_branch($myrow["branch_code"]);
    
    $currencysymbol = getBranchCurrencySymbol($myrow['curr_code']);
    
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
    $objPHPExcel = $objReader->load("templates/template_pi_assorted.xlsx");
    //$objPHPExcel->getActiveSheet()->setCellValue('D1', PHPExcel_Shared_Date::PHPToExcel(time()));
    $objPHPExcel->getActiveSheet()->setCellValue('I3', $myrow['order_no']);
    $objPHPExcel->getActiveSheet()->setCellValue('I92', $myrow['order_no']);
    
    $objPHPExcel->getActiveSheet()->setCellValue('K3', "Our Order#" . $myrow['order_no']);
    $objPHPExcel->getActiveSheet()->setCellValue('K92', "Our Order#" . $myrow['order_no']);
    
    $objPHPExcel->getActiveSheet()->setCellValue('J3', sql2date($myrow['ord_date']));
    $objPHPExcel->getActiveSheet()->setCellValue('J92', sql2date($myrow['ord_date']));
    
    $objPHPExcel->getActiveSheet()->setCellValue('I5', $myrow['customer_ref']);
    $objPHPExcel->getActiveSheet()->setCellValue('I94', $myrow['customer_ref']);
    
    //$delivery_address = $myrow['delivery_address'];
    $delivery_address= explode("\n", $myrow['delivery_address']);
    //$objPHPExcel->getActiveSheet()->setCellValue('B12', $myrow['delivery_address']);
    $objPHPExcel->getActiveSheet()->setCellValue('B12', $delivery_address[0]);$objPHPExcel->getActiveSheet()->setCellValue('B101', $delivery_address[0]);
    $objPHPExcel->getActiveSheet()->setCellValue('B13', $delivery_address[1]);$objPHPExcel->getActiveSheet()->setCellValue('B102', $delivery_address[1]);
    $objPHPExcel->getActiveSheet()->setCellValue('B14', $delivery_address[2]);$objPHPExcel->getActiveSheet()->setCellValue('B103', $delivery_address[2]);
    $objPHPExcel->getActiveSheet()->setCellValue('B15', $delivery_address[3]);$objPHPExcel->getActiveSheet()->setCellValue('B104', $delivery_address[3]);
    $objPHPExcel->getActiveSheet()->setCellValue('B16', $delivery_address[4]);$objPHPExcel->getActiveSheet()->setCellValue('B105', $delivery_address[4]);
    
    $supp_address = '';
    if ($myrow['address'] != null) {
        $supp_address = $myrow['notify_address'];
    } else if ($myrow['address'] != $myrow['delivery_address']) {
        $supp_address = $myrow['address'];
    }
    //$objPHPExcel->getActiveSheet()->setCellValue('I12', $supp_address);
    $supp_address = explode("\n", $supp_address);
    $objPHPExcel->getActiveSheet()->setCellValue('I12', $supp_address[0]);$objPHPExcel->getActiveSheet()->setCellValue('I101', $supp_address[0]);
    $objPHPExcel->getActiveSheet()->setCellValue('I13', $supp_address[1]);$objPHPExcel->getActiveSheet()->setCellValue('I102', $supp_address[1]);
    $objPHPExcel->getActiveSheet()->setCellValue('I14', $supp_address[2]);$objPHPExcel->getActiveSheet()->setCellValue('I103', $supp_address[2]);
    $objPHPExcel->getActiveSheet()->setCellValue('I15', $supp_address[3]);$objPHPExcel->getActiveSheet()->setCellValue('I104', $supp_address[3]);
    
    $objPHPExcel->getActiveSheet()->setCellValue('K17', $myrow['area']);$objPHPExcel->getActiveSheet()->setCellValue('K106', $myrow['area']);
    $objPHPExcel->getActiveSheet()->setCellValue('B20', $precarriageby);$objPHPExcel->getActiveSheet()->setCellValue('B109', $precarriageby);//PRE CARRIAGE BY
    $objPHPExcel->getActiveSheet()->setCellValue('D20', $placeofreceipt);$objPHPExcel->getActiveSheet()->setCellValue('D109', $placeofreceipt);//PLACE OF RECEIPT BY PRE-CARRIER
    $objPHPExcel->getActiveSheet()->setCellValue('B22', $vesselflightno);$objPHPExcel->getActiveSheet()->setCellValue('B111', $vesselflightno);//VESSEL/FLIGHT#
    $objPHPExcel->getActiveSheet()->setCellValue('D22', $portofloading);$objPHPExcel->getActiveSheet()->setCellValue('D111', $portofloading);//Port of loading
    $objPHPExcel->getActiveSheet()->setCellValue('B24', $portofdischarge);$objPHPExcel->getActiveSheet()->setCellValue('B113', $portofdischarge);//Port of discharge
    $objPHPExcel->getActiveSheet()->setCellValue('D24', $finaldestination);$objPHPExcel->getActiveSheet()->setCellValue('D113', $finaldestination);//Final Destination
    
    if (strlen($containerno) > 0)
        $objPHPExcel->getActiveSheet()->setCellValue('B26', "Container#" . $containerno);//Container#
    if (strlen($sealno) > 0)
        $objPHPExcel->getActiveSheet()->setCellValue('B27', "Seal#" . $sealno);//Container#
    
    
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
    
    $doc = new Cart(ST_SALESORDER, array($from));
    $doc->trans_type = ST_SALESORDER;
    $doc->trans_no = $from;
    $doc->read(ST_SALESORDER, $from);
    
    $current_category = '';
    $current_item_prefix = '';
    $current_item_suffix = '';
    
    $current_line =0;
    
    //Write line items
    $row = 29; $row1 = 118;
    foreach($doc->line_items as $line_no => $line) {
        
        $hsn = '';
        $item_info1 = get_item_short_info($doc->line_items[$line_no]->stock_id);
        if ($show_hsn > 0 && $hsnsize > 0 && $item_info1[hscode] != null) {
            $hsn = "(HSN:";
            $hsn .= substr($item_info1[hscode], 0, $hsnsize);
            $hsn .= ")";
        }
        
        $row = nextrow($row);
        if ($current_category != $doc->line_items[$line_no]->category_description) {
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($doc->line_items[$line_no]->category_description) . $hsn);
            $row = nextrow($row);
            $current_category = $doc->line_items[$line_no]->category_description;
        }
        $item_description = explode(":", $doc->line_items[$line_no]->item_description);
        //error_log(sprintf(_("@@@@@YIS::rep10933.php::main()::Item Description PART 1:: %s "), $item_description[0]));
        
        if ($current_line != $doc->line_items[$line_no]->slno) {
        //if ($current_item_prefix != $item_description[0]) {
            $current_line = $doc->line_items[$line_no]->slno;
            //$row = nextrow($row);
            $row++;
            //$objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_description[0]));
            //$row++;
            
            if (count($item_description) > 1) {
                $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_description[0]));
                $row++;
            } 
            
//             else {
//                 //Show line details here
//                 //$rep->TextColLines(0, 3, $doc->get_slno_item_string($doc->line_items[$line_no]->slno), - 2);
//                 $strline = explode(":", $doc->get_slno_item_string($doc->line_items[$line_no]->slno));
//                 for ($k = 0; $k < count($strline); $k++) {
//                     $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($strline[$k]));
//                     $row++;
//                 }
//             }

            
            
            $current_item_prefix = $item_description[0];
            
            $item_info = get_item($doc->line_items[$line_no]->stock_id);
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode("Dimension per piece - " . $item_info["item_size"] . "=" . $item_info["units_dimension"] . $item_info["dimension_units"]));
            $row++;
            
            if ($doc->get_slno_count($doc->line_items[$line_no]->slno) > 1) {
                $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode("Total Area - " . $doc->get_slno_item_count($doc->line_items[$line_no]->slno) * $item_info["units_dimension"] . " " . $item_info["dimension_units"]));
                $row++;
            }
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode("Packing: Case Pack " . $doc->get_slno_qty_count($doc->line_items[$line_no]->slno)));
            $row++;
            
            if ($doc->get_slno_count($doc->line_items[$line_no]->slno) > 1) {
                $pkg_string = $doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno);
                $pkg_string .= ($doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->packages . "S" : $doc->line_items[$line_no]->packages);
                $pkg_string .= " @ ";
                $pkg_string .= $doc->get_slno_qty_count($doc->line_items[$line_no]->slno);
                $pkg_string .= ($doc->get_slno_qty_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->units. "S" : $doc->line_items[$line_no]->units);
//                 $pkg_string .= "               Total:  " . $doc->get_slno_count($doc->line_items[$line_no]->slno) . " Designs(";
//                 $pkg_string .= $doc->get_slno_item_qty_string($doc->line_items[$line_no]->slno) . ")";
                
                $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($pkg_string));
                
                
                $quantity= ($doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) > 1 ?
                        $doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) * $doc->get_slno_qty_count($doc->line_items[$line_no]->slno) :
                        $doc->get_slno_qty_count($doc->line_items[$line_no]->slno));
                $objPHPExcel->getActiveSheet()->setCellValue('J' . $row, valueFormat($quantity, $rep->currency, $dec));
                $objPHPExcel->getActiveSheet()->setCellValue('K' . $row, valueFormat($doc->line_items[$line_no]->price, $rep->currency, $dec));
                $objPHPExcel->getActiveSheet()->setCellValue('L' . $row, valueFormat($quantity* $doc->line_items[$line_no]->price, $rep->currency, $dec));
                
                
                $item_string = $doc->get_slno_item_string($doc->line_items[$line_no]->slno);
                if (strlen($item_string) > 0) {
                    $item_string_exploded = explode(":", $item_string);
                    for ($i = 0; $i < count($item_string_exploded); $i++) {
                        $row++;
                        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_string_exploded[$i]));
                    }
                }
                
                $marksarray = explode("\n", $doc->line_items[$line_no]->marks);
                foreach ($marksarray as $value) {
                    $printval = explode(":", $value);
                    switch (trim($printval[0])) {
                        case "Item":
                            if (strlen(trim($printval[1])) > 0) {
                                $row++;
                                $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode(trim($printval[1])));
                                $row++;
                            }
                            else {
                                $row++;
                            }
                    }
                }
            }
            //$row++;
        }
        
        $quantity = ($doc->line_items[$line_no]->package_quantity > 0 ?
                $doc->line_items[$line_no]->package_quantity * $doc->line_items[$line_no]->quantity : $doc->line_items[$line_no]->quantity);
        //Print the line item details only if the line item is not part of an assortment
        if ($doc->get_slno_count($doc->line_items[$line_no]->slno) == 1) {
            //$objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_description[1]));
            $pkg_string = $item_description[1];
            $pkg_string .= "  " . $doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno);
            $pkg_string .= ($doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->packages . "S" : $doc->line_items[$line_no]->packages);
            $pkg_string .= " @ ";
            $pkg_string .= $doc->get_slno_qty_count($doc->line_items[$line_no]->slno);
            $pkg_string .= ($doc->get_slno_qty_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->units. "S" : $doc->line_items[$line_no]->units);
            
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($pkg_string));
            $objPHPExcel->getActiveSheet()->setCellValue('J' . $row, valueFormat($quantity, $rep->currency, $dec));
            $objPHPExcel->getActiveSheet()->setCellValue('K' . $row, valueFormat($doc->line_items[$line_no]->price, $rep->currency, $dec));
            $objPHPExcel->getActiveSheet()->setCellValue('L' . $row, valueFormat($quantity* $doc->line_items[$line_no]->price, $rep->currency, $dec));
            $row++;
        }
        $SubTotal += $quantity* $doc->line_items[$line_no]->price;
        
        //$objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($doc->line_items[$line_no]->item_description));
        //$row++;
    }
    
    $package_count = $doc->get_slno_total_unique_pkg_count();
    if ($package_count > 0) {
        $row++;
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, "Total Package Count: " . $package_count. " BALES");
    }
    if ($myrow['comments'] != "")
    {
        //$row++;
        //$objPHPExcel->getActiveSheet()->setCellValue('B' . $row, $myrow['comments']);
        $order_comments = explode("\n", $myrow['comments']);
        for ($i = 0; $i < count($order_comments); $i++) {
            $row++;
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, $order_comments[$i]);
        }
    }
    
    
    
    if ($Discount > 0) {
        $row++;
        $objPHPExcel->getActiveSheet()->setCellValue('L' . $row, $SubTotal);
    }
    if ($DisplayFreight > 0) {
        
    }
    if ($DisplayServiceCharge > 0) {
        
    }
    $DisplayTotal = valueFormat($myrow["freight_cost"] + $SubTotal + $myrow["service_charge"], $myrow['curr_code'], $dec);
    //Consider tax items later
    
    if ($row < $row1)
        $objPHPExcel->getActiveSheet()->setCellValue('L80', $DisplayTotal);
    else 
        $objPHPExcel->getActiveSheet()->setCellValue('L169', $DisplayTotal);//Print total on second page
    
    $words =convertCurrencyToWords($myrow["freight_cost"] + $SubTotal + $myrow["service_charge"], $myrow['curr_code']);
    
    if ($words != "") {
        if ($row < $row1)
            $objPHPExcel->getActiveSheet()->setCellValue('B80', $words);
        else 
            $objPHPExcel->getActiveSheet()->setCellValue('B169', $words);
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