<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Added::19042016::2.3	Report: Inpass after GRN
    15032017::Removed package columns
    10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
    22022018::Ticket#606: Multi page PO GRN printing wrongly
***********************************************************************/

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
// ----------------------------------------------------------------
// Title:	In pass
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
function get_po_delivery_header($grn)
{
    $sql = "SELECT ".TB_PREF."grn_batch.*, ".TB_PREF."suppliers.*, location.*,
        ".TB_PREF."suppliers.supp_name as del_name, lander.address as del_address, po.reference as po_ref,
        salesorder_po.reference AS debtor_ref,location.location_name
    FROM ".TB_PREF."grn_batch ";
            
            $sql .= " LEFT JOIN ".TB_PREF."suppliers ON ".TB_PREF."grn_batch.supplier_id = ".TB_PREF."suppliers.supplier_id
                LEFT JOIN ".TB_PREF."suppliers as lander ON ".TB_PREF."grn_batch.delivered_by = lander.supplier_id
                LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = ".TB_PREF."grn_batch.loc_code
                LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no = ".TB_PREF."grn_batch.purch_order_no
                LEFT JOIN ".TB_PREF."sales_orders as salesorder_po ON po.sales_order = salesorder_po.order_no";
            
            $sql .= " WHERE ".TB_PREF."grn_batch.id=".db_escape($grn);
            //$sql .= " GROUP BY ".TB_PREF."so_grn_batch.id ORDER BY ".TB_PREF."landing_items.landing_no";
            
    //error_log(sprintf(_("YIS::rep213.php::get_po_delivery_header()::SQL::: %s"), $sql));
            
    $result = db_query($sql, "Could not retreive GRN batch info");
    return db_fetch($result);
}


function get_po_details($order_no)
{
	$sql = "SELECT ".TB_PREF."purch_order_details.*, units, packages, ".TB_PREF."stock_category.description AS category_description
		FROM ".TB_PREF."stock_category, ".TB_PREF."purch_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."purch_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no). " and ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
	$sql .= " ORDER BY po_detail_item";
	
	//display_warning(sprintf(_("Yukti::rep209.php::get_po_details()::SQL::  %s"), $sql));
	return db_query($sql, "Retreive order Line Items");
}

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
		//$myrow = get_grn_batch($i);
		//$myrow = get_grn_batch_info($i);
		
		$myrow = get_po_delivery_header($i);
		
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('In Pass');
			$rep->filename = "Inpass" . $i . ".pdf";
		}
		//$rep->SetHeaderType('Purchase_Header2_Inpass');
		$rep->SetHeaderType('Header2_InPass');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
		$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_SUPPRECEIVE, $contacts);
		$rep->NewPage();

		$result = get_grn_items($i);
		
		$SubTotal = 0;
		$items = $prices = array();
		
		$rep->row = 670;

		$current_category = "";
		
		$currentrow = 0;
		$nextrow = 0;
		$page1 = true;
		
		while ($myrow2=db_fetch($result))
		{
		    //error_log("Copy 1: record : " . $slno . " -- On row : " . $rep->row . " -- bottomMargin: " . $rep->bottomMargin . " -- lineHeight:: " . $rep->lineHeight);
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
		    
		    $landing_result = get_item_short_info($myrow2['item_code']);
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
		    $DisplayQty = number_format2($myrow2["qty_recd"],get_qty_dec($myrow2['item_code']));
		    $rep->TextCol(1, 2,	$DisplayQty . " " . $myrow2['units'], -2);
		    
		    
		    $DisplayWht = number_format2($myrow2['unit_weight_received'],2);
		    if ($myrow2['unit_weight_received'] > 0 && $uom != 'Kg')
		    {
		        $rep->TextCol(2, 3,	$DisplayWht, -2);
		    }
		    
		    $Net = round2(($rate* $myrow2['qty_recd'] * $myrow2['unit_price']), user_price_dec());
		    
		    $prices[] = $Net;
		    $SubTotal += $Net;
		    
		    $DisplayPrice = price_decimal_format($rate,$dec2);
		    //$rep->TextCol(3, 4,	$DisplayPrice, -2);
		    
		    $DisplayNet = formatInIndianStyle($Net);
		    //$rep->TextCol(4, 5,	$DisplayNet, -2);
		    
		    $currentrow = $rep->row;
		    $rep->NewLine(3);
		}
		
		if ($myrow['delivery_notes'] != "")
		{
			$rep->NewLine();
			$rep->TextColLines(0, 5, $myrow['delivery_notes'], -2);
		}

		/*
		 * Print duplicate copy
		 */
		$result = get_grn_items($i);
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
		    
		    $landing_result = get_item_short_info($myrow2['item_code']);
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
		    $DisplayQty = number_format2($myrow2["qty_recd"],get_qty_dec($myrow2['item_code']));
		    $rep->TextCol(1, 2,	$DisplayQty . " " . $myrow2['units'], -2);
		    
		    
		    $DisplayWht = number_format2($myrow2['unit_weight_received'],2);
		    if ($myrow2['unit_weight_received'] > 0 && $uom != 'Kg')
		    {
		        $rep->TextCol(2, 3,	$DisplayWht, -2);
		    }
		    
		    $Net = round2(($rate* $myrow2['qty_recd'] * $myrow2['unit_price']), user_price_dec());
		    
		    $prices[] = $Net;
		    $SubTotal += $Net;
		    
		    $DisplayPrice = price_decimal_format($rate,$dec2);
		    //$rep->TextCol(3, 4,	$DisplayPrice, -2);
		    
		    $DisplayNet = formatInIndianStyle($Net);
		    //$rep->TextCol(4, 5,	$DisplayNet, -2);
		    
		    $currentrow = $rep->row;
		    $rep->NewLine(3);
		}
		
		if ($myrow['delivery_notes'] != "")
		{
		    $rep->NewLine();
		    $rep->TextColLines(0, 5, $myrow['delivery_notes'], -2);
		}
		
		$doctype = ST_SUPPRECEIVE;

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

?>