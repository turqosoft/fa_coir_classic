<?php
//Unused file use 10931.php instead
//04042017::Ticket#242 - Print Sales order in Excel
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

function checkPage($report) {
    $success = false;
    if ($report->row < $report->bottomMargin - (1 * $report->lineHeight)) {
        $report->NewPage();
        $success = true;
    }
    return $success;
}
//----------------------------------------------------------------------------------------------------

function print_sales_orders()
{
	global $path_to_root;

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$print_as_quote = $_POST['PARAM_4'];
	$comments = $_POST['PARAM_5'];
	$orientation = $_POST['PARAM_6'];
	
	$destination = 1;
	if ($destination)
		include_once($path_to_root . "/reporting/includes/excel_report.inc");
	else
		include_once($path_to_root . "/reporting/includes/pdf_report.inc");
	$orientation = ($orientation ? 'L' : 'P');

	$dec = user_price_dec();

	$cols =   array(3, 65, 200, 330, 405, 480, 550);
	$headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("Quantity"), _("Rate"),  _("Amount"));
	$aligns = array('left', 'left', 'left', 'center', 'right', 'right');
	$params = array('comments' => $comments);
	$cur = get_company_Pref('curr_default');
	$rep = new FrontReport(_('PROFORMA INVOICE'), "SalesOrderBulk", user_pagesize(), 9, $orientation);
	//$rep->SetHeaderType("header3");
	
    if ($orientation == 'L')
    	recalculate_cols($cols);
    
    for ($i = $from; $i <= $to; $i++) {
        $myrow = get_sales_order_header($i, ST_SALESORDER);
        if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
            continue;
        }
        $baccount = get_default_bank_account($myrow['curr_code']);
        $params['bankaccount'] = $baccount['id'];
        $branch = get_branch($myrow["branch_code"]);
        
        $rep->SetHeaderType("header2_2");
        $rep->currency = $myrow['curr_code'];
        $currencysymbol = getBranchCurrencySymbol($rep->currency);
        
    	$rep->Font();
    	$rep->Info($params, $cols, $headers, $aligns, $cols2, $headers2, $aligns2);
    	$contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
    	$rep->NewPage();
    	
    	$miscstring = get_misc_string(ST_SALESORDER, $i);
    	if ($miscstring != '') {
    	    $miscstringarray = explode("\n", $miscstring);
    	    error_log(sprintf(_("YIS::rep1093.php::print_sales_orders()::Where:: %s "), "5"));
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
    	 
    	error_log(sprintf(_("YIS::rep1093.php::print_sales_orders()::Current Row=====:: %s "), $rep->row));
    	$rep->row = 2;
//     	$line_one = "Container No.-" . $containerno . "  Seal No.-" . $sealno;
//     	$rep->sheet->writeString(5, 0, $line_one, $this->formatHeaderRight);
    	//$rep->sheet->writeString(2, 2, $myrow['order_no'] . " " . sql2date($myrow['ord_date']), $rep->formatHeaderRight);//PI number and date
    	$rep->TextCol(3, 2, $myrow['order_no'] . " " . sql2date($myrow['ord_date']));
 //   	$rep->sheet->writeString(2, 4, $myrow['customer_ref'], $rep->formatHeaderRight);//Exporter reference
   	    //$rep->sheet->writeString(4, 2, $myrow['customer_ref'], $rep->formatHeaderRight);//This writes to a merged row, so loosing data - fix this - Buyer's order no. and date
//     	$this->sheet->writeString(5, 2, _("Other Reference(s)"), $this->formatHeaderRight);//Other references
    	 

    	$rep->sheet->writeString(10, 0, $myrow['delivery_address'], $rep->formatHeaderRight);
    	if ($myrow['address'] != null) {
    	   $rep->sheet->writeString(10, 2, $myrow['notify_address'], $rep->formatHeaderRight);
    	} else if ($myrow['address'] != $myrow['delivery_address']) {
    	    $rep->sheet->writeString(10, 2, $myrow['address'], $rep->formatHeaderRight);
    	}
    	 
    	$rep->sheet->writeString(14, 2, _("INDIA"), $rep->formatHeaderRight);
    	$rep->sheet->writeString(14, 4, $myrow['area'], $rep->formatHeaderRight);
    	$payment_terms = get_payment_terms($myrow['payment_terms']);
    	$rep->sheet->writeString(16, 2, $payment_terms['terms'], $rep->formatHeaderRight);
    	
    	$rep->sheet->writeString(16, 0, $precarriageby, $rep->formatHeaderRight);
    	$rep->sheet->writeString(18, 0, $vesselflightno, $rep->formatHeaderRight);
    	$rep->sheet->writeString(20, 0, $portofdischarge, $rep->formatHeaderRight);
    	$rep->sheet->writeString(16, 1, $placeofreceipt, $rep->formatHeaderRight);
    	$rep->sheet->writeString(18, 1, $portofloading, $rep->formatHeaderRight);
    	$rep->sheet->writeString(20, 1, $finaldestination, $rep->formatHeaderRight);
    	 
    	$result = get_sales_order_details($i, ST_SALESORDER);
    	$SubTotal = 0;
    	$items = $prices = array();
    	
    	$current_category = "";
    	$current_size = "";
    	$current_marks = "";
    	$Discount = 0;
    	$package_count = 0;
    	 
    	if ($incoterms) {
    	    $rep->sheet->writeString(22, 3, $incoterms, $rep->formatHeaderRight);
    	}
    	$rep->sheet->writeString(22, 5, $myrow['curr_code'], $rep->formatHeaderRight);
    	
    	$rep->NewLine(22);
    	while ($myrow2=db_fetch($result)) {
    	    //$rep->NewLine();
    	    $row++;
    	    error_log(sprintf(_("YIS::rep1093.php::print_sales_orders()::Inside***:: %s "), "Sales order details"));
    	    error_log(sprintf(_("YIS::rep1093.php::print_sales_orders()::Category:: %s "), $myrow2['category_description']));
    	    //$current_row = $rep->row;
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
    	            $rep->TextCol(0, 3, $category_comments);
    	            $rep->NewLine();
    	        }
    	        if ($current_category != null && $current_category != "") {//Do not add a new line for the first category
    	            $rep->NewLine();
    	        }
    	        //$rep->sheet->writeString($row, 0, $myrow2['category_description'] . ":SIZE:" . $myrow2['item_size'], $rep->formatHeaderRight);
    	        $rep->TextCol(0, 3, $myrow2['category_description'] . ":SIZE:" . $myrow2['item_size']);
    	        $rep->NewLine();
    	        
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
    	                                $rep->Font('bold');
    	                                //$rep->Font('underline');
    	                                $rep->TextCol(0, 5, trim($val), -2);
    	                                $rep->NewLine();
    	                                $rep->Font();
    	                            } else {
    	                                $rep->row = $rep->row+5;
    	                                $rep->Font('italic');
    	                                $rep->TextCol(0, 5, trim($val), -2);
    	                                $rep->NewLine();
    	                                $rep->Font();
    	                            }
    	        
    	                            $rep->TextCol(0, 5, "MARKS: " . trim($printval[1]), -2);
    	                            $rep->NewLine();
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
    	    $rep->Font();

    	    /*
    	     * Print item details
    	     */
    	    $items[] = $myrow2['stk_code'];
    	    $SubTotal += $Net;
    	    
    	    if ($myrow['curr_code'] != LOCAL_CURRENCY) {
    	        $DisplayPrice = number_format2($myrow2["unit_price"],$dec);
    	        $DisplayQty = number_format2($myrow2["quantity"],get_qty_dec($myrow2['stk_code']));
    	        $DisplayNet = number_format2($Net,$dec);
    	    } else {
    	        $DisplayPrice = formatInIndianStyle($myrow2["unit_price"]);
    	        $DisplayQty = formatInIndianStyle($myrow2["quantity"]);
    	        $DisplayNet = formatInIndianStyle($Net);
    	    }
    	    
    	    if ($myrow['curr_code'] != LOCAL_CURRENCY) {//Export Order
    	        //Print items marks for internations only
    	        $marksarray = explode("\n", $myrow2['marks']);
    	        foreach ($marksarray as $value) {
    	            $printval = explode(":", $value);
    	            switch (trim($printval[0])) {
    	                case "Item":
    	                    if (strlen(trim($printval[1])) > 0) {
    	                        $rep->TextCol(0, 1, trim($printval[1]), -2);
    	                        $rep->NewLine();
    	                    }
    	                   break;
    	            }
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
    	    $itemrow = $rep->row;
    	    $rep->TextCol(0, 3, $item_string, -2);
    	    $nextitemrow = $rep->row;

    	    $rep->row = $itemrow;
    	    $rep->fontSize += 2;
    	    if ($myrow2['package_quantity'] > 0) {
    	        $rep->TextCol(3, 4,	$myrow2['package_quantity'] * $myrow2['quantity'], -2);
    	    } else {
    	        $rep->TextCol(3, 4,	$myrow2['quantity'], -2);
    	    }
    	    $rep->TextCol(4, 5,	$DisplayPrice, -2);
    	    $rep->TextCol(5, 6,	$DisplayNet, -2);
    	    $rep->fontSize -= 2;
    	    $rep->row = $nextitemrow;
    	    	
    	    $rep->fontSize = $currentfontsize;
    	    $rep->NewLine();
    	}
    	
    }
	$rep->End();
}

?>