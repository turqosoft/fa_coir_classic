<?php
/**********************************************************************
    Copyright (C) YIS
    YIS::Modified::07072016::#51-Fixed total caluclation issue.
    10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
    27102017::Ticket#455: Tax Invoice for Sales - item tax not calculated properly
***********************************************************************/
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// Title:	Print Invoices
// ----------------------------------------------------------------

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

//include_once($path_to_root . "/includes/currency_functions.inc");
include_once($path_to_root . "/includes/number_to_word.inc");//YIS::Added::23082015

//----------------------------------------------------------------------------------------------------

print_invoices();

//----------------------------------------------------------------------------------------------------

function print_invoices()
{
	global $path_to_root, $alternative_tax_include_on_docs, $suppress_tax_rates, $no_zero_lines_amount;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$pay_service = $_POST['PARAM_4'];
	$comments = $_POST['PARAM_5'];
	$customer = $_POST['PARAM_6'];
	$orientation = $_POST['PARAM_7'];
	
	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

 	$fno = explode("-", $from);
	$tno = explode("-", $to);
	$from = min($fno[0], $tno[0]);
	$to = max($fno[0], $tno[0]);

	//Header text available in doctext.inc
//	$cols =   array(4,			5,     			200,    				300,   						422,     	495,    	540);
//	$aligns = array(			'left', 			'left',					'left',						'right', 	'right', 	'right');
	
// 	$cols =   array(10, 125, 300, 350, 410, 490);
// 	$aligns = array('left', 'left', 'left', 'right', 'left', 'right');
	
	//array(_("Marks & Nos./Container No."), _("No. & Kind of Pkgs"), _("Goods"), _("Quantity"), _("Rate"),  _("Amount"), _("HSN Code"), _("IGST %"), _("Inv. Value"), _("IGST Amt."));
	
	//230-goods, 270-quantity,300-rate,360-amount, 420-hsn code, 450-igst%, 500-inv value, 550-igst amt
	$cols =   array(2, 110, 190, 220, 270, 300, 360, 420, 450, 500, 550);
	$aligns = array('left', 'left', 'left', 'right', 'right', 'right', 'center', 'center', 'right', 'right');
	
	$exchange_rate = 0;
	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');

	if ($email == 0)
		$rep = new FrontReport(_('TAX INVOICE'), "TaxInvoiceBulk", user_pagesize(), 9, $orientation);
	if ($orientation == 'L')
		recalculate_cols($cols);
	
		
    $Net = 0;
    $NetIncTax = 0;
    $TaxValue = 0;
    $Discount = 0;
		
	for ($i = $from; $i <= $to; $i++)
	{
			if (!exists_customer_trans(ST_SALESINVOICE, $i))
				continue;
			$sign = 1;
			$myrow = get_customer_trans($i, ST_SALESINVOICE);

			if($customer && $myrow['debtor_no'] != $customer) {
				continue;
			}
			$baccount = get_default_bank_account($myrow['curr_code']);
			$params['bankaccount'] = $baccount['id'];

			$branch = get_branch($myrow["branch_code"]);

			$sales_order = get_sales_order_header($myrow["order_"], ST_SALESORDER);
			if ($email == 1)
			{
				$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
				$rep->title = _('TAX INVOICE');
				$rep->filename = "Invoice" . $myrow['reference'] . ".pdf";
			}

			//$rep->SetHeaderType('Header2');
			/*
			 * Yukti::Use a separate quotation for international orders
			 */
			if ($myrow['curr_code'] == LOCAL_CURRENCY)
				$rep->SetHeaderType('Header2');
			else 
				$rep->SetHeaderType('Header2_2_taxinv');
				
			$rep->currency = $myrow['curr_code'];//Modified to handle quote specific currency
			
			$exchange_rate = get_exchange_rate_from_home_currency($myrow['curr_code'], sql2date($myrow['tran_date']));
			
			/*
			 * Get the currency symbol for this currency code
			 */
			$currencysymbol = getBranchCurrencySymbol($rep->currency);
			
			$rep->Font();
			$rep->Info($params, $cols, null, $aligns);

			$contacts = get_branch_contacts($branch['branch_code'], 'invoice', $branch['debtor_no'], true);
			$baccount['payment_service'] = $pay_service;
			$rep->SetCommonData($myrow, $branch, $sales_order, $baccount, ST_SALESINVOICE, $contacts);
			$rep->NewPage();
			
   			$result = get_customer_trans_details(ST_SALESINVOICE, $i);
			
			//HSN Size
			$hsnsize = get_company_pref('hsn_size');
			//Show HSN on sales reports
			$show_hsn = get_company_pref('show_sales_hsn');
			$hsn = '';
			

			//YIS::Added::09182013::Add Category description to Quote PDF reports
			$current_category = "";
			$Discount = 0;//YIS::Added::09112013
			$Discountpercent = 0;//YIS::Added::09112013
			
			$itemrow = 0;
			
			//YIS::Print Incoterms just above rate, before the first category being printed
			$currentfontsize =$rep->fontSize;
			$rep->fontSize = 9;
			$rep->Font('bold');
			$rep->TextCol(4, 5,	$rep->formData['incoterms'], -2);//YIS::Replace this hard coded value
			$rep->fontSize = $currentfontsize;
			$rep->Font();
			
			$tax_rate = 0;
			$SubTotal = 0;
			$SubTotalIncTax = 0;
			$SubTotalTaxValue = 0;
			$totl_pack_count = 0;
			$package = '';
			
			$unit = '';
			$cust_currency = '';

			while ($myrow2=db_fetch($result))
			{
			    $unit = $myrow2["units"];
			    $cust_currency = $rep->currency;
			}
			
			$tmpfontsize = $rep->fontSize;
			$rep->fontSize = 7;
			$rep->Font('bold');
			$rep->TextCol(3, 4,	$unit . '    ', -2);
			$rep->TextCol(4, 5,	' PER/'.$unit, -2);
			$rep->TextCol(5, 6,	$cust_currency . '    ', -2);
			$rep->fontSize = $tmpfontsize;
			$rep->Font();
			
			
			$result = get_customer_trans_details(ST_SALESINVOICE, $i);
			while ($myrow2=db_fetch($result))
			{
			    $hsn = '';
			    $item_info = get_item_short_info($myrow2['stock_id']);
			    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
			        $hsn = substr($item_info['hscode'], 0, $hsnsize);
			    }
			    
			    $item_description = ($myrow2["package_quantity"] > 0 ? $myrow2["package_quantity"] . " " . $myrow2['packages'] . " (" . $item_info['item_size'] . ") @ " . $myrow2["quantity"] . " " . $myrow2["units"] :
			            $item_info['item_size'] . " @ " . $myrow2["quantity"] . " " . $myrow2["units"]);
			    //$item_description = $myrow2["package_quantity"] . " " . $myrow2['packages'] . " (" . $item_info['item_size'] . ") @ " . $myrow2["quantity"] . " " . $myrow2["units"];
			    
			    $tax_rate = 0;
			    $tax_rate = get_item_tax_rate($myrow2['stock_id']);//27102017::Ticket#455: Tax Invoice for Sales - item tax not calculated properly
			    
				checkPage($rep);
				/*
				 * Initialize total variables
				 */
				$package = $myrow2['packages'];
				$totl_pack_count += $myrow2["package_quantity"];
				$netvalue = $myrow2["package_quantity"] > 0 ? $myrow2["unit_price"] * $myrow2["quantity"] * $myrow2["package_quantity"] : $myrow2["unit_price"] * $myrow2["quantity"];
				$Net = round2($netvalue, user_price_dec());
				$NetIncTax = round2($netvalue * $exchange_rate + $netvalue * $exchange_rate * .01 * $tax_rate, user_price_dec());
				$TaxValue = round2($netvalue * $exchange_rate * .01 * $tax_rate, user_price_dec());
				$Discount += $myrow2["package_quantity"] > 0 ? $myrow2["discount_percent"] * $myrow2["unit_price"] * $myrow2["quantity"] * $myrow2["package_quantity"] : $myrow2["discount_percent"] * $myrow2["unit_price"] * $myrow2["quantity"];
				
				$Discountpercent = $myrow2["discount_percent"];
				$prices[] = $Net;
				
				$lastrow = 0;
				
				/*
				 * Print category MARKS & category description
				 */
				if ($current_category != $myrow2['category_description']) {
					$rep->NewLine();
					$currentrow = $rep->row;
					$rep->Font('bold');
					/*
					 * Add Category Marks here only for international shipments 
					 */
					if ($myrow['curr_code'] != LOCAL_CURRENCY) {
						$marksarray = explode("\n", $myrow2['marks']);
						foreach ($marksarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
								case "Category":
									$rep->TextColLines(0, 1, trim($printval[1]), -2);
									$currentrow = $rep->row;
							}
						}
						$lastrow = $rep->row;
						$rep->row = $currentrow;
						$rep->TextColLines(0, 5, $myrow2['category_description'], -2);
					} else {
						$lastrow = $rep->row;
						$rep->row = $currentrow;
						$rep->TextColLines(0, 5, $myrow2['category_description'] . $hsn, -2);
					}
					$current_category = $myrow2['category_description'];
					/*
					 * Check current row, if marks row has surpassed category row or viceversa
					 */
					if ($rep->row < $lastrow) $lastrow = $rep->row;
					$itemrow = $lastrow;
					$rep->Font();
				}
				
				/*
				 * Print item details
				 */
				$items[] = $myrow2['stock_id'];
				$SubTotal += $Net;
				$SubTotalIncTax += $NetIncTax;
				$SubTotalTaxValue += $TaxValue;
				
				$quantity= $myrow2["package_quantity"] > 0 ? $myrow2["quantity"] * $myrow2["package_quantity"] : $myrow2["quantity"];
				
				if ($myrow['curr_code'] != LOCAL_CURRENCY) {
					$DisplayPrice = number_format2($myrow2["unit_price"],$dec);
					$DisplayQty = number_format2($quantity,get_qty_dec($myrow2['stock_id']));
					$DisplayNet = number_format2($Net,$dec);
					$DisplayNetTax = number_format2($NetIncTax,$dec);
				} else {
					$DisplayPrice = formatInIndianStyle($myrow2["unit_price"]);
					$DisplayQty = formatInIndianStyle($quantity);
					$DisplayNet = formatInIndianStyle($Net);
					$DisplayNetTax = formatInIndianStyle($NetIncTax);
				}
				
				
				$currentrow = $rep->row;
				$rep->row = $itemrow;
				$currentrow = $itemrow;
				
				$currentfontsize =$rep->fontSize;
				$rep->fontSize = 8;
				
				//$rep->TextColLines(0, 2, $myrow2['description'], -2);
				$rep->TextColLines(0, 3, $item_description, -2);
				

				if ($rep->row < $itemrow) $itemrow = $rep->row;
				if ($next_row < $rep->row) $next_row = $rep->row;
				$rep->row = $currentrow;
				
				$rep->TextCol(3, 4,	$DisplayQty . "    ", -2);
				$rep->TextCol(4, 5,	$DisplayPrice, -2);
				$rep->TextCol(5, 6,	$DisplayNet, -2);
				$rep->TextCol(6, 7,	$hsn, -2);
				//$rep->TextCol(7, 8,	'12%', -2);
				$rep->TextCol(7, 8,	$tax_rate . "%", -2);
				$rep->TextCol(8, 9,	$DisplayNetTax, -2);
				$rep->TextCol(9, 10,$TaxValue, -2);
				
				$rep->fontSize = $currentfontsize;
				$rep->Font();
				
				$rep->row = $itemrow;
			}


			//$totl_pack_count
			$rep->NewLine();
			$rep->TextColLines(0, 3, "TOTAL " . $totl_pack_count . " " . $package, -2);
			
			
			//YIS::Modify::08092013
			$memo = get_comments_string(ST_SALESINVOICE, $i);
			if ($memo != "")
			{
				$rep->NewLine();
				$rep->TextColLines(0, 3, $memo, -2);
			}

