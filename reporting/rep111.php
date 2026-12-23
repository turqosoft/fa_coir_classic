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
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Print Sales Quotations
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

//include_once($path_to_root . "/includes/currency_functions.inc");//Rosh::Added::091182013
include_once($path_to_root . "/includes/number_to_word.inc");//Rosh::Added::23082015

//----------------------------------------------------------------------------------------------------

print_sales_quotations();

function print_sales_quotations()
{
	global $path_to_root, $print_as_quote, $print_invoice_no, $no_zero_lines_amount, $pic_height;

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

	//Header text available in doctext.inc
	//$cols =   array(4,			5,     			200,    				300,   						422,     	495,    	540);
	//$cols =   array(10, 125, 300, 375, 450, 525);
	//$cols =   array(10, 125, 300, 350, 410, 490);
	//$cols =   array(10, 75, 250, 350, 410, 490);
	//$cols =   array(10, 75, 280, 370, 450, 500);
	$cols =   array(0, 30, 260, 330, 405, 480, 550);
	//$aligns = array(			'left', 			'left',					'left',						'right', 	'right', 	'right');
	$aligns = array('left', 'left', 'center', 'center', 'right', 'right');

	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');

	if ($email == 0)
		$rep = new FrontReport(_("SALES QUOTATION"), "SalesQuotationBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
		$myrow = get_sales_order_header($i, ST_SALESQUOTE);
		if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
			continue;
		}
		$baccount = get_default_bank_account($myrow['curr_code']);
		$params['bankaccount'] = $baccount['id'];
		$branch = get_branch($myrow["branch_code"]);
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			if ($print_invoice_no == 1)
				$rep->filename = "SalesQuotation" . $i . ".pdf";
			else
				$rep->filename = "SalesQuotation" . $myrow['reference'] . ".pdf";
		}
		$rep->SetHeaderType('Header2');
		//$rep->currency = $cur;
		$rep->currency = $myrow['curr_code'];//YIS::Modified::Handle quote specific currency
		/*
		 * YIS::Added::Get the currency symbol for this currency code
		 */
		$currencysymbol = getBranchCurrencySymbol($rep->currency);
		
		//HSN Size
		$hsnsize = get_company_pref('hsn_size');
		//Show HSN on sales reports
		$show_hsn = get_company_pref('show_sales_hsn');
		$hsn = '';
		
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);
		
		$contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
		$rep->SetCommonData($myrow, $branch, $myrow, $baccount, ST_SALESQUOTE, $contacts);
		$rep->NewPage();
		
		$result = get_sales_order_details($i, ST_SALESQUOTE);
		$SubTotal = 0;
		$items = $prices = array();

		//YIS::Added::09182013::Add Category description to Quote PDF reports
		$current_category = "";
		$Discount = 0;//YIS::Added::09112013
		$Discountpercent = 0;//YIS::Added::09112013
		
		$line_toprow = 0;//YIS::Added
		$line_bottomrow = 0;//YIS::Added
		
		while ($myrow2=db_fetch($result))
		{
			$Net = round2(((1 - $myrow2["discount_percent"]) * $myrow2["unit_price"] * $myrow2["quantity"]),
			   user_price_dec());
				
			//YIS::12082015::Added::Hold the discount in a variable
			$Discount += ($myrow2["discount_percent"] * $myrow2["unit_price"] * $myrow2["quantity"]);
			
			$prices[] = $Net;
			$items[] = $myrow2['stk_code'];
			$SubTotal += $Net;
			
			$hsn = '';
			$item_info = get_item_short_info($myrow2['stk_code']);
			if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
			    $hsn = "(HSN:";
			    $hsn .= substr($item_info[hscode], 0, $hsnsize);
			    $hsn .= ")";
			}
			
			//YIS::Added::11082015::Print category
			//YIS::Check if category has changed. If so print the new category.
			if ($current_category != $myrow2['category_description']) {
				$rep->NewLine();
				//if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
				if ($rep->row < $rep->bottomMargin + (10 * $rep->lineHeight))
					$rep->NewPage();
				
				$rep->Font('bold');
				$rep->TextColLines(0, 5, "  " . $myrow2['category_description'] . $hsn, -2);
				$current_category = $myrow2['category_description'];
			}
			$rep->Font();
			//YIS::Addition ends here
			//YIS::Original lines below commented to use custom function
