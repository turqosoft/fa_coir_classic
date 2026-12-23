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
 * 10072017::Ticket#333: Show HSN code in sales and purchase transaction reports
 * 20072017::Ticket#342: Fix data on Customer Credit Note PDF
 * 20072017::Ticket#344: Show invoice# associated with credit note in Credit note PDF report - Modified header2.inc
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Print Credit Notes
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

//----------------------------------------------------------------------------------------------------

print_credits();

//----------------------------------------------------------------------------------------------------

function print_credits()
{
	global $path_to_root, $alternative_tax_include_on_docs, $suppress_tax_rates;
	
	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$paylink = $_POST['PARAM_4'];
	$comments = $_POST['PARAM_5'];
	$orientation = $_POST['PARAM_6'];

	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

 	$fno = explode("-", $from);
	$tno = explode("-", $to);
	$from = min($fno[0], $tno[0]);
	$to = max($fno[0], $tno[0]);

//	$cols = array(4, 60, 225, 300, 325, 385, 450, 515);
//
//	// $headers in doctext.inc
//	$aligns = array('left',	'left',	'right', 'left', 'right', 'right', 'right');
	
	$cols =   array(10, 75, 250, 300, 410, 490);
	$aligns = array('left', 'left', 'left', 'right', 'left', 'right');
	

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	//HSN Size
	$hsnsize = get_company_pref('hsn_size');
	//Show HSN on sales reports
	$show_hsn = get_company_pref('show_sales_hsn');
	$hsn = '';
	

	if ($email == 0)
		$rep = new FrontReport(_('CREDIT NOTE'), "InvoiceBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
			if (!exists_customer_trans(ST_CUSTCREDIT, $i))
				continue;
			$sign = -1;
			$myrow = get_customer_trans($i, ST_CUSTCREDIT);
			$baccount = get_default_bank_account($myrow['curr_code']);
			$params['bankaccount'] = $baccount['id'];

			$branch = get_branch($myrow["branch_code"]);
			$branch['disable_branch'] = $paylink; // helper
			$sales_order = null;
			if ($email == 1)
			{
				$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
				$rep->title = _('CREDIT NOTE');
				$rep->filename = "CreditNote" . $myrow['reference'] . ".pdf";
			}
		    $rep->SetHeaderType('Header2');
			$rep->currency = $cur;
			$rep->Font();
			$rep->Info($params, $cols, null, $aligns);

			$contacts = get_branch_contacts($branch['branch_code'], 'invoice', $branch['debtor_no'], true);
			$rep->SetCommonData($myrow, $branch, $sales_order, $baccount, ST_CUSTCREDIT, $contacts);
			$rep->NewPage();

   			$result = get_customer_trans_details(ST_CUSTCREDIT, $i);
			$SubTotal = 0;
			
			//Comment::Rosh::Added::25102014::Add Category description to Quote PDF reports
			$current_category = "";
			
			while ($myrow2=db_fetch($result))
			{
			    $hsn = '';
			    $item_info = get_item_short_info($myrow2['stock_id']);
			    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
			        $hsn = "(HSN:";
			        $hsn .= substr($item_info[hscode], 0, $hsnsize);
			        $hsn .= ")";
			    }
			    
				if ($myrow2["quantity"] == 0)
					continue;
					
				$Net = round2($sign * ((1 - $myrow2["discount_percent"]) * $myrow2["unit_price"] * $myrow2["quantity"]),
				   user_price_dec());
				$SubTotal += $Net;
	    		$DisplayPrice = number_format2($myrow2["unit_price"],$dec);
	    		$DisplayQty = number_format2($sign*$myrow2["quantity"],get_qty_dec($myrow2['stock_id']));
	    		$DisplayNet = number_format2($Net,$dec);
	    		if ($myrow2["discount_percent"]==0)
		  			$DisplayDiscount ="";
	    		else
		  			$DisplayDiscount = number_format2($myrow2["discount_percent"]*100,user_percent_dec()) . "%";
			  			
				/*
				 * Check if category has changed. If so print the new category.
				 */
				if ($current_category != $myrow2['category_description']) {
					$rep->NewLine();
					$rep->Font('bold');
					$rep->TextColLines(0, 5, "  " . $myrow2['category_description'] . $hsn, -2);
					$current_category = $myrow2['category_description'];
				}
				$rep->Font();
		  			
				$oldrow = $rep->row;
				$rep->TextColLines(0,3, $myrow2['StockDescription'], -2);
				$newrow = $rep->row;
				$rep->row = $oldrow;
				
// 				if ($myrow2['package_quantity'] > 1) {
// 					$rep->TextCol(2, 3,	"   " . $myrow2['package_quantity'] . " " . $myrow2['packages'] . "S", -2);
// 				} else {
// 					$rep->TextCol(2, 3,	"   " . $myrow2['package_quantity'] . " " . $myrow2['packages'], -2);
// 				}
				
				$rep->TextCol(3, 4,	$DisplayQty . "    ", -2);
				$rep->TextCol(4, 5,	$DisplayPrice . "/" . $myrow2['units'], -2);
				$rep->TextCol(5, 6,	$DisplayNet, -2);
				
				$rep->row = $newrow;
				//$rep->NewLine(1);
				if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
					$rep->NewPage();
			}

			$memo = get_comments_string(ST_CUSTCREDIT, $i);
			if ($memo != "")
			{
				$rep->NewLine();
				$rep->TextColLines(0, 3, $memo, -2);
			}

   			$DisplaySubTot = number_format2($SubTotal,$dec);
   			$DisplayFreight = number_format2($sign*$myrow["ov_freight"],$dec);

    		$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
			$doctype = ST_CUSTCREDIT;

			$rep->NewLine(2);
			$rep->TextCol(2, 4, _("Sub-total"), -2); $rep->TextCol(5, 6,	$DisplaySubTot, -2);
			
//			$rep->TextCol(3, 6, _("Sub-total"), -2);
//			$rep->TextCol(6, 7,	$DisplaySubTot, -2);

			/*
			 * Display discount if present
			 */
			if ($Discount > 0) {
				$rep->NewLine();
				if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
					$rep->NewPage();
				$rep->TextCol(2, 4, _("Less Discount"), -2);//Modified
				$rep->TextCol(5, 6,	$DisplayDiscount, -2);
			}
			
			
//display_warning(sprintf(_("YIS::rep113.php::Freight%s "), $DisplayFreight));			
			/*
			 * Display shipping charges if present
			 */
			if (abs($DisplayFreight) > 0) {//Value can be negative, so check absolute value
				$rep->NewLine();
				$rep->TextCol(2, 4, _("Freight"), -2);//Modified
				$rep->TextCol(5, 6,	$DisplayFreight, -2);//Modified
			}
			
			
			$rep->NewLine();
			$tax_items = get_trans_tax_details(ST_CUSTCREDIT, $i);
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
							$rep->TextCol(2, 4, _("Total Tax Excluded"), -2);
							$rep->TextCol(5, 6,	number_format2($sign*$tax_item['net_amount'], $dec), -2);
							$rep->NewLine();
    					}
						$rep->TextCol(2, 4, $tax_type_name, -2);
						$rep->TextCol(5, 6,	$DisplayTax, -2);
						$first = false;
    				}
    				else
						$rep->TextCol(2, 4, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
				}
    			else
    			{
					$rep->TextCol(2, 4, $tax_type_name, -2);
					$rep->TextCol(5, 6,	$DisplayTax, -2);
				}
				$rep->NewLine();
    		}
    		$rep->NewLine();
			$DisplayTotal = number_format2($sign*($myrow["ov_freight"] + $myrow["ov_gst"] +
				$myrow["ov_amount"]+$myrow["ov_freight_tax"]),$dec);
			$rep->Font('bold');
			$rep->TextCol(2, 4, _("TOTAL CREDIT(" . $rep->currency . ")"), -2);
			$rep->TextCol(5, 6, $DisplayTotal, -2);
			
			if ($rep->currency != LOCAL_CURRENCY) {
				$words = price_in_words($myrow['Total'], ST_CUSTCREDIT);//International price
			} else {
				$words = no_to_words($myrow['Total']) . "Only";//Indian price
			}
			
//			$words = price_in_words($myrow['Total'], ST_CUSTCREDIT);
			if ($words != "")
			{
				$rep->NewLine(1);
				$rep->TextCol(0, 5, $myrow['curr_code'] . ": " . ucfirst($words), - 2);
			}	
			$rep->Font();
			if ($email == 1)
			{
				$myrow['dimension_id'] = $paylink; // helper for pmt link
				$rep->End($email);
			}
	}
	if ($email == 0)
		$rep->End();
}

?>