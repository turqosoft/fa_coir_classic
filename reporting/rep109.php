<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL, 
	as published by the Free Software Foundation, either version 3 
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
//YIS::Modified::07072016::Enhancement#33: SALES::Sales Reports Enhancement to reflect Service Charge
//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// Title:	Print Sales Orders
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

include_once($path_to_root . "/includes/number_to_word.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");
//----------------------------------------------------------------------------------------------------

print_sales_orders();

$print_as_quote = 0;

//YIS::Added::12082015::Format numbers depending on the currency
function valueFormat($inputvalue, $currency, $dec=0) {
	if ($currency != LOCAL_CURRENCY) {
		return number_format2($inputvalue, $dec);
	} else {
		return formatInIndianStyle($inputvalue);
	}
}


function print_sales_orders()
{
	global $path_to_root, $print_as_quote, $no_zero_lines_amount;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$print_as_quote = $_POST['PARAM_4'];
	$comments = $_POST['PARAM_5'];
	$orientation = $_POST['PARAM_6'];

	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

	//YIS::Modified::13082015::While adding tax details to the report
// 	$cols =   array(2, 80, 260, 330, 405, 480, 550);
// 	$aligns = array('left', 'left', 'center', 'right', 'center', 'right');
	$cols =   array(3, 65, 240, 330, 405, 480);
	$aligns = array('left', 'left', 'left', 'center', 'center', 'right');
	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	
	if ($email == 0)
	{
		if ($print_as_quote == 0)
			//YIS::Commented::12082015::
			//$rep = new FrontReport(_("SALES ORDER"), "SalesOrderBulk", user_pagesize(), 9, $orientation);
			$rep = new FrontReport(_("PROFORMA INVOICE"), "SalesOrderBulk", user_pagesize(), 9, $orientation);
		else
			//YIS::Commented::12082015
			//$rep = new FrontReport(_("QUOTE"), "QuoteBulk", user_pagesize(), 9, $orientation);
			$rep = new FrontReport(_("INVOICE"), "QuoteBulk", user_pagesize(), 9, $orientation);
	}
    if ($orientation == 'L')
    	recalculate_cols($cols);
    
	for ($i = $from; $i <= $to; $i++)
	{
		$myrow = get_sales_order_header($i, ST_SALESORDER);
		if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
			continue;
		}
		$baccount = get_default_bank_account($myrow['curr_code']);
		$params['bankaccount'] = $baccount['id'];
		$branch = get_branch($myrow["branch_code"]);
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			if ($print_as_quote == 1)
			{
				$rep->title = _('QUOTE');
				$rep->filename = "Quote" . $i . ".pdf";
			}
			else
			{
				//YIS::Commented::12082015::Special requirement
				//$rep->title = _("SALES ORDER");
				$rep->title = _("PROFORMA INVOICE");//YIS::All sales orders to be printed as proforma invoice
				$rep->filename = "SalesOrder" . $i . ".pdf";
			}
		}
		else
			//YIS::Commented::12082015::All sales orders to be printed as proforma invoice
			//$rep->title = ($print_as_quote==1 ? _("QUOTE") : _("SALES ORDER"));
			$rep->title = ($print_as_quote==1 ? _("QUOTE") : _("PROFORMA INVOICE"));
		
		//YIS::Commented::12082015
		//$rep->SetHeaderType('Header2');
		
		/*
		 * Yukti::Use separate templates for international and local orders
		 */
		if ($myrow['curr_code'] == LOCAL_CURRENCY)
			$rep->SetHeaderType('Header2');
		else
			$rep->SetHeaderType('Header2_2');
		
		//YIS::Commented::12082015::Use currency specific handling
		//$rep->currency = $cur;
		$rep->currency = $myrow['curr_code'];
		//YIS::Added::12082015::Get the currency symbol for this currency code
		$currencysymbol = getBranchCurrencySymbol($rep->currency);
		
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
		$rep->SetCommonData($myrow, $branch, $myrow, $baccount, ST_SALESORDER, $contacts);
		$rep->NewPage();
		
		$line_one = "Container No.-" . $rep->formData['containerno'] . "  Seal No.-" . $rep->formData['sealno'];
		$rep->TextColLines(0, 5,	$line_one, -2);
		//Print Sales Order Number
		$current_line = $rep->row;
		$rep->TextColLines(0, 5,	"PO#" . $rep->formData['customer_ref'], -2);
		$rep->row = $current_line;

		$result = get_sales_order_details($i, ST_SALESORDER);
		$SubTotal = 0;
		$items = $prices = array();
		
		$current_category = "";
		$current_size = "";
		$current_marks = "";
		$Discount = 0;
		
		//HSN Size
		$hsnsize = get_company_pref('hsn_size');
		//Show HSN on sales reports
		$show_hsn = get_company_pref('show_sales_hsn');
		$hsn = '';
		
		$subheading_row = $rep->row;
		
