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
/*
 * YIS::Modified::04082016::#60 Additional charges
 * 06042017::Ticket#240-Prepared by and Approved by apprearing only on the last page.
 * 21042017::Ticket#264-Purchase Order PDF - Show line comments underneath each item
 * 08052017::Ticket#240: Purchase Order Detailed Report - Prepared By and Approved by appearing only on the last page
 * 23062017::Ticket#315-Purchase order line item name changing to ;QUOT
 * 10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
 * 05082017::Ticket#378-Show required by on the top along with PO number
 * 11062017::Ticket#465: Purchase order formatting
 */

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Purchase Orders
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");
include_once($path_to_root . "/hrm/employee_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

//----------------------------------------------------------------------------------------------------

print_po();

//----------------------------------------------------------------------------------------------------
function get_po($order_no)
{
   	$sql = "SELECT ".TB_PREF."purch_orders.*, ".TB_PREF."suppliers.supp_name,  "
   		.TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."purch_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."purch_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."purch_orders.order_no = ".db_escape($order_no);
   	
    error_log(sprintf(_("YIS::rep209.php::get_po()::SQL:: %s "), $sql));
   	$result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
}

//Comment::YIS::Modified::4122014::Added packages
function get_po_details($order_no)
{
	$sql = "SELECT ".TB_PREF."purch_order_details.*, units, packages, ".TB_PREF."stock_category.description AS category_description
		FROM ".TB_PREF."stock_category, ".TB_PREF."purch_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."purch_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no). " and ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
	$sql .= " ORDER BY po_detail_item";
	
	error_log(sprintf(_("YIS::rep209.php::get_po_details()::SQL:: %s "), $sql));
	return db_query($sql, "Retreive order Line Items");
}

function print_po()
{
	global $path_to_root, $show_po_item_codes;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$comments = $_POST['PARAM_4'];
	$orientation = $_POST['PARAM_5'];

	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

	//$cols = array(4, 60, 225, 300, 340, 385, 450, 515);
	$cols = array(4, 60, 225, 300, 350, 400, 480, 515);

	// $headers in doctext.inc
	$aligns = array('left',	'left',	'right', 'right', 'left', 'right', 'right');

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	//HSN Size
	$hsnsize = get_company_pref('hsn_size');
	//Show HSN on sales reports
	$show_hsn = get_company_pref('show_purchase_hsn');
	$hsn = '';
	

	if ($email == 0)
		$rep = new FrontReport(_('PURCHASE ORDER'), "PurchaseOrderBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
		$myrow = get_po($i);
		$baccount = get_default_bank_account($myrow['curr_code']);
		$params['bankaccount'] = $baccount['id'];

		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('PURCHASE ORDER');
			$rep->filename = "PurchaseOrder" . $i . ".pdf";
		}
		$rep->SetHeaderType('Purchase_Header2');
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
		$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_PURCHORDER, $contacts);
		$rep->NewPage();

		$result = get_po_details($i);
		$SubTotal = 0;
		$items = $prices = array();

		$current_category = "";//Comment::YIS::Added::20112013::Add Category description to Quote PDF reports
		
		$currentrow = 0;
		$nextrow = 0;
		
		$slno = 0;
		
		while ($myrow2=db_fetch($result))
		{
		    $slno++;
// 			$data = get_purchase_data($myrow['supplier_id'], $myrow2['item_code']);
// 			if ($data !== false)
// 			{
// 				if ($data['supplier_description'] != "")
// 					$myrow2['description'] = $data['supplier_description'];
// 				if ($data['suppliers_uom'] != "")
// 					$myrow2['units'] = $data['suppliers_uom'];
// 				if ($data['conversion_factor'] != 1)
// 				{
// 					$myrow2['unit_price'] = round2($myrow2['unit_price'] * $data['conversion_factor'], user_price_dec());
// 					$myrow2['quantity_ordered'] = round2($myrow2['quantity_ordered'] / $data['conversion_factor'], user_qty_dec());
// 				}
// 			}

            $hsn = '';
            $item_info = get_item_short_info($myrow2['item_code']);
            if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
                $hsn = "(HSN:";
                $hsn .= substr($item_info[hscode], 0, $hsnsize);
                $hsn .= ")";
            }

			$Net = round2(($myrow2["unit_price"] * $myrow2["quantity_ordered"]), user_price_dec());
			$prices[] = $Net;
			$items[] = $myrow2['item_code'];

// 				if ($current_category != $myrow2['category_description']) {
// 					$rep->Font('bold');
// 					$rep->fontSize += 2;
// 					$rep->TextColLines(0, 5, htmlspecialchars_decode($myrow2['category_description']) . $hsn, -2);
// 					$rep->fontSize -= 2;
// 					//$rep->NewLine(1);
// 					$current_category = $myrow2['category_description'];
// 				}
				$rep->Font();

			$SubTotal += $Net;
			$dec2 = 0;
			$DisplayPrice = price_decimal_format($myrow2["unit_price"],$dec2);
			$DisplayQty = number_format2($myrow2["quantity_ordered"],get_qty_dec($myrow2['item_code']));
			//$DisplayNet = number_format2($Net,$dec);
			$DisplayNet = formatInIndianStyle($Net);
			//if ($show_po_item_codes) {//Comment::YIS::Added::21112013
				//$rep->TextCol(0, 1,	$myrow2['item_code'], -2);
				//$rep->TextCol(1, 2,	$myrow2['description'], -2);
				$currentrow = $rep->row;
				
				$description = '';
				$description = $myrow2['description'];
				if ($myrow2['package_qty'] > 1)
					$description .= "s";
				
				//$rep->TextColLines(1, 2, $myrow2['description'] . "-" . $myrow2['package_qty'] . " " . $myrow2['packages'], -2);
					$rep->TextColLines(0, 3, strtoupper(htmlspecialchars_decode($slno . ". " . $description . "  " . $myrow2['line_comments'])), -2);
				$nextrow = $rep->row;
				$rep->row = $currentrow;
			//} else //Comment::YIS::Added::21112013
				//$rep->TextCol(0, 2,	$myrow2['description'], -2); //Comment::YIS::Added::21112013
			//$rep->TextCol(2, 3,	sql2date($myrow2['delivery_date']), -2);
			$rep->TextCol(3, 4,	$DisplayQty, -2);
			$rep->TextCol(4, 5,	" " . $myrow2['units'], -2);
			
			
			if ($myrow2["unit_price"] > 0)
			{
			 $rep->TextCol(5, 6,	$DisplayPrice, -2);
			 $rep->TextCol(6, 7,	$DisplayNet, -2);
			}
			$rep->row = $nextrow;
			//$rep->NewLine(1);
			//$rep->TextColLines(0, 5, $myrow2['line_comments'], -2);
			$rep->NewLine(1);
// 			if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
// 				$rep->NewPage();
			if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
				$rep->NewPage();
		}
		if ($myrow['comments'] != "")
		{
			$rep->NewLine();
			$rep->TextColLines(1, 5, $myrow['comments'], -2);
		}
		
		//$DisplaySubTot = number_format2($SubTotal,$dec);
		$DisplaySubTot = formatInIndianStyle($SubTotal);

		//Comment::YIS::Modified::21112013::Modified to increase the space to accomodate charges
		//$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
		//Comment::YIS::Modified::13012015::Modified after adding additional lines in Charges
		
		if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
		    $rep->NewPage();
		    
		$rep->row = $rep->bottomMargin + (22 * $rep->lineHeight);
		
		$doctype = ST_PURCHORDER;

		if ($SubTotal > 0)
		{
		    $rep->TextCol(1, 5, _("                                        " . "Sub-total"), -2);
		  $rep->TextCol(6, 7,	$DisplaySubTot, -2);
		  $rep->NewLine();
		
		//YIS::Commented::04082016::Do not use Misc string values
		//Comment::YIS::Added::21112013::Added to print additional charges only PO
		/*
		if ($myrow['charges'] != '') {
			$miscstringarray = explode("\n", $myrow['charges']);
			if (count($miscstringarray > 0)) {
				foreach ($miscstringarray as $value) {
					$printval = explode(":", $value);
					
					if ($printval[1] != null && trim($printval[1]) != '') {
						$rep->NewLine();
						$rep->TextCol(1, 5, "                                        " . $printval[0], -2);
						$rep->TextCol(6, 7,	formatInIndianStyle(trim($printval[1])), -2);
							
						//If the string starts with Less, subtract from sub total
						if  (substr($printval[0],0,3) == "Add") {
							$SubTotal += $printval[1];
						} else {
							$SubTotal -= $printval[1];
						}
					}
					
				}
			}
		}
		*/

    		$tax_items = get_tax_for_items($items, $prices, 0,
    		  $myrow['tax_group_id'], $myrow['tax_included'],  null);
    		$first = true;
    		foreach($tax_items as $tax_item)
    		{
    			if ($tax_item['Value'] == 0)
    				continue;
    			//$DisplayTax = number_format2($tax_item['Value'], $dec);
    			$DisplayTax = formatInIndianStyle($tax_item['Value']);
    
    			$tax_type_name = $tax_item['tax_type_name'];
    
    			if ($myrow['tax_included'])
    			{
    				if (isset($alternative_tax_include_on_docs) && $alternative_tax_include_on_docs == 1)
    				{
    					if ($first)
    					{
    						$rep->TextCol(1, 5, _("                                        Total Tax Excluded"), -2);
    						//$rep->TextCol(6, 7,	number_format2($sign*$tax_item['net_amount'], $dec), -2);
    						$rep->TextCol(6, 7,	formatInIndianStyle($sign*$tax_item['net_amount']), -2);
    						$rep->NewLine();
    					}
    					$rep->TextCol(1, 5, "                                        " . $tax_type_name, -2);
    					$rep->TextCol(6, 7,	$DisplayTax, -2);
    					$first = false;
    				}
    				else
    					$rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
    			}
    			else
    			{
    				$SubTotal += $tax_item['Value'];
    				$rep->TextCol(1, 5, "                                        " . $tax_type_name, -2);
    				$rep->TextCol(6, 7,	$DisplayTax, -2);
    			}
    			$rep->NewLine();
    		}
	    }
		
		//$DisplayTotal = number_format2($SubTotal, $dec);

		//YIS::Added::04082016::#60 - Additional charges
		if ($myrow["service_charge"] > 0)
		{
			$rep->NewLine();
			$DisplayServiceCharge = price_format($myrow["service_charge"]);
			$rep->TextCol(1, 5, _("                                        " . "Less Service Charge"), - 2);
			$rep->TextCol(6, 7,	$DisplayServiceCharge, -2);
		}
		if ($myrow["passing_charge"] > 0)
		{
			$rep->NewLine();
			$DisplayPassingCharge = price_format($myrow["passing_charge"]);
			$rep->TextCol(1, 5, _("                                        " . "Less Landing/Passing Charge"), - 2);
			$rep->TextCol(6, 7,	$DisplayPassingCharge, -2);
		}
		
		if ($SubTotal > 0)
		{
    		$rep->NewLine();
    		//YIS::Modified::04082016::#60 Additional charges
    		$DisplayTotal = formatInIndianStyle(round($SubTotal - $myrow["service_charge"] - $myrow["passing_charge"]));//Comment::YIS::Added::23112014::Format number in Indian style
    		$rep->Font('bold');
    		$rep->TextCol(1, 5, _("                                        " . "TOTAL PO Value"), - 2);
    		$rep->TextCol(6, 7,	$DisplayTotal, -2);
    //		$words = price_in_words($SubTotal, ST_PURCHORDER);
    //		if ($words != "")
    //		{
    //			$rep->NewLine(1);
    //			$rep->TextCol(1, 7, $myrow['curr_code'] . ": " . $words, - 2);
    //		}
    		
    //Added by YIS
    		$words = no_to_words(round($SubTotal  - $myrow["service_charge"] - $myrow["passing_charge"]));
    		if ($words != "")
    		{
    			$rep->NewLine(1);
    			//Remove the last &
    			if (substr(trim($words), -1) == "&")
    				$words = substr($words, 0, strlen(trim($words)) - 1);
    			//$rep->TextCol(0, 7, "In Words: Rupees " . $words . "only", - 2);//Comment::YIS::Added::091182013
    			//Comment::YIS::Updated::04122014
    			$rep->TextColLines(0, 4, "In Words: " . $myrow['curr_code'] . ":" . ucfirst($words) . "only", -2);
    		}
		}
//Addition ends here

		//Terms and conditions should go here
		
		
		//Prepared and Passed by should go here
// 		$rep->row = $rep->bottomMargin + (6 * $rep->lineHeight);
// 		$rep->TextCol(1, 5, "  " . get_empl_name($myrow['created_by']), -2);
// 		$rep->TextCol(2, 5, "  " . get_empl_name($myrow['updated_by']), -2);
		
		$rep->Font();
		if ($email == 1)
		{
			$myrow['DebtorName'] = $myrow['supp_name'];

			if ($myrow['reference'] == "")
				$myrow['reference'] = $myrow['order_no'];
			$rep->End($email);
		}
	}
	if ($email == 0)
		$rep->End();
}

?>