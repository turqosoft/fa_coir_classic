<?php
/*
 * 26122017::Ticket#513: Print service order receipts as In Pass
 * 23062018::Ticket#782: Service order receipts report not showing up comments Description	
 */

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");
include_once($path_to_root . "/hrm/employee_db.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");

include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");


//----------------------------------------------------------------------------------------------------

print_landing_report();

//----------------------------------------------------------------------------------------------------
function get_so_delivery_header($grn)
{
    $sql = "SELECT ".TB_PREF."so_grn_batch.*,".TB_PREF."suppliers.*, location.*,
        ".TB_PREF."suppliers.supp_name as del_name, lander.address as del_address, so.reference as so_ref,
        salesorder_so.reference AS debtor_ref,location.location_name, ".TB_PREF."so_grn_batch.delivery_notes as notes
    FROM ".TB_PREF."so_grn_batch ";
    
    $sql .= " LEFT JOIN ".TB_PREF."suppliers ON ".TB_PREF."so_grn_batch.supplier_id = ".TB_PREF."suppliers.supplier_id
                LEFT JOIN ".TB_PREF."suppliers as lander ON ".TB_PREF."so_grn_batch.delivered_by = lander.supplier_id
                LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = ".TB_PREF."so_grn_batch.loc_code
                LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no = ".TB_PREF."so_grn_batch.service_order_no
                LEFT JOIN ".TB_PREF."sales_orders as salesorder_so ON so.sales_order = salesorder_so.order_no";
    
    $sql .= " WHERE ".TB_PREF."so_grn_batch.id=".db_escape($grn);
    //$sql .= " GROUP BY ".TB_PREF."so_grn_batch.id ORDER BY ".TB_PREF."landing_items.landing_no";
    
    //error_log(sprintf(_("YIS::rep4109.php::get_so_delivery_header()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "Could not retreive GRN batch info");
    return db_fetch($result);
}


function get_delivery_line_details($delivery_no)
{
    $sql = "SELECT ".TB_PREF."so_grn_items.*
        FROM ".TB_PREF."so_grn_items ";
    
    $sql .= " WHERE 1=1";
    $sql .= " AND so_grn_batch_id = " . db_escape($delivery_no);
    $sql .= " ORDER BY id";
    
    $result = db_query($sql, "could not get landing details");
    return $result;
}