// 		if ($rep->formData['incoterms'])
// 		{
//     		//YIS::Print Incoterms just above rate, before the first category being printed
//     		$currentfontsize =$rep->fontSize; 
//     		$rep->fontSize = 9;
//     		$rep->Font('bold');
//     		$rep->TextCol(4, 5,	$rep->formData['incoterms'], -2);
//     		$rep->fontSize = $currentfontsize;
//     		$rep->Font();
// 		}
// 		//Print Currency
// 		$currentfontsize =$rep->fontSize;
// 		$rep->fontSize = 9;
// 		$rep->Font('bold');
// 		$rep->TextCol(5, 6,	$rep->currency . "   ", -2);
// 		$rep->fontSize = $currentfontsize;
// 		$rep->Font();
		$rep->NewLine();
		
		$package_count = 0;
		while ($myrow2=db_fetch($result))
		{
			if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
			{
			    //$rep->fontSize = $currentfontsize;
			    $rep->NewPage();
			    $rep->NewLine();
			}
			
			$hsn = '';
			$item_info = get_item_short_info($myrow2['stk_code']);
			if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
			    $hsn = "(HSN:";
			    $hsn .= substr($item_info[hscode], 0, $hsnsize);
			    $hsn .= ")";
			}
			
			$currentfontsize = $rep->fontSize;
			$rep->fontSize = 6;
				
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
			
			$lastrow = 0;
			
