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
//14062017::Ticket#301-Handle assortment packages in Sales Orders - New Proforma Invoice with assortment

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

include_once($path_to_root . "/sales/includes/cart_class.inc");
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

	$cols =   array(3, 65, 200, 330, 405, 480);
	$aligns = array('left', 'left', 'left', 'center', 'center', 'center');
	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	
	if ($email == 0)
	{
		if ($print_as_quote == 0)
			$rep = new FrontReport(_("PROFORMA INVOICE"), "SalesOrderBulk", user_pagesize(), 9, $orientation);
		else
			$rep = new FrontReport(_("INVOICE"), "QuoteBulk", user_pagesize(), 9, $orientation);
	}
    if ($orientation == 'L')
    	recalculate_cols($cols);
    
	for ($i = $from; $i <= $to; $i++)
	{
		$myrow = get_sales_order_header($i, ST_SALESORDER);
		
		//HSN Size
		$hsnsize = get_company_pref('hsn_size');
		//Show HSN on sales reports
		$show_hsn = get_company_pref('show_sales_hsn');
		$hsn = '';
		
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
				$rep->title = _("PROFORMA INVOICE");//YIS::All sales orders to be printed as proforma invoice
				$rep->filename = "SalesOrder" . $i . ".pdf";
			}
		}
		else
			$rep->title = ($print_as_quote==1 ? _("QUOTE") : _("PROFORMA INVOICE"));
		
		/*
		 * Yukti::Use separate templates for international and local orders
		 */
		if ($myrow['curr_code'] == LOCAL_CURRENCY)
			$rep->SetHeaderType('Header2');
		else
			$rep->SetHeaderType('Header2_2');
		
		//YIS::Commented::12082015::Use currency specific handling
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
		$rep->NewLine();

		$doc = new Cart(ST_SALESORDER, array($i));
		$doc->trans_type = ST_SALESORDER;
		$doc->trans_no = $i;
		$doc->read(ST_SALESORDER, $i);
		
		$result = get_sales_order_details($i, ST_SALESORDER);
		$SubTotal = 0;
		$items = $prices = array();
		
		$current_category = "";
		$current_size = "";
		$current_marks = "";
		$Discount = 0;
		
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
		
		$current_category = '';
		$current_item_prefix = '';
		$current_item_suffix = '';
		
		$current_line =0;
		
		$common_pkg = '';
		
        foreach($doc->line_items as $line_no => $line) {
            newpage($rep);
            
            $hsn = '';
            $item_info1 = get_item_short_info($doc->line_items[$line_no]->stock_id);
            if ($show_hsn > 0 && $hsnsize > 0 && $item_info1[hscode] != null) {
                $hsn = "(HSN:";
                $hsn .= substr($item_info1[hscode], 0, $hsnsize);
                $hsn .= ")";
            }
            
            $common_pkg = $doc->line_items[$line_no]->packages;
            if ($current_category != $doc->line_items[$line_no]->category_description) {
                $currentfontsize = $rep->fontSize;
                $rep->fontSize = 10;
                $rep->Font('bold');
                $rep->TextColLines(0, 5, $doc->line_items[$line_no]->category_description . $hsn, - 2);
                $rep->fontSize = $currentfontsize;
                $rep->Font();
                
                $current_category = $doc->line_items[$line_no]->category_description;
            }
            
            $item_description = explode(":", $doc->line_items[$line_no]->item_description);
            if ($current_line != $doc->line_items[$line_no]->slno) {
                $current_line = $doc->line_items[$line_no]->slno;
                
                //Show the first part of the item name only if it is separated by :, else don't show item name here
                if (count($item_description) > 1) {
                    $rep->TextCol(0, 3, $item_description[0], - 2);//First part of the item description
                    $rep->NewLine();
                } else {
                    $strline = explode(":", $doc->get_slno_item_string($doc->line_items[$line_no]->slno));
                    for ($k = 0; $k < count($strline); $k++) {
                        $rep->TextColLines(0, 3, $strline[$k], - 2);
                    }
                }
            
                //Get information about the item from stock master
                $item_info = get_item($doc->line_items[$line_no]->stock_id);
                
                $rep->TextCol(0, 3, "Dimension per piece - " . $item_info["item_size"] . "=" . $item_info["units_dimension"] . $item_info["dimension_units"], - 2);
                $rep->NewLine();
                
                if ($doc->get_slno_count($doc->line_items[$line_no]->slno) > 1) {
                    $rep->TextCol(0, 3, "Total Area - " . $doc->get_slno_item_count($doc->line_items[$line_no]->slno) * $item_info["units_dimension"] . " " . $item_info["dimension_units"], - 2);
                    $rep->NewLine();
                }
                
                $rep->TextCol(0, 3, "Packing: Case Pack " . $doc->get_slno_qty_count($doc->line_items[$line_no]->slno), - 2);
                $rep->NewLine();
                
                if ($doc->get_slno_count($doc->line_items[$line_no]->slno) > 1) {
                    $pkg_string = $doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno);
                    $pkg_string .= ($doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->packages . "S" : $doc->line_items[$line_no]->packages);
                    $pkg_string .= " @ ";
                    $pkg_string .= $doc->get_slno_qty_count($doc->line_items[$line_no]->slno);
                    $pkg_string .= ($doc->get_slno_qty_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->units. "S" : $doc->line_items[$line_no]->units);
                    $pkg_string .= "               Total:  " . $doc->get_slno_count($doc->line_items[$line_no]->slno) . " Designs(";
                    $pkg_string .= $doc->get_slno_item_qty_string($doc->line_items[$line_no]->slno) . ")";
                    
                    $rep->TextCol(0, 3, $pkg_string, - 2);
                    
                    $quantity= ($doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) > 1 ?
                            $doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) * $doc->get_slno_qty_count($doc->line_items[$line_no]->slno) :
                            $doc->get_slno_qty_count($doc->line_items[$line_no]->slno));
                    
                    $rep->TextCol(3, 4, valueFormat($quantity, $rep->currency, $dec), - 2);
                    $rep->TextCol(4, 5, valueFormat($doc->line_items[$line_no]->price, $rep->currency, $dec), - 2);
                    $rep->TextCol(5, 6, valueFormat($quantity* $doc->line_items[$line_no]->price, $rep->currency, $dec), - 2);
                    $rep->NewLine();
                    
                    //Print line comments from marks
                    $marksarray = explode("\n", $doc->line_items[$line_no]->marks);
                    foreach ($marksarray as $value) {
                        $printval = explode(":", $value);
                        switch (trim($printval[0])) {
                            case "Item":
                                if (strlen(trim($printval[1])) > 0) {
                                    $rep->TextColLines(0, 2, trim($printval[1]), -2);
                                }
                                else {
                                    $rep->NewLine();
                                }
                        }
                    }
                    
                    
                }
                //$rep->NewLine();
            }
            
            $quantity = ($doc->line_items[$line_no]->package_quantity > 0 ?
                    $doc->line_items[$line_no]->package_quantity * $doc->line_items[$line_no]->quantity : $doc->line_items[$line_no]->quantity);
            //Print the line item details only if the line item is not part of an assortment
            if ($doc->get_slno_count($doc->line_items[$line_no]->slno) == 1) {
                $rep->TextCol(0, 2, $item_description[1], - 2);
                $pkg_string = $doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno);
                $pkg_string .= ($doc->get_slno_unique_pkg_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->packages . "S" : $doc->line_items[$line_no]->packages);
                $pkg_string .= " @ ";
                $pkg_string .= $doc->get_slno_qty_count($doc->line_items[$line_no]->slno);
                $pkg_string .= ($doc->get_slno_qty_count($doc->line_items[$line_no]->slno) > 1 ? $doc->line_items[$line_no]->units. "S" : $doc->line_items[$line_no]->units);
                
                $rep->TextCol(2, 3, $pkg_string, - 2);
                $rep->TextCol(3, 4, valueFormat($quantity, $rep->currency, $dec), - 2);
                $rep->TextCol(4, 5, valueFormat($doc->line_items[$line_no]->price, $rep->currency, $dec), - 2);
                $rep->TextCol(5, 6, valueFormat($quantity* $doc->line_items[$line_no]->price, $rep->currency, $dec), - 2);
                $rep->NewLine(2);
            }
            $SubTotal += $quantity* $doc->line_items[$line_no]->price;
        }

        $package_count = $doc->get_slno_total_unique_pkg_count();
		if ($package_count > 0) {
		  $rep->NewLine(2);
		  newpage($rep);
		  //$rep->TextColLines(0, 5, "Total Package Count: " . $package_count. " BALES", -2);
		  $rep->TextColLines(0, 5, "Total Package Count: " . $package_count. " " . ($package_count > 1 ? strtoupper($common_pkg) . "S" : strtoupper($common_pkg)), -2);
		}
		if ($myrow['comments'] != "")
		{
			$rep->NewLine();
			newpage($rep);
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

		//YIS::Added::12082015::Show only discount total
		if ($Discount > 0) {
		    newpage($rep);
			//YIS::Modify::24122015::Vertically align with Total
			$rep->TextCol(4, 5, _("Discount"), -2);
			$rep->TextCol(5, 6,	$DisplayDiscount, -2);
			$rep->NewLine();
		}
		//YIS::Modified::12082015::Show freight only inf the value is greater than zero
		if ($DisplayFreight > 0) {
		    newpage($rep);
			//YIS::Modify::24122015::Vertically align with Total
			$rep->TextCol(4, 5, _("Freight"), -2);
			$rep->TextCol(5, 6,	$DisplayFreight, -2);
			$rep->NewLine();
		}
		//YIS::Modified::10062016::Show service charge
		if ($DisplayServiceCharge > 0) {
		    newpage($rep);
			$rep->TextCol(4, 5, _("Service Charge"), -2);
			$rep->TextCol(5, 6,	$DisplayServiceCharge, -2);
			$rep->NewLine();
		}
		
		$tax_items = get_tax_for_items($items, $prices, $myrow["freight_cost"], $myrow['tax_group_id'], $myrow['tax_included'],  null);
		$first = true;
		foreach($tax_items as $tax_item)
		{
			if ($tax_item['Value'] == 0)
				continue;
			else 
			    newpage($rep);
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

function newpage($rep) {
    if ($rep->row < $rep->bottomMargin + (13 * $rep->lineHeight)) {
        $rep->NewPage();
        $rep->NewLine();
    }
}

?>