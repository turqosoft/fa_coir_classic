<?php
/**********************************************************************
 16122017::Ticket#493: Additional Service Order PDF report without prices
 15022018::Ticket#593: Show tax details in Service Order settlement report
 19022018::Ticket#600: Service order settlement report - Shows advance amount repetitively
 13042018::Ticket#666: Service order settlement report showing wrong total in material delivery
 19042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
 24092018::Ticket#870: Modify service order settlement report: Show material delivery returns in a separate group v2
 22012019::Ticket#1003: Overlapping text in Service Order PDF report
 ***********************************************************************/
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

include_once($path_to_root . "/hrm/employee_db.inc");
include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");


//----------------------------------------------------------------------------------------------------

print_so();

//----------------------------------------------------------------------------------------------------
function get_so($order_no)
{
   	$sql = "SELECT ".TB_PREF."service_orders.*, ".TB_PREF."suppliers.supp_name,  "
   		.TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."service_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."service_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."service_orders.order_no = ".db_escape($order_no);
   	
   //error_log(sprintf(_("YIS::rep410.php::get_so()::SQL#***:: %s "), $sql));
   	$result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
}

//Comment::YIS::Modified::4122014::Added packages
//06042017::Ticket#238-Added item_size, item_base, item_color
function get_so_details($order_no)
{
	$sql = "SELECT ".TB_PREF."service_order_details.*, units, packages, item_size, item_color, item_base, ".TB_PREF."stock_category.description AS category_description
		FROM ".TB_PREF."stock_category, ".TB_PREF."service_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."service_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no). " and ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
	$sql .= " ORDER BY so_detail_item";
	//error_log(sprintf(_("YIS::rep410.php::get_so_details()::SQL#***:: %s "), $sql));
	return db_query($sql, "Retreive order Line Items");
}

function print_so()
{
    global $path_to_root, $show_po_item_codes, $return_reasons_array;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$email = $_POST['PARAM_2'];
	$comments = $_POST['PARAM_3'];
	$orientation = $_POST['PARAM_4'];
	
	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

	//$this->headers = array(_("Code"), _("Item Description"), _("No. & Package"), _("Quantity"), _("Rate"),  _("Amount(". $this->currency . ")"));
	//$cols = array(4, 60, 225, 300, 350, 400, 480, 515); //Original
	$cols = array(4, 60, 280, 355, 418, 488);

	// $headers in doctext.inc
	//$aligns = array('left',	'left',	'right', 'right', 'left', 'right', 'right');//Original
	$aligns = array('left',	'left',	'right', 'right', 'right', 'right');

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
		$myrow = get_so($i);
		$baccount = get_default_bank_account($myrow['curr_code']);
		$params['bankaccount'] = $baccount['id'];

		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('PURCHASE ORDER');
			$rep->filename = "ServiceOrder" . $i . ".pdf";
		}
		
		$rep->SetHeaderType('Uccoir_Header2');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);
		$contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
		$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_SERVICEORDER, $contacts);
		$rep->NewPage();
		$result = get_so_details($i);
		$SubTotal = 0;
		$items = $prices = array();

		$current_category = "";//Comment::YIS::Added::20112013::Add Category description to Quote PDF reports
		
		$currentrow = 0;
		$nextrow = 0;
		$start = true;
		
		while ($myrow2=db_fetch($result))
		{
		    $quantity_ordered = 0;
		    $hsn = '';
		    $item_info = get_item_short_info($myrow2['item_code']);
		    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
		        $hsn = "(HSN:";
		        $hsn .= substr($item_info[hscode], 0, $hsnsize);
		        $hsn .= ")";
		    }
		    
			//$Net = round2(($myrow2["unit_service_price"] * $myrow2["quantity_ordered"]), user_price_dec());
			$Net= round2(get_item_line_price_total($myrow2['item_code'], $myrow2["quantity_ordered"], $myrow2["unit_service_price"]), user_price_dec());
			$quantity_ordered = $myrow2["quantity_ordered"];
			
			$prices[] = $Net;
			//$items[] = $myrow2['item_code'];
			$items[] = $myrow2['service_item_code'];
				if ($current_category != $myrow2['category_description']) {
				    $rep->fontSize += 3;
					$rep->Font('bold');
					$rep->TextColLines(0, 5, htmlspecialchars_decode($myrow2['category_description']) . $hsn, -2);
					$current_category = $myrow2['category_description'];
					$rep->fontSize -= 3;
					$rep->Font();
				}
				
			$SubTotal += $Net;
			$dec2 = 0;
			$DisplayPrice = price_decimal_format($myrow2["unit_service_price"],$dec2);
			$DisplayQty = number_format2($myrow2["quantity_ordered"],get_qty_dec($myrow2['item_code']));
			//$DisplayNet = formatInIndianStyle($Net);
			$DisplayNet= number_format2($Net,get_qty_dec($myrow2['item_code']));
			$DisplayWeightQty = number_format2($myrow2["unit_weight_ordered"],get_qty_dec($myrow2['item_code']));
			
			//$rep->TextCol(0, 1,	$myrow2['item_code'], -2);
			$currentrow = $rep->row;
				
			$description = '';
			$description = $myrow2['description'];
				
			//$rep->TextColLines(0, 4, strtoupper(htmlspecialchars_decode($description)), -2);
			$rep->TextColLines(0, 2, strtoupper(htmlspecialchars_decode($description)), -2);
			
			$nextrow = $rep->row;
			
			$rep->row = $currentrow;
			
            if ($DisplayQty > 0)
                $rep->TextCol(3, 4,	$DisplayQty. $item_info['units'], -2);
            if ($DisplayQty > 0)
                $rep->TextCol(4, 5,	$DisplayPrice . "/" . get_item_service_rate_uom($myrow2['item_code']). " ", -2);
                    
                $rep->TextCol(5, 6,	$DisplayNet, -2);
			
			$rep->row = $nextrow;
			//$rep->NewLine();
			$rep->TextColLines(0, 3, "Size: " . $myrow2['item_size'] . "(" . $item_info['m_size'] . " " . $item_info['m_units'] . ")", -2);
			
			$current_line_comments = $myrow2['comments'];
			$rep->NewLine();
		}
		
		if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		{
		    $rep->NewPage();
		}
		
		/*
		 * MATERIAL ISSUE SECTION
		 */
		