// 			error_log(sprintf(_("YIS::rep109.php::print()::Current Category:: %s , Incoming Category:: %s"), $current_category, $myrow2['category_description']));
// 			error_log(sprintf(_("YIS::rep109.php::print()::Current Size:: %s , Incoming Size:: %s"), $current_size, $myrow2['item_size']));
				
			/*
			 * Print category MARKS & category description
			 */
			if ($current_category != $myrow2['category_description'] || $current_size != $myrow2['item_size']) {
// 			    if (strlen($category_comments) > 0) {
// 			         $rep->TextColLines(0, 5, $category_comments, -2);
// 			    }
			    if ($current_category != null && $current_category != "")//Do not add a new line for the first category
				    $rep->NewLine();
				//$currentrow = $rep->row;
				$rep->Font('bold');
				$rep->TextColLines(0, 5, $myrow2['category_description'] . ":SIZE:" . $myrow2['item_size'] . $hsn, -2);
				$rep->Font();
// 				    if ($current_category != $myrow2['category_description'])
// 				    {
				        /*
				         * Add Category Marks here only for international shipments
				         */
				        $marksarray = explode("\n", $myrow2['marks']);
    					foreach ($marksarray as $value) {
    						$printval = explode(":", $value);
    						switch (trim($printval[0])) {
    							case "Category":
    							    if (strlen(trim($printval[1])) > 0) {
    							        //error_log(sprintf(_("YIS::rep109.php::print()::Category Marks:: %s "), $printval[1]));
    							        $marks = explode(",", trim($printval[1]));
    							        $first_line = true;
    							        foreach ($marks as $val) {
    							            //error_log(sprintf(_("YIS::rep109.php::print()::Category Marks after split:: %s "), $val));
    							            if ($first_line) {
    							                $rep->Font('bold');
    							                //$rep->Font('underline');
    							                $rep->TextColLines(0, 5, trim($val), -2);
    							                $rep->Font();
    							            } else {
    							                $rep->row = $rep->row+5;
    							                $rep->Font('italic');
    							                $rep->TextColLines(0, 5, trim($val), -2);
    							                $rep->Font();
    							            }
    							             
    								    //$rep->TextColLines(0, 5, "MARKS: " . trim($printval[1]), -2);
    							             $first_line = false;
    							        }
    							    }
    							    break;
    							case "Comments":
    							    $category_comments = trim($printval[1]);
    							    break;
    						}
    					}
// 				    }

                    if (strlen($category_comments) > 0) {
                        $rep->TextColLines(0, 5, $category_comments, -2);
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
			                if (strlen(trim($printval[1])) > 0)
			                     $rep->TextColLines(0, 2, trim($printval[1]), -2);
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
                //$item_string = $myrow2['description'] . " " . $pkgstring . " @ " . $qtystring;
                //30062017::Show description from stock master
                $item_string = $item_info['description'];
                $qty_string = $pkgstring . " @ " . $qtystring;
            } else {
                //$item_string = $myrow2['description'];
                $item_string = $item_info['description'];
            }
            $itemrow = $rep->row;
            if (strlen($qty_string) > 0)
                $rep->TextCol(2, 3, $qty_string, -2);
            $rep->TextColLines(0, 3, $item_string, -2);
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
            
// 			$itemrow = $rep->row;
// 			//$rep->TextColLines(0, 2, $myrow2['description'], -2);
// 			$nextitemrow = $rep->row;
// 			//$rep->row = $itemrow;
			
// 			if ($myrow2['package_quantity'] > 1) {
// 			    $pkgstring = $myrow2['package_quantity'] . " " . $myrow2['packages'] . "S";
// 			} else {
// 			    $pkgstring = $myrow2['package_quantity'] . " " . $myrow2['packages'];
// 			}
// 			if ($DisplayQty > 1) {
// 			    $qtystring = $DisplayQty . " " . $myrow2['units']. "S";
// 			} else {
// 			    $qtystring = $DisplayQty . " " . $myrow2['units'];
// 			}
// 			//$rep->TextCol(2, 3,	"   " . $pkgstring . " @ " . $qtystring, -2);
			
// 			$rep->TextColLines(0, 3, $myrow2['description'] . " " . $pkgstring . " @ " . $qtystring, -2);
			
// 			$rep->row = $itemrow;
			
// 			$rep->fontSize = 9;
// 			$rep->TextCol(3, 4,	$myrow2['package_quantity'] * $myrow2['quantity'], -2);
// 			$rep->TextCol(4, 5,	$DisplayPrice, -2);
// 			$rep->TextCol(5, 6,	$DisplayNet, -2);
			
// 			//$rep->NewLine();
// 			$rep->row = $nextitemrow;
			$rep->fontSize = $currentfontsize;
// 			$rep->Font();
		}
		
		if ($package_count > 0) {
		  $rep->NewLine();
		  $rep->TextColLines(0, 5, "Total Package Count: " . $package_count . " " . $common_pkg_uom, -2);
		}
		if ($myrow['comments'] != "")
		{
			$rep->NewLine();
			$rep->TextColLines(0, 5, $myrow['comments'], -2);
		}

		$DisplaySubTot = valueFormat($SubTotal, $rep->currency, $dec);
		$DisplayFreight = valueFormat($myrow["freight_cost"], $rep->currency, $dec);
		$DisplayServiceCharge = valueFormat($myrow["service_charge"], $rep->currency, $dec);
		$DisplayDiscount = valueFormat($Discount, $rep->currency, $dec);
		
		if ($myrow['curr_code'] == LOCAL_CURRENCY)
			$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
		else
			$rep->row = $rep->bottomMargin + (11.5 * $rep->lineHeight);
		
		$doctype = ST_SALESORDER;

		//YIS::Modify::24122015::Vertically align with Total
// 		$rep->TextCol(4, 5, _("Sub-total"), -2);
// 		$rep->TextCol(5, 6,	$DisplaySubTot, -2);
// 		$rep->NewLine();
		
		//YIS::Added::12082015::Show only discount total
		if ($Discount > 0) {
			//YIS::Modify::24122015::Vertically align with Total
			$rep->TextCol(4, 5, _("Discount"), -2);
			$rep->TextCol(5, 6,	$DisplayDiscount, -2);
			$rep->NewLine();
		}
		//YIS::Modified::12082015::Show freight only inf the value is greater than zero
		if ($DisplayFreight > 0) {
			//YIS::Modify::24122015::Vertically align with Total
			$rep->TextCol(4, 5, _("Freight"), -2);
			$rep->TextCol(5, 6,	$DisplayFreight, -2);
			$rep->NewLine();
		}
		//YIS::Modified::10062016::Show service charge
		if ($DisplayServiceCharge > 0) {
			$rep->TextCol(4, 5, _("Service Charge"), -2);
			$rep->TextCol(5, 6,	$DisplayServiceCharge, -2);
			$rep->NewLine();
		}
		
