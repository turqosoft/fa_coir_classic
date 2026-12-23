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
 * 10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Janusz Dobrwolski
// date_:	2008-01-14
// Title:	Print Delivery Notes
// draft version!
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

$packing_slip = 0;
//----------------------------------------------------------------------------------------------------

print_deliveries();

//----------------------------------------------------------------------------------------------------

function print_deliveries()
{
	global $path_to_root, $packing_slip, $alternative_tax_include_on_docs, $suppress_tax_rates, $no_zero_lines_amount;
	global $yis_order_no;//YIS::Added::21102014::To pass order number to pdf printing in doctext.inc

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$email = $_POST['PARAM_2'];
	$packing_slip = $_POST['PARAM_3'];
	$comments = $_POST['PARAM_4'];
	$orientation = $_POST['PARAM_5'];

	//YIS::Added::21022015::Added to remove to in builk reporting
	if (!$to){
		$to = $from;
	}
	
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
// 	$cols =   array(10, 125, 270, 350, 410, 490);
// 	$aligns = array('left', 'left', 'left', 'right', 'left', 'right');
	
	$cols =   array(2, 80, 260, 330, 405, 480, 550);
	$aligns = array('left', 'left', 'center', 'right', 'left', 'right');
	
	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');

	if ($email == 0)
	{
		if ($packing_slip == 0)
			$rep = new FrontReport(_('DELIVERY NOTE'), "DeliveryNoteBulk", user_pagesize(), 9, $orientation);
		else
			$rep = new FrontReport(_('INVOICE'), "InvoiceBulk", user_pagesize(), 9, $orientation);
	}
    if ($orientation == 'L')
    	recalculate_cols($cols);
	for ($i = $from; $i <= $to; $i++)
	{
			if (!exists_customer_trans(ST_CUSTDELIVERY, $i))
				continue;
			$myrow = get_customer_trans($i, ST_CUSTDELIVERY);
			$branch = get_branch($myrow["branch_code"]);
			$sales_order = get_sales_order_header($myrow["order_"], ST_SALESORDER); // ?
			if ($email == 1)
			{
				$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
				if ($packing_slip == 0)
				{
					$rep->title = _('DELIVERY NOTE');//Comment::Rosh::Modified::04032014::Added INVOICE
					$rep->filename = "Delivery" . $myrow['reference'] . ".pdf";
				}
				else
				{
					$rep->title = _('INVOICE');
					$rep->filename = "Invoice" . $myrow['reference'] . ".pdf";
				}
			}

			/*
			 * Yukti::Use a separate delivery note for international orders
			 */
			if ($myrow['curr_code'] == LOCAL_CURRENCY)
				$rep->SetHeaderType('Header2');
			else 
				$rep->SetHeaderType('Header2_2');
			
//			$rep->SetHeaderType('Header2');

			//$rep->currency = $cur;
			$rep->currency = $myrow['curr_code'];//Modified to handle quote specific currency
			/*
			 * Get the currency symbol for this currency code
			 */
			$currencysymbol = getBranchCurrencySymbol($rep->currency);
			
			$rep->Font();
			$rep->Info($params, $cols, null, $aligns);

			$contacts = get_branch_contacts($branch['branch_code'], 'delivery', $branch['debtor_no'], true);
			
			$rep->SetCommonData($myrow, $branch, $sales_order, '', ST_CUSTDELIVERY, $contacts);
			
			$rep->NewPage();

   			$result = get_customer_trans_details(ST_CUSTDELIVERY, $i);//Comment::Rosh::Added::09182013::Modified query in cust_trans_details_db.inc
			$SubTotal = 0;

			//Comment::Rosh::Added::09182013::Add Category description to Quote PDF reports
			$current_category = "";
			$Discount = 0;//Comment::Yukti::Added::04112013
			$Discountpercent = 0;//Comment::Yukti::Added::04112013
			$itemrow = 0;//Comment::Yukti::Added::17102014::Handle multiple lines for item Marks
			
			$itemrow = 0;
			$packagecount = 0;//For printing remarks in packaging slip
			$netweight = 0;//Comment::YIS::Added::09112014::Added for printing total net weight of the items
			$grossweight = 0;//Comment::YIS::Added::09112014::Added for printing total gross weight of the items
			
			//HSN Size
			$hsnsize = get_company_pref('hsn_size');
			//Show HSN on sales reports
			$show_hsn = get_company_pref('show_sales_hsn');
			$hsn = '';
			
			$startingrow = $rep->row;
			while ($myrow2=db_fetch($result))
			{
			    $hsn = '';
			    $item_info = get_item_short_info($myrow2['stock_id']);
			    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
			        $hsn = "(HSN:";
			        $hsn .= substr($item_info[hscode], 0, $hsnsize);
			        $hsn .= ")";
			    }
			    
				if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
				{
					$rep->NewPage();
					$rep->row = $itemrow = $startingrow;
				}
				
				$Net = round2(($myrow2["unit_price"] * $myrow2["quantity"]), user_price_dec());
				$Discount = $Discount + ($myrow2["discount_percent"] * $myrow2["unit_price"] * $myrow2["quantity"]);
				//YIS::Note::This is wrong, this will take only the discount % of the last item in the list
				//This was done to remove discount from the column.
				$Discountpercent = $myrow2["discount_percent"];
				$prices[] = $Net;
				
				$lastrow = 0;
				if ($current_category != $myrow2['category_description']) {
					$rep->NewLine();
					$currentrow = $rep->row;
					$rep->Font('bold');
					//$rep->TextCol(4, 6,	"REMARKS", -2);
					//Add Category Marks here
					if ($rep->currency != LOCAL_CURRENCY) {
						$marksarray = explode("\n", $myrow2['marks']);
						foreach ($marksarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
								case "Category":
									$rep->TextColLines(0, 1, trim($printval[1]), -2);
							}
						}
					}
					$lastrow = $rep->row;
					$rep->row = $currentrow;
					if ($rep->currency != LOCAL_CURRENCY) {
						$rep->TextColLines(1, 5, $myrow2['category_description'] . $hsn, -2);
					} else {
						$rep->TextColLines(0, 5, $myrow2['category_description'] . $hsn, -2);
					}
					$current_category = $myrow2['category_description'];
					if ($rep->row < $lastrow) $lastrow = $rep->row;
					$rep->row = $lastrow - 15;
					$itemrow = $lastrow;
				}
				$rep->Font();
				
				//Addition ends here
	
				$items[] = $myrow2['stock_id'];
				error_log(sprintf(_("YIS::rep110.php::print_deliveries()::Stock code :: %s "), $myrow2['stock_id']));
				$SubTotal += $Net;
				
				if ($myrow['curr_code'] == LOCAL_CURRENCY) {
					$DisplayPrice = formatInIndianStyle($myrow2["unit_price"]);
					$DisplayQty = number_format2($myrow2["quantity"],get_qty_dec($myrow2['stock_id']));
					$DisplayNet = formatInIndianStyle($Net);
				}
				else {
					$DisplayPrice = number_format2($myrow2["unit_price"],$dec);
					$DisplayQty = number_format2($myrow2["quantity"],get_qty_dec($myrow2['stock_id']));
					$DisplayNet = number_format2($Net,$dec);
				}
				
				
				//$reptext .= $myrow2['units'] . "\n"; //Set the uom for the item
				$reptext = $myrow2['units']; //Set the uom for the item
				
				$currentrow = $rep->row;
				$marksarray = explode("\n", $myrow2['marks']);
				
				$rep->row = $itemrow;
				$currentrow = $itemrow;
				
				//Marks required only for international shipment
				if ($rep->currency != LOCAL_CURRENCY) {
					foreach ($marksarray as $value) {
						$printval = explode(":", $value);
						switch (trim($printval[0])) {
							case "Item":
								$rep->TextColLines(0, 1, trim($printval[1]), -2);
						}
					}
				}
				$itemrow = $rep->row;
				$rep->row = $currentrow;
	
				if ($rep->currency != LOCAL_CURRENCY) {
					$rep->TextColLines(1, 2, $myrow2['description'], -2);
				} else {
					$rep->TextColLines(0, 2, $myrow2['description'], -2);
				}
				if ($rep->row < $itemrow) $itemrow = $rep->row;
				
				//$rep->TextCol(0, 1,	$myrow2['stock_id'], -2);
				//$rep->TextCol(2, 3,	$myrow2['units'], -2);
				//$rep->TextColLines(0, 2, $myrow2['description'], -2);
				if ($next_row < $rep->row)
					$next_row = $rep->row;
				//$rep->TextWrapLines(2, 100, $myrow2['description']);
				$rep->row = $currentrow;
				
				
				if ($myrow2['package_quantity'] > 1)
					$rep->TextCol(2, 3,	$myrow2['package_quantity'] . " " . $myrow2['packages'] . "S", -2);
				else
					$rep->TextCol(2, 3,	$myrow2['package_quantity'] . " " . $myrow2['packages'], -2);
				$rep->TextCol(3, 4,	$DisplayQty . "    ", -2);
				
				//Comment::YIS::Added::10012015::Print only for invoice
				if ($packing_slip == 1) {				
					$rep->TextCol(4, 5,	$DisplayPrice . "/" . $myrow2['units'], -2);
					$rep->TextCol(5, 6,	$DisplayNet, -2);
				} 
	/*
	 * Per discussion with Taj on 22/10/2014, no need to display price per unit and amount in delivery note.
	 */
				//Comment::YIS::Modified::09112014::Modified to print weight in Remarks field
				if ($packing_slip == 1) {
					/*
					 * Add the weight
					 */
					foreach ($marksarray as $value) {
						$printval = explode(":", $value);
						switch (trim($printval[0])) {
							case "Net Weight(Kg)":
								if (!is_null(trim($printval[1])) && is_numeric(trim($printval[1])) && trim($printval[1]) > 0)
									$netweight += $printval[1];
								break;
							case "Gross Weight(Kg)":
								if (!is_null(trim($printval[1])) && is_numeric(trim($printval[1])) && trim($printval[1]) > 0)
									$grossweight += $printval[1];
								break;
						}
					}
					//$rep->TextColLines(4, 6, $reptext, -2);//Comment::YIS::Added::15122014::Prnt UOM for items
				} else {
					//Marks required only for international shipment
					//Print weight in marks
					if ($rep->currency != LOCAL_CURRENCY) {
						foreach ($marksarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
								case "Net Weight(Kg)":
									$reptext = $reptext . "\nNet Wt.(Kg):" . $printval[1];
									if (!is_null(trim($printval[1])) && is_numeric(trim($printval[1])) && trim($printval[1]) > 0)
										$netweight += $printval[1];
									break;
								case "Gross Weight(Kg)":
									$reptext = $reptext . "\nGross Wt.(Kg):" . $printval[1];
									if (!is_null(trim($printval[1])) && is_numeric(trim($printval[1])) && trim($printval[1]) > 0)
										$grossweight += $printval[1];
									break;
							}
						}
					}
					//$rep->TextCol(4, 6,	$reptext, -2);
					$rep->TextColLines(4, 6, $reptext, -2);
					if ($rep->row < $itemrow) $itemrow = $rep->row;
				}
				
				$rep->row = $itemrow;
				//$rep->NewLine();
			}

			$memo = get_comments_string(ST_CUSTDELIVERY, $i);
			if ($memo != "")
			{
				$rep->NewLine();
				$rep->TextColLines(0, 3, $memo . " \nNet Weight(Kg) : " . $netweight .  " \nGross Weight(Kg) : " . $grossweight, -2);
			}
			
			if ($myrow['curr_code'] == LOCAL_CURRENCY) {
   				$DisplaySubTot = formatInIndianStyle($SubTotal); //Comment::Rosh::Modified::13032014
   				$DisplayFreight = formatInIndianStyle($myrow["ov_freight"]);
			} else {
   				$DisplaySubTot = number_format2($SubTotal,$dec); //Comment::Rosh::Modified::13032014
   			//$DisplaySubTot = formatInIndianStyle($SubTotal);
   				$DisplayFreight = number_format2($myrow["ov_freight"],$dec);
			}
    		//$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
			$doctype=ST_CUSTDELIVERY;
			if ($packing_slip == 1)
			{
				$rep->TextCol(2, 3, _("Sub-total"), -2);
				$rep->TextCol(5, 6,	$DisplaySubTot, -2);
				
				if ($DisplayFreight > 0) {
					$rep->NewLine();
					$rep->TextCol(2, 3, _("Shipping"), -2);
					$rep->TextCol(5, 6,	$DisplayFreight, -2);	
				}
				if ($Discount > 0)
				{
					$rep->NewLine();
					$rep->TextCol(2, 3, _("Less Discount @ " . $Discountpercent * 100 . "%"), -2);//Modified
					if ($myrow['curr_code'] == LOCAL_CURRENCY)
						$rep->TextCol(5, 6,	formatInIndianStyle($Discount), -2);//Added
					else
						$rep->TextCol(5, 6,	number_format2(round($Discount), $dec), -2);//Added
				} 
				
				if ($myrow['curr_code'] != LOCAL_CURRENCY) {
					$DisplayTotal = number_format2($SubTotal - $Discount + $myrow["ov_freight"], $dec);
				} else {
					$DisplayTotal = formatInIndianStyle($SubTotal - $Discount + $myrow["ov_freight"]);
				}
				
				$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
				//$rep->NewLine();
				$rep->Font('bold');
				$rep->TextCol(2, 3, _("Total"), -2);
				$rep->TextCol(5, 6,	$DisplayTotal, -2);//Total
				//$rep->TextCol(5, 6,	$currencysymbol . $DisplayTotal, -2);//Total
				$rep->Font();
				$rep->NewLine();

				if ($rep->currency != LOCAL_CURRENCY)
					$words = price_in_words(round($myrow["ov_freight"] + $SubTotal - $Discount), ST_SALESQUOTE);//International price
				//Comment::Rosh::Modified::091182013::Indian price
				else {
					$words = no_to_words(round($myrow["ov_freight"] + $SubTotal - $Discount));
					if (substr(trim($words), -1) == '&')
						$words = substr_replace(trim($words),"", -1);
					$words .= "Only";
					//$words = no_to_words($SubTotal - $Discount);//Comment::Rosh::Added::091182013
				}
				
				if ($words != "")
				{
					$rep->TextCol(0, 7, $rep->currency . ": " . ucwords($words), - 2);
					//$rep->TextCol(1, 7, "₹Rupees " . $words . " Only", - 2);
				}
				
				if ($rep->currency != LOCAL_CURRENCY) {
					//Declaration
					$center = ($rep->pageWidth - $rep->rightMargin - $rep->leftMargin) / 2;
					$lower = $rep->bottomMargin + 8 * $rep->lineHeight;
					$rep->Font('bold');
					$rep->TextWrap($rep->leftMargin+2, $lower+18, $center + 80, _("Declaration:"), 'left');
					$rep->Font();
					$rep->TextWrap($rep->leftMargin+2, $lower+10, $center + 80, _("We declare that this invoice shows the actual price of the goods described"), 'left');
					$rep->TextWrap($rep->leftMargin+2, $lower+2, $center + 80, _("and that all particulars are true and correct."), 'left');
				}
				$rep->Font();
			}
			
			if ($email == 1)
			{
				$rep->End($email);
			}
	}
	if ($email == 0)
		$rep->End();
}

?>