// 			if ($rep->row < $rep->bottomMargin + (22 * $rep->lineHeight))
// 				$rep->NewPage();
				
			
			if ($myrow['curr_code'] == LOCAL_CURRENCY)
				$rep->row = $rep->bottomMargin + (21 * $rep->lineHeight);
			else
				$rep->row = $rep->bottomMargin + (21 * $rep->lineHeight);
				
			//YIS::Modify::08092013
   			$DisplaySubTot = formatInIndianStyle($SubTotal);
   			$DisplayFreight = number_format2($sign*$myrow["ov_freight"],$dec);
   			
   			//YIS::Added::07072016::Service charge
   			$DisplayServiceCharge = number_format2($sign*$myrow["ov_service_charge"],$dec);


   			if ($myrow['curr_code'] == LOCAL_CURRENCY)
   			{
       			$rep->TextCol(2, 3, _("Sub-total"), -2);
    			$rep->TextCol(5, 6,	$DisplaySubTot, -2);
    			$rep->NewLine();
   			
    			if ($Discountpercent > 0) {
    				$rep->TextCol(2, 3, _("Less Discount"), -2);//Modified
    				$rep->TextCol(5, 6,	number_format2($Discount, $dec), -2);
    				$rep->NewLine();
    			}
    			
    			if ($DisplayFreight > 0) {
    				$rep->TextCol(2, 3, _("Freight"), -2);
    				$rep->TextCol(5, 6,	$DisplayFreight, -2);
    				$rep->NewLine();
    			}
    
    			if ($DisplayServiceCharge > 0) {
    				$rep->TextCol(2, 3, _("Service Charge"), -2);
    				$rep->TextCol(5, 6,	$DisplayServiceCharge, -2);
    				$rep->NewLine();
    			}
			
    			//YIS::Tax printing starts here
    			$rep->NewLine();
    			$tax_items = get_trans_tax_details(ST_SALESINVOICE, $i);
    			$first = true;
    			while ($tax_item = db_fetch($tax_items))
    			{
    				if ($tax_item['amount'] == 0)
    					continue;
    				$DisplayTax = number_format2($sign*$tax_item['amount'], $dec);
    				 
    				if (isset($suppress_tax_rates) && $suppress_tax_rates == 1)
    					$tax_type_name = $tax_item['tax_type_name'];
    				else
    					$tax_type_name = $tax_item['tax_type_name']." (".$tax_item['rate']."%) ";
    			
    				if ($tax_item['included_in_price'])
    				{
    					if (isset($alternative_tax_include_on_docs) && $alternative_tax_include_on_docs == 1)
    					{
    						if ($first)
    						{
    							//YIS::Modify::24122015::Vertically align with Total
    							$rep->TextCol(2, 3, _("Total Tax Excluded"), -2);
    							$rep->TextCol(5, 6,	number_format2($sign*$tax_item['net_amount'], $dec), -2);
    							$rep->NewLine();
    						}
    						$rep->TextCol(1, 3, $tax_type_name, -2);
    						$rep->TextCol(5, 6,	$DisplayTax, -2);
    						$first = false;
    					}
    					else
    						$rep->TextCol(1, 4, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
    				}
    				else
    				{
    					$rep->TextCol(2, 3, $tax_type_name, -2);
    					$rep->TextCol(5, 6,	$DisplayTax, -2);
    				}
    				$rep->NewLine();
    			}
   			}
			$AmountTotal = $SubTotal - $Discount + $myrow["ov_freight"] + $myrow["ov_gst"] + $myrow["ov_freight_tax"]+ $myrow["ov_service_charge"];
			//YIS::Tax printing ends here
			
			$doctype = ST_SALESINVOICE;
			$rep->NewLine();
			$rep->Font('bold');
			
			$center = ($rep->pageWidth - $rep->rightMargin - $rep->leftMargin) / 2;
			$lower = $rep->bottomMargin + 8 * $rep->lineHeight;
//			$rep->TextWrap($center+45, $lower+88, 50, _("Total(" . $rep->currency . ")"), 'left');
				
			if ($myrow['curr_code'] != LOCAL_CURRENCY) {
				$DisplayTotal = number_format2($AmountTotal, $dec);//YIS::Added::091182013::Round to the nearest number
				$words = price_in_words(round($AmountTotal), ST_SALESQUOTE);//International price
			}
			else {
				//YIS::24122015::Modified::Round off Local amount totals
				$DisplayTotal = formatInIndianStyle(round($sign*($AmountTotal)));
				$numtostring = new num_to_string();
				//YIS::24122015::Modified::Round off Local amount totals
				$words = $numtostring->get_string(round($AmountTotal));
				
			}

			$rep->Font();
			$currentfontsize =$rep->fontSize;
			$rep->fontSize = 8;
			//$rep->TextCol(5, 6,	$DisplayTotal, -2);//Total
			$rep->TextWrap($center+60, $lower+18, 70, $DisplayTotal, 'right');
			$rep->TextWrap($center+195, $lower+18, 70, $SubTotalIncTax, 'right');
			$rep->TextWrap($center+241, $lower+18, 70, $SubTotalTaxValue, 'right');
			$rep->fontSize = $currentfontsize;
			$rep->Font();
			
			$rep->NewLine();
			
			//Get the customer currency
			if ($words != "")
			{
				//$rep->TextCol(0, 7, $rep->currency . ": " . ucwords($words), - 2);//YIS::Added::091182013
				$rep->TextWrap($rep->leftMargin+5, $lower+3, 400, $rep->currency . ": " . ucwords($words), 'left');
				
			} else {
				$rep->TextCol(0, 7, $currency_symbol . ": " . "TEST", - 2);
			}
			$rep->Font();
						
			$rep->Font();
			if ($email == 1)
			{
				$rep->End($email);
			}
	}
	if ($email == 0)
		$rep->End();
}

function checkPage($report) {
	$success = false;
	if ($report->row < $report->bottomMargin + (15 * $report->lineHeight)) {
		$report->NewPage();
		$success = true;
	}
	return $success;
}

?>