// 			$DisplayPrice = number_format2($myrow2["unit_price"],$dec);
// 			$DisplayQty = number_format2($myrow2["quantity"],get_qty_dec($myrow2['stk_code']));
// 			$DisplayNet = number_format2($Net,$dec);
			
			$DisplayPrice = valueFormat($myrow2["unit_price"], $rep->currency, $dec);
			$DisplayQty = valueFormat($myrow2["quantity"], $rep->currency, get_qty_dec($myrow2['stk_code']));
			//YIS::12082015::Commented::Do not substract discount from price for display
			//$DisplayNet = valueFormat($Net,$rep->currency, $dec);
			$DisplayNet = valueFormat($Net+$myrow2["discount_percent"] * $myrow2["unit_price"] * $myrow2["quantity"],$rep->currency, $dec);
				
			if ($myrow2["discount_percent"]==0)
				$DisplayDiscount ="";
			else
				$DisplayDiscount = number_format2($myrow2["discount_percent"]*100,user_percent_dec()) . "%";
			$rep->TextCol(0, 1,	$myrow2['stk_code'], -2);
			$oldrow = $rep->row;
			$rep->TextColLines(1, 2, $myrow2['description'], -2);
			$newrow = $rep->row;
			$rep->row = $oldrow;
			
			//YIS::11082015::Print Package units & count
			if ($myrow2['package_quantity'] > 1) {
				$rep->TextCol(2, 3,	$myrow2['package_quantity'] . " " . $myrow2['packages'] . "s", -2);//YIS::Add an s if the quantity is greater than 1
			} else {
				$rep->TextCol(2, 3,	$myrow2['package_quantity'] . " " . $myrow2['packages'], -2);
			}
				
			
			if ($Net != 0.0 || !is_service($myrow2['mb_flag']) || !isset($no_zero_lines_amount) || $no_zero_lines_amount == 0)
			{
				//$rep->TextCol(2, 3,	$DisplayQty, -2);
				$rep->TextCol(3, 4,	$DisplayQty . $myrow2['units'], -2);
				$rep->TextCol(4, 5,	$DisplayPrice. "/" . $myrow2['units'], -2);
				//$rep->TextCol(5, 6,	$DisplayDiscount, -2);//YIS::12082015::Do not print discount per row. Show the sum at the bottom
				$rep->TextCol(5, 6,	$DisplayNet, -2);
			}	
			$rep->row = $newrow;
			
			if ($pictures)
			{
				$image = company_path(). "/images/" . item_img_name($myrow2['stk_code']) . ".jpg";
				if (file_exists($image))
				{
					//$rep->NewLine();
					if ($rep->row - $pic_height < $rep->bottomMargin)
						$rep->NewPage();
					$rep->AddImage($image, $rep->cols[1], $rep->row - $pic_height, 0, $pic_height);
					$rep->row -= $pic_height;
					$rep->NewLine();
				}
			}
			//$rep->NewLine(1);
			//YIS::12082015::Modified::Print till the bottom margin of a page:Changed 15 to 5
			//if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
			if ($rep->row < $rep->bottomMargin)
				$rep->NewPage();
		}
		
		if ($myrow['comments'] != "")
		{
			$rep->NewLine();
			$rep->TextColLines(1, 2, $myrow['comments'], -2);
		}
		
// 		$DisplaySubTot = number_format2($SubTotal,$dec); //Original line
// 		$DisplayFreight = number_format2($myrow["freight_cost"],$dec);//Original line
		
		$DisplaySubTot = valueFormat($SubTotal + $Discount, $rep->currency, $dec);
		$DisplayFreight = valueFormat($myrow["freight_cost"], $rep->currency, $dec);
		$DisplayDiscount = valueFormat($Discount, $rep->currency, $dec);

		//YIS::12082015::Added::Check if there is enough space to print totals else move to a new page
		if ($rep->row < $rep->bottomMargin + (17 * $rep->lineHeight))
			$rep->NewPage();
		
		//$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);//Original line
		$rep->row = $rep->bottomMargin + (17 * $rep->lineHeight);
		$doctype = ST_SALESQUOTE;
		
		$rep->TextCol(1, 3, _("Sub-total"), -2);
		$rep->TextCol(5, 6,	$DisplaySubTot, -2);
		$rep->NewLine();
		
		if ($DisplayFreight > 0) {
			$rep->TextCol(1, 3, _("Freight"), -2);
			$rep->TextCol(5, 6,	$DisplayFreight, -2);
			$rep->NewLine();
		}

		if ($Discount > 0) {
			$rep->TextCol(1, 3, _("Discount"), -2);
			$rep->TextCol(5, 6,	$DisplayDiscount, -2);
			$rep->NewLine();
		}
		