// 		$rep->NewLine();
// 		$rep->fontSize += 3;
// 		$rep->Font('bold');
// 		$rep->TextCol(0, 2,	"Material Issue", -2);
// 		$rep->fontSize -= 3;
// 		$rep->Font();
// 		$rep->Font('bold');
// 		$rep->TextCol(2, 3,	"Weight(Kg)    ", -2);
// 		$rep->TextCol(3, 4,	"Quantity    ", -2);
// 		$rep->Font();
		
// 		$rep->NewLine();
		
// 		$so_issues = get_service_order_issue_summary($i);
// 		$count = 0;
// 		while ($so_issues_items = db_fetch($so_issues))
// 		{
// 		    $count++;
// 		    $currow = $rep->row;
// 		    $item = get_item($so_issues_items['stock_id']);
// 		    $rep->TextColLines(0, 2, $count . ". " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
// 		    $newrow = $rep->row;
// 		    $rep->row = $currow;
// 		    if ($item['units'] != "Kg")
// 		        $rep->TextCol(2, 3,	round($so_issues_items['total_wht_issued']). "Kg ", -2);
// 		    $rep->TextCol(3, 4,	round($so_issues_items['total_qty_issued']). " " . $item['units'] . "  ", -2);
// 		    $rep->row = $newrow;
// 		    //$rep->NewLine();
		        