// 		if ($rep->currency != LOCAL_CURRENCY) {
// 			$oldrow = $rep->row;
// 			//YIS::Added::13082015::Print additional claim info
// 			$currentfontsize = $rep->fontSize;
// 			$rep->fontSize = 6;
// 			$rep->Font('bold');
// 			$rep->row = $rep->bottomMargin + (10 * $rep->lineHeight);
// 			$rep->TextColLines(0, 6, "Additional Claim Info : " . $rep->formData['additionalclaiminfo'], -2);
// 			$rep->fontSize = $currentfontsize;
// 			$rep->NewLine();
// 			$rep->Font();
// 			$rep->row = $oldrow;
// 		}
		
		$tax_items = get_tax_for_items($items, $prices, $myrow["freight_cost"], $myrow['tax_group_id'], $myrow['tax_included'],  null);
		$first = true;
		foreach($tax_items as $tax_item)
		{
			if ($tax_item['Value'] == 0)
				continue;
			$DisplayTax = valueFormat($tax_item['Value'], $rep->currency, $dec);

			$tax_type_name = $tax_item['tax_type_name'];

			if ($myrow['tax_included'])
			{
				if (isset($alternative_tax_include_on_docs) && $alternative_tax_include_on_docs == 1)
				{
					if ($first)
					{
						$rep->TextCol(4, 5, _("Total Tax Excluded"), -2);
						$rep->TextCol(5, 6,	valueFormat($sign*$tax_item['net_amount'], $rep->currency, $dec), -2);
						$rep->NewLine();
					}
					$rep->TextCol(4, 5, $tax_type_name, -2);
					$rep->TextCol(5, 6,	$DisplayTax, -2);
					$first = false;
				}
				else
					$rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . " " . _("Amount"). ": " . $DisplayTax, -2);
			}
			else
			{
				$SubTotal += $tax_item['Value'];
				$rep->TextCol(4, 5, $tax_type_name, -2);
				$rep->TextCol(5, 6,	$DisplayTax, -2);
			}
			$rep->NewLine();
		}

		$rep->NewLine();

		if ($rep->currency != LOCAL_CURRENCY) {
			$DisplayTotal = valueFormat($myrow["freight_cost"] + $SubTotal + $myrow["service_charge"], $rep->currency, $dec);
		} else {
			$DisplayTotal = valueFormat(round($myrow["freight_cost"] + $SubTotal + $myrow["service_charge"]), $rep->currency, $dec);
		}
		
		if ($rep->currency != LOCAL_CURRENCY) {
			$rep->row = $rep->bottomMargin + (8 * $rep->lineHeight);
		}
		$rep->Font('bold');
		$rep->TextCol(4, 5, _("TOTAL"), - 2);
		$rep->TextCol(5, 6,	$DisplayTotal, -2);
		
		$words =convertCurrencyToWords($myrow["freight_cost"] + $SubTotal + $myrow["service_charge"], $rep->currency);
		
		
		//Print UOM in Units column
// 		$current_row = $rep->row;
// 		$rep->row = $subheading_row;
// 		$currentfontsize =$rep->fontSize;
// 		$rep->fontSize = 9;
// 		$rep->Font('bold');
// 		$rep->TextCol(3, 4,	$common_uom, -2);
// 		$rep->fontSize = $currentfontsize;
// 		$rep->Font();
// 		$rep->row = $current_row;
		
		
		if ($words != "")
		{
			$rep->NewLine(1);
			//$rep->TextCol(0, 5, $myrow['curr_code'] . ": " . $words, - 2);
			$rep->TextCol(0, 5, $words, - 2);
		}	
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
	if ($report->row < $report->bottomMargin - (1 * $report->lineHeight)) {
		$report->NewPage();
		$success = true;
	}
	return $success;
}


?>