//YIS::Commented::Not required here
//		$DisplayTotal = number_format2($myrow["freight_cost"] + $SubTotal, $dec);

//YIS::Commented::Not required, since Sub-total is sufficient.		
// 		if ($myrow['tax_included'] == 0) {
// 			$rep->TextCol(1, 3, _("TOTAL ORDER EX VAT"), - 2);
// 			$rep->TextCol(5, 6,	$DisplayTotal, -2);
// 			$rep->NewLine();
// 		}
		
		$tax_items = get_tax_for_items($items, $prices, $myrow["freight_cost"],
				$myrow['tax_group_id'], $myrow['tax_included'],  null);
		$first = true;
		foreach($tax_items as $tax_item)
		{
			if ($tax_item['Value'] == 0)
				continue;
			//$DisplayTax = number_format2($tax_item['Value'], $dec);//YIS::Original line
			$DisplayTax = valueFormat($tax_item['Value'], $rep->currency, $dec);
		
			$tax_type_name = $tax_item['tax_type_name'];
		
			if ($myrow['tax_included'])
			{
				if (isset($alternative_tax_include_on_docs) && $alternative_tax_include_on_docs == 1)
				{
					if ($first)
					{
						$rep->TextCol(1, 3, _("Total Tax Excluded"), -2);
						$rep->TextCol(5, 6,	number_format2($sign*$tax_item['net_amount'], $dec), -2);
						$rep->NewLine();
					}
					$rep->TextCol(1, 3, $tax_type_name, -2);
					$rep->TextCol(5, 6,	$DisplayTax, -2);
					$first = false;
				}
				else
					$rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . " " . _("Amount") . ": " . $DisplayTax, -2);
			}
			else
			{
				$SubTotal += $tax_item['Value'];
				$rep->TextCol(1, 3, $tax_type_name, -2);
				$rep->TextCol(5, 6,	$DisplayTax, -2);
			}
			$rep->NewLine();
		}
		
		$rep->NewLine();
		
		//Original Line
		//$DisplayTotal = number_format2($myrow["freight_cost"] + $SubTotal, $dec);
		$DisplayTotal = valueFormat($myrow["freight_cost"] + $SubTotal, $rep->currency, $dec);
		$rep->Font('bold');
		$rep->TextCol(2, 3, _("TOTAL(" . $rep->currency . ")"), - 2);
		$rep->TextCol(5, 6,	$DisplayTotal, -2);
		
		//YIS::12082015::Commented::Use custom call for various currencies
		//$words = price_in_words($myrow["freight_cost"] + $SubTotal, ST_SALESQUOTE);
		
		//YIS::12082015::Added
		if ($rep->currency != LOCAL_CURRENCY) {
			//$words = price_in_words(round($myrow["freight_cost"] + $SubTotal), ST_SALESQUOTE);//International price
			$words = price_in_words($myrow["freight_cost"] + $SubTotal, ST_SALESQUOTE);//International price
		} else {
			//$words = no_to_words($myrow["freight_cost"] + $SubTotal) . "Only";//Indian price
			//$words = ucwords(strtolower(convert_number_to_words($myrow["freight_cost"] + $SubTotal) . " Only"));
			
			$numtostring = new num_to_string();
			$words = $numtostring->get_string($myrow["freight_cost"] + $SubTotal);
			
			//$words = get_string($myrow["freight_cost"] + $SubTotal);
		}
		
		
		if ($words != "")
		{
			$rep->NewLine(1);
			$rep->TextCol(1, 7, $myrow['curr_code'] . ": " . $words, - 2);
		}
		$rep->Font();
		if ($email == 1)
		{
			if ($print_invoice_no == 1)
				$myrow['reference'] = $i;
			$rep->End($email);
		}
		
	}
	if ($email == 0)
		$rep->End();
}

function valueFormat($inputvalue, $currency, $dec=0) {
	if ($currency != LOCAL_CURRENCY) {
		return number_format2($inputvalue, $dec);
	} else {
		return formatInIndianStyle($inputvalue);
	}
}

?>