// 		}
		
		if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		{
		    $rep->NewPage();
		}
		
		/*
		 * MATERIAL RELEASE SECTION
		 */
		
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Material Delivery", -2);
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->Font('bold');
		$rep->TextCol(2, 3,	"Weight(Kg)    ", -2);
		$rep->TextCol(3, 4,	"Quantity    ", -2);
		$rep->TextCol(4, 5,	"Del On    ", -2);
		$rep->TextCol(5, 6,	"Pass    ", -2);
		$rep->Font();
		$rep->NewLine();
		
		$so_releases_sql = get_sql_for_so_delivered_items($i);
		$so_releases = db_query($so_releases_sql, "Could not get release details");
		
		$qty_released = 0;
		$wht_released = 0;
		
		if (db_num_rows($so_releases) > 0)
		{
		    $count = 0;
		    while ($so_release_row = db_fetch($so_releases))
		    {
		        if ($so_release_row['qty_delivered'] < 0) continue;
		        $count++;
		        $item = get_item($so_release_row['stock_id']);
		        $rep->TextCol(0, 2, $count . ". " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
		        
		        //error_log("Weight::: " . $so_release_row['weight_delivered'] . "       -        Quantity:::" . $so_release_row['qty_delivered']);
		        if ($item['units'] != "Kg")
		        {
		            //$rep->TextCol(2, 3,	round($so_release_row['weight_delivered']). "Kg ", -2);
		            $rep->TextCol(2, 3,	$so_release_row['weight_delivered'] . "Kg ", -2);
		        }
		        $wht_released += $so_release_row['weight_delivered'];
		        //$rep->TextCol(3, 4,	round($so_release_row['qty_delivered']). " " . $item['units'] . "  ", -2);
		        $rep->TextCol(3, 4,	$so_release_row['qty_delivered']. " " . $item['units'] . "  ", -2);
		        $qty_released += $so_release_row['qty_delivered'];
		        $rep->TextCol(4, 5,	sql2date($so_release_row['date_delivered']) . "  ", -2);
		        $rep->TextCol(5, 6,	$so_release_row['delivery_no'], -2);
		        $rep->NewLine();
		    }
		    $rep->Font('bold');
		    $rep->TextCol(0, 2,	"              Total", -2);
		    if ($wht_released > 0)
		    {
		      //$rep->TextCol(2, 3,	round($wht_released). "Kg ", -2);
		      $rep->TextCol(2, 3,	$wht_released . "Kg ", -2);
		    }
		    //$rep->TextCol(3, 4,	round($qty_released) . "      ", -2);
		    $rep->TextCol(3, 4,	$qty_released . "      ", -2);
		    $rep->Font();
		    $rep->NewLine();
		}
		
		if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		{
		    $rep->NewPage();
		}
		
		/*
		 * MATERIALS RETURN SECTION
		 */
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Material Returns", -2);
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->Font('bold');
		$rep->TextCol(2, 3,	"Weight(Kg)    ", -2);
		$rep->TextCol(3, 4,	"Quantity    ", -2);
		$rep->TextCol(4, 5,	"Ret On    ", -2);
		$rep->TextCol(5, 6,	"Pass    ", -2);
		$rep->Font();
		$rep->NewLine();
		
		$so_releases_sql = get_sql_for_so_delivered_items($i);
		$so_releases = db_query($so_releases_sql, "Could not get release details");
		
		$qty_released = 0;
		$wht_released = 0;
		
		if (db_num_rows($so_releases) > 0)
		{
		    $count = 0;
		    while ($so_release_row = db_fetch($so_releases))
		    {
		        if ($so_release_row['qty_delivered'] > 0) continue;
		        $count++;
		        $item = get_item($so_release_row['stock_id']);
		        $rep->TextCol(0, 2, $count . ". " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
		        
		        //error_log("Weight::: " . $so_release_row['weight_delivered'] . "       -        Quantity:::" . $so_release_row['qty_delivered']);
		        if ($item['units'] != "Kg")
		        {
		            //$rep->TextCol(2, 3,	round($so_release_row['weight_delivered']). "Kg ", -2);
		            $rep->TextCol(2, 3,	abs($so_release_row['weight_delivered']) . "Kg ", -2);
		        }
		        $wht_released += $so_release_row['weight_delivered'];
		        //$rep->TextCol(3, 4,	round($so_release_row['qty_delivered']). " " . $item['units'] . "  ", -2);
		        $rep->TextCol(3, 4,	abs($so_release_row['qty_delivered']). " " . $item['units'] . "  ", -2);
		        $qty_released += $so_release_row['qty_delivered'];
		        $rep->TextCol(4, 5,	sql2date($so_release_row['date_delivered']) . "  ", -2);
		        $rep->TextCol(5, 6,	$so_release_row['delivery_no'], -2);
		        $rep->NewLine();
		    }
		    $rep->Font('bold');
		    $rep->TextCol(0, 2,	"              Total", -2);
		    if ($wht_released > 0)
		    {
		        //$rep->TextCol(2, 3,	round($wht_released). "Kg ", -2);
		        $rep->TextCol(2, 3,	abs($wht_released) . "Kg ", -2);
		    }
		    //$rep->TextCol(3, 4,	round($qty_released) . "      ", -2);
		    $rep->TextCol(3, 4,	abs($qty_released) . "      ", -2);
		    $rep->Font();
		    $rep->NewLine();
		}
		
		if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		{
		    $rep->NewPage();
		}
		
		/*
		 * MATERIAL RECEIPT SECTION
		 */
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Receipts", -2);
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->Font('bold');
		$rep->TextCol(2, 3,	"Weight(Kg)    ", -2);
		$rep->TextCol(3, 4,	"Quantity    ", -2);
		$rep->TextCol(4, 5,	"Received On    ", -2);
		$rep->TextCol(5, 6,	"In Pass    ", -2);
		$rep->Font();
		$rep->NewLine();
		
		$so_receipts = get_so_grn_details($i);
		$qty_received = 0;
		$wht_received = 0;
		if (db_num_rows($so_receipts) > 0)
		{
		    $count = 0;
		    while ($so_receipt_row = db_fetch($so_receipts))
		    {
		        $count++;
		        $rep->TextCol(0, 2, $count . ". " . strtoupper(htmlspecialchars_decode($so_receipt_row['description'])), -2);
		        if ($so_receipt_row['units'] != "Kg")
		        {
		            //$rep->TextCol(2, 3,	round($so_receipt_row['unit_weight_received']). "Kg     ", -2);
		            $rep->TextCol(2, 3,	$so_receipt_row['unit_weight_received']. "Kg     ", -2);
		        }
		        $wht_received += $so_receipt_row['unit_weight_received'];
		        $received += $so_receipt_row['qty_recd'];
		        //$rep->TextCol(3, 4,	round($so_receipt_row['qty_recd']). " " . $so_receipt_row['units'] . "  ", -2);
		        $rep->TextCol(3, 4,	$so_receipt_row['qty_recd']. " " . $so_receipt_row['units'] . "  ", -2);
		        $rep->TextCol(4, 5,	sql2date($so_receipt_row['delivery_date']) . "  ", -2);
		        $qty_received += $so_receipt_row['qty_recd'];
		        $rep->TextCol(5, 6,	$so_receipt_row['reference'], -2);
		        	$rep->NewLine();
		    }

		    $rep->Font('bold');
		    $rep->TextCol(0, 2,	"              Total", -2);
		    if ($wht_received > 0)
		      $rep->TextCol(2, 3,	round($wht_received). "Kg    ", -2);
		    $rep->TextCol(3, 4,	round($qty_received) . "      ", -2);
		    $rep->Font();
		    $rep->NewLine();
		}
		
		if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		{
		    $rep->NewPage();
		}
		
		/*
		 * MATERIAL RETURN SECTION
		 */
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Returns", -2);
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->Font('bold');
		$rep->TextCol(2, 3,	"Weight(Kg)       ", -2);
		$rep->TextCol(3, 4,	"Quantity    ", -2);
		$rep->TextCol(4, 5,	"Returned On    ", -2);
		$rep->TextCol(5, 6,	"Reason    ", -2);
		$rep->Font();
		$rep->NewLine();
		
		$so_returns = get_so_returns($i);
		if (db_num_rows($so_returns) > 0)
		{
		    $count = 0;
		    while ($so_return_row = db_fetch($so_returns))
		    {
		        if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		        {
		            $rep->NewPage();
		        }
		        
		        $count++;
		        $item = get_item($so_return_row['item_code']);
		        $rep->TextCol(0, 2, $count . ". " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
		        if ($item['units'] != "Kg")
		        {
		            //$rep->TextCol(2, 3,	round($so_return_row['weight']). "Kg      ", -2);
		            $rep->TextCol(2, 3,	$so_return_row['weight']. "Kg      ", -2);
		        }
		        //$rep->TextCol(3, 4,	round($so_return_row['quantity']). " " . $item['units'] . "  ", -2);
		        $rep->TextCol(3, 4,	$so_return_row['quantity']. " " . $item['units'] . "  ", -2);
		        $rep->TextCol(4, 5,	sql2date($so_return_row['return_date']) . "  ", -2);
		        $rep->TextCol(5, 6,	$return_reasons_array[$so_return_row['reason_code']], -2);
		        $rep->NewLine();
		    }
		}
		
		if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		{
		    $rep->NewPage();
		}
		
		/*
		 * PAYMENT ADVANCES SECTION
		 */
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Payment Advances", -2);
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->Font('bold');
		$rep->NewLine();
		$rep->TextCol(0, 2,	"        In Pass", -2);
		$rep->TextCol(2, 3,	"Date   ", -2);
		$rep->TextCol(3, 4,	"Payment    ", -2);
		$rep->TextCol(4, 5,	"Date    ", -2);
		$rep->TextCol(5, 6,	"Amount    ", -2);
		$rep->Font();
		$rep->NewLine();
		
		$so_receipts = get_so_grns($i);
		
		$total_paid = 0;
		if (db_num_rows($so_receipts) > 0)
		{
		    $count = 0;
		    $current_receipt = 0;
		    while ($so_receipt_row = db_fetch($so_receipts))
		    {
		        if ($so_receipt_row['advance'] > 0)
		        {
		            if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		            {
		                $rep->NewPage();
		            }
		            
		            $count++;
		            $receipt = get_supp_trans($so_receipt_row['advance'], ST_SUPPAYMENT);
		            $rep->TextCol(0, 2, $count . ". " . $so_receipt_row['reference'], -2);
		            $rep->TextCol(2, 3,	sql2date($so_receipt_row['delivery_date']) . "   ", -2);
		            $rep->TextCol(3, 4,	$receipt['reference'] . "  ", -2);
		            
		            
		            
		            
		            $rep->TextCol(4, 5,	sql2date($receipt['tran_date'] . "         "), -2);
		            $amount = number_format2(-$receipt['BankAmount'], 2);
		            $total_paid += -$receipt['BankAmount'];
		            $rep->TextCol(5, 6,	$amount. " ", -2);
		            
		            $rep->NewLine();
		        }
		    }
		    
		    //$rep->NewLine();
		    $rep->TextCol(3, 4,	"Total Advances ", -2);
		    $rep->TextCol(5, 6,	number_format2($total_paid, 2) . " ", -2);
		    $rep->NewLine();
		    
// 		    $rep->NewLine();
// 		    $rep->TextCol(3, 4,	"Balance    ", -2);
// 		    $rep->TextCol(5, 6,	number_format2($SubTotal - $total_paid, 2) . " ", -2);
// 		    $rep->NewLine();
		    
		}
		
		
		if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
		{
		    $rep->NewPage();
		}
		
		//$rep->row = $rep->bottomMargin + (20 * $rep->lineHeight);
		$doctype = ST_SERVICEORDER;
		
		$DisplaySubTot = formatInIndianStyle($SubTotal);
		//$rep->TextCol(1, 5, _("Sub-total"), -2);
		$rep->TextCol(1, 5, _("Sub-total"), -2);
		$rep->TextCol(5, 6,	$DisplaySubTot, -2);
		$rep->NewLine();
		
		
		/*
		 * TAXES SECTION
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
		                $rep->TextCol(5, 6,	$DisplayTax, -2);
		                $first = false;
		            }
		            else
		                $rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
		        }
		        else
		        {
		            $SubTotal += $tax_item['Value'];
		            $rep->TextCol(1, 5, "                                        " . $tax_type_name, -2);
		            $rep->TextCol(5, 6,	$DisplayTax, -2);
		        }
		        $rep->NewLine();
		}
		
		$rep->NewLine();
		//$rep->row = $rep->bottomMargin + (17 * $rep->lineHeight);
		//YIS::Modified::04082016::#60 Additional charges
		$DisplayTotal = formatInIndianStyle(round($SubTotal));
		$rep->Font('bold');
		$rep->TextCol(1, 5, _("TOTAL ORDER Value"), - 2);
		$rep->TextCol(5, 6,	$DisplayTotal, -2);
		
		$rep->NewLine();
		$DisplayPaid = formatInIndianStyle(round($total_paid));
		$rep->TextCol(1, 5, _("Less Advance"), - 2);
		$rep->TextCol(5, 6,	$DisplayPaid, -2);
		
		$rep->NewLine();
		$DisplayBalance = formatInIndianStyle(round($SubTotal-$total_paid));
		//$rep->row = $rep->bottomMargin + (13 * $rep->lineHeight);
		$rep->TextCol(1, 5, _("Balance Payable"), - 2);
		$rep->TextCol(5, 6,	$DisplayBalance, -2);
		
		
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