function print_landing_report()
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
	//$cols = array(4, 60, 225, 300, 350, 400, 480, 515);

	// $headers in doctext.inc
	//$cols = array(2, 260, 350, 400, 460, 520);
	//          (_("Item"), _("Units"), _("Qty"), _("Rate"), _("Total"));
	

	$cols = array(2, 280, 420, 520);
	$aligns = array('left','right', 'right');
	//$aligns = array('left','left', 'right', 'right', 'right', 'right');
	

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	

	if ($email == 0)
		$rep = new FrontReport(_('IN PASS'), "LandingBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
	    $myrow = get_so_delivery_header($i);
	    
	    $baccount = get_default_bank_account($myrow['curr_code']);
	    $params['bankaccount'] = $baccount['id'];
		
	    if ($email == 1)
	    {
	        $rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
	        $rep->title = _('In Pass');
	        $rep->filename = "Inpass" . $i . ".pdf";
	    }
		
		//$rep->SetHeaderType('Landing_Header');
		$rep->SetHeaderType('Header2_InPass');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, $headers, $aligns);
		
		$contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
		$rep->SetCommonData($myrow, null, null, $baccount, ST_SORECEIVE, $contacts);
		$rep->NewPage();
		
		$result = get_delivery_line_details($i);
		
		$SubTotal = 0;
		$items = $prices = array();

		$rep->row = 670;
		
		$category_name = '';
		$slno = 0;
		while ($myrow2=db_fetch($result))
		{
		    if ($rep->row <= $rep->bottomMargin + (40 * $rep->lineHeight))
		    {
		        $rep->NewPage();
		        $rep->row = 670;
		    }
		    $dec2 = 0;
		    $rate = 0;
		    
		    $slno++;
		    
		        $landing_result= get_so_item($myrow2['so_detail_item']);
		        $msize = $landing_result['m_size'];
		        $munit = $landing_result['m_units'];
		        $rate = $landing_result['unit_service_price'];
		        $uom = $landing_result['units'];
		        $items[] = $landing_result['item_code'];
		    
		    $currentrow = $rep->row;
		    $rep->TextColLines(0, 1, $slno . ". (" . $landing_result['item_code'] . ") " . strtoupper(htmlspecialchars_decode($myrow2['description'])), -2);
		    $newrow = $rep->row;
		    
		    $rep->row = $currentrow;
		    //$rep->TextCol(1, 2,	$uom, -2);
		    $DisplayQty = number_format2($myrow2['qty_recd'],2);
		    //$rep->TextCol(2, 3,	$DisplayQty, -2);
		    
		    if ($myrow2[landing_type] == ST_PURCHORDER)
		    {
		      $rep->TextCol(1, 2,	$DisplayQty . " " . $uom, -2);
		    } else {
		        if ($uom != $munit)
		        {
		            $rep->TextCol(1, 2,	$DisplayQty . " " . $uom . "(" . number_format2($myrow2['qty_recd'] * $msize, 2) . " " . $munit . ")", -2);
		        } else {
		            $rep->TextCol(1, 2,	$DisplayQty . " " . $uom, -2);
		        }
		    }
		    
		    $DisplayWht = number_format2($myrow2['unit_weight_received'],2);
		    if ($myrow2['unit_weight_received'] > 0 && $uom != 'Kg')
		    {
		      $rep->TextCol(2, 3,	$DisplayWht, -2);
		    }
		    
		    $Net = round2(($rate* $myrow2['qty_recd'] * round2($msize, 2)), user_price_dec());
		    
		    $prices[] = $Net;
		    $SubTotal += $Net;
		    
		    $DisplayPrice = price_decimal_format($rate,$dec2);
		    //$rep->TextCol(3, 4,	$DisplayPrice, -2);
		    
		    $DisplayNet = formatInIndianStyle($Net);
		    //$rep->TextCol(4, 5,	$DisplayNet, -2);
		    
		    $rep->row = $newrow;
		    //$currentrow = $rep->row;
		    //$rep->NewLine(3);
		}
		
		if ($myrow['type'] == 1) {
		    $rep->NewLine(3);
		  $rep->TextCol(0, 3,	_("Type: RETURN"), -2);
		}
		
        /*
         * Print duplicate copy
         */		
		$result = get_delivery_line_details($i);
		
		$rep->row = 260;
		$category_name = '';
		$slno = 0;
		while ($myrow2=db_fetch($result))
		{
		    $dec2 = 0;
		    $rate = 0;
		    
		    $slno++;
		    
		    $landing_result= get_so_item($myrow2['so_detail_item']);
		    $msize = $landing_result['m_size'];
		    $munit = $landing_result['m_units'];
		    $rate = $landing_result['unit_service_price'];
		    $uom = $landing_result['units'];
		    $items[] = $landing_result['item_code'];
		    
		    
		    
		    $item = get_item($myrow2['stock_id']);
		    
		    $currentrow = $rep->row;
		    
		    $rep->TextColLines(0, 1, $slno . ". (" . $landing_result['item_code'] . ") " . strtoupper(htmlspecialchars_decode($myrow2['description'])), -2);
		    $newrow = $rep->row;
		    
		    $rep->row = $currentrow;
		    //$rep->TextCol(1, 2,	$uom, -2);
		    $DisplayQty = number_format2($myrow2['qty_recd'],2);
		    //$rep->TextCol(2, 3,	$DisplayQty, -2);
		    
		    if ($myrow2[landing_type] == ST_PURCHORDER)
		    {
		        $rep->TextCol(1, 2,	$DisplayQty . " " . $uom, -2);
		    } else {
		        if ($uom != $munit)
		        {
		            $rep->TextCol(1, 2,	$DisplayQty . " " . $uom . "(" . number_format2($myrow2['qty_recd'] * $msize, 2) . " " . $munit . ")", -2);
		        } else {
		            $rep->TextCol(1, 2,	$DisplayQty . " " . $uom, -2);
		        }
		    }
		    
		    $DisplayWht = number_format2($myrow2['unit_weight_received'],2);
		    if ($myrow2['unit_weight_received'] > 0 && $uom != 'Kg')
		    {
		        $rep->TextCol(2, 3,	$DisplayWht, -2);
		    }
		    
		    $rep->row = $newrow;
		    //$currentrow = $rep->row;
		    //$rep->NewLine(3);
		}
		if ($myrow['type'] == 1) {
		    $rep->NewLine(3);
		    $rep->TextCol(0, 3,	_("Type: RETURN"), -2);
		}
		
		$doctype = ST_SORECEIVE;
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