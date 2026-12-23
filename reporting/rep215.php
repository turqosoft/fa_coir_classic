<?php
/*
 * 14102019::Feature#57: Purchase Return & Rejection Return - NEW
 */

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
// ----------------------------------------------------------------
// Title:	IN PASS on rejection REPLACE of received items
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

//----------------------------------------------------------------------------------------------------
print_inpass();

//----------------------------------------------------------------------------------------------------

function print_inpass()
{
	global $path_to_root, $show_po_item_codes;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$comments = $_POST['PARAM_4'];
	$orientation = $_POST['PARAM_5'];
	
	$fno = explode("-", $from);
	$tno = explode("-", $to);
	$from = min($fno[0], $tno[0]);
	$to = max($fno[0], $tno[0]);
	
	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

	$cols = array(2, 280, 420, 520);
	$aligns = array('left','right', 'right');
	$params = array('comments' => $comments);
	$cur = get_company_Pref('curr_default');
	
	//HSN Size
	$hsnsize = get_company_pref('hsn_size');
	//Show HSN on sales reports
	$show_hsn = get_company_pref('show_purchase_hsn');
	$hsn = '';
	

	if ($email == 0)
		$rep = new FrontReport(_('IN PASS'), "PurchaseOrderBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
	    $myrow = get_grn_return_info($i);
		
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('IN Pass');
			$rep->filename = "INPass" . $i . ".pdf";
		}
		//$rep->SetHeaderType('Purchase_Header2_Inpass');
		$rep->SetHeaderType('Header2_GRNtrans');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
		$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_PURCHASEREPLACE, $contacts);
		$rep->NewPage();

		$result = get_grn_return_item_detail($i);
		
		$SubTotal = 0;
		$items = $prices = array();
		
		$rep->row = 670;

		$current_category = "";
		
		$currentrow = 0;
		$nextrow = 0;
		$page1 = true;
		
		while ($myrow2=db_fetch($result))
		{
		    //If the report does not fit the first section, move to the 2nd section
		    if ($rep->row <= $rep->bottomMargin + (40 * $rep->lineHeight) && $page1)
		    {
		        $page1 = false;
		        $rep->row = 260;
		    }
		    //If the report does not fit the second part also, move to a new page
		    if ($rep->row <= $rep->bottomMargin + ($rep->lineHeight) && !$page1)
		    {
		        $page1 = true;
		        $rep->NewPage();
		        $rep->row = 670;
		    }
		    
		    $dec2 = 0;
		    $slno++;
		    
		    $item_info = get_item_short_info($myrow2['item_code']);
		    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
		        $hsn = "(HSN:";
		        $hsn .= substr($item_info[hscode], 0, $hsnsize);
		        $hsn .= ")";
		    }
		    
		    if ($current_category != $myrow2['category_description']) {
		        $rep->Font('bold');
		        $rep->TextColLines(0, 5, htmlspecialchars_decode($myrow2['category_description']) . $hsn, -2);
		        //$rep->NewLine(1);
		        $current_category = $myrow2['category_description'];
		    }
		    $rep->Font();
		    
		    $currentrow = $rep->row;
		    $rep->TextColLines(0, 1, $slno . ". (" . $myrow2['item_code'] . ") " . strtoupper(htmlspecialchars_decode($myrow2['description'])), -2);

		    $rep->row = $currentrow;
		    $DisplayQty = number_format2($myrow2["qty_replaced"],get_qty_dec($myrow2['item_code']));
		    $rep->TextCol(1, 2,	$DisplayQty . " " . $item_info['units'], -2);
		    
		    
		    $DisplayWht = number_format2($myrow2['unit_weight_replaced'],2);
		    if ($myrow2['unit_weight_replaced'] > 0 && $uom != 'Kg')
		    {
		        $rep->TextCol(2, 3,	$DisplayWht, -2);
		    }
		    $currentrow = $rep->row;
		    $rep->NewLine(2);
		}
		
		if ($myrow['delivery_notes'] != "")
		{
			$rep->NewLine();
			$rep->TextColLines(0, 5, $myrow['delivery_notes'], -2);
		}

		/*
		 * Print duplicate copy
		 */
		$result = get_grn_return_item_detail($i);
		if ($page1)
		{
		  $rep->row = 260;
		} else {
		  $rep->NewPage();
		  $rep->row = 670;
		}
		$category_name = '';
		$current_category = '';
		$slno = 0;
		while ($myrow2=db_fetch($result))
		{
		    if ($rep->row <= $rep->bottomMargin + (40 * $rep->lineHeight) && !$page1)
		    {
		        $page1 = true;
		        $rep->row = 260;
		    }
		    //If the report does not fit the second part also, move to a new page
		    if ($rep->row <= $rep->bottomMargin + ($rep->lineHeight) && $page1)
		    {
		        $page1 = false;
		        $rep->NewPage();
		        $rep->row = 670;
		    }
		    

		    $dec2 = 0;
		    $slno++;
		    
		    $item_info = get_item_short_info($myrow2['item_code']);
		    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
		        $hsn = "(HSN:";
		        $hsn .= substr($item_info[hscode], 0, $hsnsize);
		        $hsn .= ")";
		    }
		    
		    if ($current_category != $myrow2['category_description']) {
		        $rep->Font('bold');
		        $rep->TextColLines(0, 5, htmlspecialchars_decode($myrow2['category_description']) . $hsn, -2);
		        //$rep->NewLine(1);
		        $current_category = $myrow2['category_description'];
		    }
		    $rep->Font();
		    
		    $currentrow = $rep->row;
		    $rep->TextColLines(0, 1, $slno . ". (" . $myrow2['item_code'] . ") " . strtoupper(htmlspecialchars_decode($myrow2['description'])), -2);
		    
		    $rep->row = $currentrow;
		    $rep->TextColLines(0, 1, $slno . ". (" . $myrow2['item_code'] . ") " . strtoupper(htmlspecialchars_decode($myrow2['description'])), -2);
		    
		    $rep->row = $currentrow;
		    $DisplayQty = number_format2($myrow2["qty_replaced"],get_qty_dec($myrow2['item_code']));
		    $rep->TextCol(1, 2,	$DisplayQty . " " . $item_info['units'], -2);
		    
		    
		    $DisplayWht = number_format2($myrow2['unit_weight_replaced'],2);
		    if ($myrow2['unit_weight_replaced'] > 0 && $uom != 'Kg')
		    {
		        $rep->TextCol(2, 3,	$DisplayWht, -2);
		    }
		    $currentrow = $rep->row;
		    $rep->NewLine(2);
		}
		
		if ($myrow['delivery_notes'] != "")
		{
		    $rep->NewLine();
		    $rep->TextColLines(0, 5, $myrow['delivery_notes'], -2);
		}
		
		$doctype = ST_PURCHASEREPLACE;

		$rep->Font();
// 		if ($email == 1)
// 		{
// 			$myrow['DebtorName'] = $myrow['supp_name'];

// 			if ($myrow['reference'] == "")
// 				$myrow['reference'] = $myrow['order_no'];
// 			$rep->End($email);
// 		}
	}
	if ($email == 0)
		$rep->End();
}

