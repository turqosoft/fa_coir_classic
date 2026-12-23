<?php
/**********************************************************************
 * 18092019::Feature#107:New service order detailed report similar to service order view with images.
 ***********************************************************************/
$page_security = $_POST ['PARAM_0'] == $_POST ['PARAM_1'] ? 'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once ($path_to_root . "/taxes/tax_calc.inc");

include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/admin/db/workflow_db.inc");
include_once ($path_to_root . "/inventory/includes/db/items_design_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
// ----------------------------------------------------------------------------------------------------

print_so ();

// ----------------------------------------------------------------------------------------------------
function get_so($order_no) {
	$sql = "SELECT " . TB_PREF . "service_orders.*, " . TB_PREF . "suppliers.supp_name,  " . TB_PREF . "suppliers.supp_account_no," . TB_PREF . "suppliers.tax_included," . TB_PREF . "suppliers.gst_no AS tax_id,
   		" . TB_PREF . "suppliers.curr_code, " . TB_PREF . "suppliers.payment_terms, " . TB_PREF . "locations.location_name,
   		" . TB_PREF . "suppliers.address, " . TB_PREF . "suppliers.contact, " . TB_PREF . "suppliers.tax_group_id
		FROM " . TB_PREF . "service_orders, " . TB_PREF . "suppliers, " . TB_PREF . "locations
		WHERE " . TB_PREF . "service_orders.supplier_id = " . TB_PREF . "suppliers.supplier_id
		AND " . TB_PREF . "locations.loc_code = into_stock_location
		AND " . TB_PREF . "service_orders.order_no = " . db_escape ( $order_no );
	$result = db_query ( $sql, "The order cannot be retrieved" );
	return db_fetch ( $result );
}

function print_so() {
	global $path_to_root, $show_po_item_codes;
	
	include_once ($path_to_root . "/reporting/includes/pdf_report.inc");
	
	$from = $_POST ['PARAM_0'];
	$to = $_POST ['PARAM_1'];
	$email = $_POST ['PARAM_2'];
	$comments = $_POST ['PARAM_3'];
	$orientation = $_POST ['PARAM_4'];
	
	if (! $from || ! $to)
		return;
	
	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec ();
	
	$headers = array (
			_ ( "Item Code" ),
			_ ( " Description" ),
			_ ( "Size " ),
			_ ( "Category" ),
			_ ( "Ord.Qty"),
			_ ( "Received"),
			_ ( "Ord.Weight(kg)"),
			_ ( "Rec.Weight(kg)"),
			_ ( "Service Item"),
			_ ( "Service Qty"),
// 			_ ( "Rate"),
// 			_ ( "Total")
// 			_ ( "Comments")
	);
	
	$cols = array(0, 30, 70, 110, 160, 210, 270, 320, 400, 460, 520);
	
	$aligns = array('left',	'left', 'left', 'left',	'left','left','left', 'left',
			'right','right');
	
	$params = array (
			'comments' => $comments 
	);
	
	$cur = get_company_Pref ( 'curr_default' );
	// HSN Size
	$hsnsize = get_company_pref ( 'hsn_size' );
	// Show HSN on sales reports
	$show_hsn = get_company_pref ( 'show_purchase_hsn' );
	$hsn = '';
	
	if ($email == 0)
		$rep = new FrontReport ( _ ( 'PURCHASE ORDER' ), "PurchaseOrderBulk", user_pagesize (), 9, $orientation );
	if ($orientation == 'L')
		recalculate_cols ( $cols );
	for($i = $from; $i <= $to; $i ++) {
		$myrow = get_so ( $i );
		$baccount = get_default_bank_account ( $myrow ['curr_code'] );
		$params ['bankaccount'] = $baccount ['id'];
		
		if ($email == 1) {
			$rep = new FrontReport ( "", "", user_pagesize (), 9, $orientation );
			$rep->title = _ ( 'PURCHASE ORDER' );
			$rep->filename = "ServiceOrder" . $i . ".pdf";
		}
		
		$rep->SetHeaderType ( 'So_detail_Header' );
		
		$rep->currency = $cur;
		$rep->Font ();
		$rep->Info ( $params, $cols, $headers, $aligns );
		$contacts = get_supplier_contacts ( $myrow ['supplier_id'], 'order' );
		$rep->SetCommonData ( $myrow, null, $myrow, $baccount, ST_SERVICEORDER, $contacts );
		$rep->NewPage ();
		
		$result= get_service_order_details( $i);
		
		
		$SubTotal = 0;
		$items = $prices = array ();
		
		$current_category = ""; 		
		$currentrow = 0;
		$nextrow = 0;
		$start = true;
		$img_height = 50;
		while ( $myrow2 = db_fetch ( $result ) ) {
			
			$rep->TextCol(0, 1,	$myrow2['item_code'], -2);
			$rep->TextCol(1, 2,	$myrow2['description'], -2);
			
			
			
			$item_result = get_item($myrow2["item_code"]);
			if($item_result['item_width'] && $item_result['item_length'] && $item_result['dimension_units'])
			{
				$dimension = $item_result['item_width']."x".$item_result['item_length']." ".$item_result['dimension_units'];
			}
			else if($item_result['item_width'] && $item_result['dimension_units'] || $item_result['item_length'] && $item_result['dimension_units'])
			{
				$dimension = ($item_result['item_width'] && $item_result['dimension_units']) ? $item_result['item_width']." ".$item_result['dimension_units'] : $item_result['item_length']." ".$item_result['dimension_units'];
			}
			else
			{
				$dimension = " ";
			}
			$rep->TextCol(2, 3,	$dimension, -2);
			$rep->TextCol(3, 4,	$myrow2['StockCategory'], -2);
			
			$rep->TextCol(4, 5,	$myrow2["quantity_ordered"] . " " . $myrow2["units"], -2);
			$rep->TextCol(5, 6,	$myrow2["quantity_received"], -2);
			
			$rep->TextCol(6, 7,	$myrow2['unit_weight_ordered'], -2);
			$rep->TextCol(7, 8,	$myrow2['unit_weight_received'], -2);
			$rep->TextCol(8, 9,	"(" . $myrow2["service_item_code"] . ")" . $myrow2["service_item_description"], -2);
			
			$item_info_size = $item_result['m_size'] * $myrow2["quantity_ordered"];
			
			$rep->TextCol(9, 10,	$item_info_size, -2);
			$rep->NewLine(2);
			
			$rep->TextCol(1, 2,	"Rate:".$myrow2["unit_service_price"] . "/" . $item_result['m_units'], -2);
			$rep->TextCol(3, 4,	"Total:".$myrow2["unit_service_price"] * $item_info_size, -2);
			$rep->TextCol(5, 10,	"Comments :".$myrow2['comments'], -2);
			
			if ($item_result['design_code']) {
				$image_name = "/designs/" . item_img_name ( $item_result['design_code'] );
			} else {
				$image_name = "/images/" . item_img_name ( $myrow2['item_code'] );
			}
			//show image here
			$image = company_path(). $image_name . ".jpg";
			
			if (file_exists($image))
			{
				$rep->NewLine(2);
				if ($rep->row - $img_height < $rep->bottomMargin)
					$rep->NewPage();
					$rep->AddImage($image, $rep->cols[2], $rep->row - $img_height, 0, $img_height);
					$rep->row -= $img_height;
					$rep->NewLine();
			}
			$rep->NewLine(1);
		}
		
	// while 2
	
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Issue Details", -2);
		$rep->NewLine();
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->TextCol(0, 1,	"Issue#  ", -2);
		$rep->TextCol(1, 2, "Date  ", -2);
		$rep->TextCol(2, 3,	"For Item  ", -2);
		$rep->TextCol(3, 4,	"Issued Item  ", -2);
		$rep->TextCol(4, 5,	"Issued Qty  ", -2);
		$rep->TextCol(5, 6,	"Units ", -2);
		$rep->TextCol(6, 7,	"Issued Weight(kg)    ", -2);
		$rep->TextCol(7, 8,	"Released Qty    ", -2);
		$rep->TextCol(8, 9, "Released Weight(kg)    ", -2);
		$rep->Font();
		$rep->NewLine(2);
		$so_issues = get_service_order_issues($i);
		
		
		while ($so_issue = db_fetch($so_issues))
		{
			$result = get_service_order_issue_details($so_issue["issue_no"]);
		
			if (db_num_rows($result) > 0)
			{
				while ($myrow = db_fetch($result))
				{
					$rep->TextCol(0, 1,	$myrow["issue_no"], -2);
					$rep->TextCol(1, 2, sql2date($myrow["issue_date"]), -2);
					$item_info = get_item($myrow["soitemcode"]);
					
					$rep->TextCol(2, 3,	$item_info["stock_id"]  . " - " . $item_info["description"], -2);
					$rep->TextCol(3, 4,	$myrow["stock_id"]  . " - " . $myrow["description"], -2);
					$rep->TextCol(4, 5,	$myrow["qty_issued"]+(.01*$myrow["qty_issued"]*$myrow["wastage"]), -2);
					
					$rep->TextCol(5, 6,	$myrow["units"], -2);
					$rep->TextCol(6, 7,	$myrow["unit_weight_issued"]+(.01*$myrow["qty_issued"]*$myrow["weight_wastage"]), -2);
					
					
					$delivery_details = get_service_order_deliveries($myrow["issue_detail_no"]);
					if (db_num_rows($delivery_details) > 0)
					{
						$delivered_qty = $delivery_detail["delivered_qty"];
						$delivered_weight = $delivery_detail["delivered_weight"];
					}
					else{
						$delivered_qty = 0;
						$delivered_weight = 0;
					}
					
					$rep->TextCol(7, 8,	$delivered_qty, -2);
					$rep->TextCol(8, 9, $delivered_weight, -2);
					
					$rep->NewLine(1);
				}
			}
		}
		// while 3
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Delivery/Return Details", -2);
		$rep->NewLine();
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->TextCol(0, 1,	"#  ", -2);
		$rep->TextCol(1, 2, "Date  ", -2);
		$rep->TextCol(2, 3,	"Issue# ", -2);
		$rep->TextCol(3, 4,	"Item  ", -2);
		$rep->TextCol(4, 5,	"Quantity  ", -2);
		$rep->TextCol(5, 6,	"Unit ", -2);
		$rep->TextCol(6, 7,	"Weight(kg)    ", -2);
		$rep->TextCol(7, 8,	"From/To Location    ", -2);
		$rep->Font();
		$rep->NewLine(2);
		
		$result = get_service_order_delivery_items($i);
		
		while ($myrow = db_fetch($result))
		{
			$rep->TextCol(0, 1,	$myrow['delivery_no'], -2);
			$rep->TextCol(1, 2, sql2date($myrow["date_delivered"]), -2);
			$rep->TextCol(2, 3,	$myrow['issue_no'], -2);
			$rep->TextCol(3, 4,	"(". $myrow['stock_id'] . ")" . $myrow['description'], -2);
			$rep->TextCol(4, 5,	$myrow['qty_delivered'], -2);
			$rep->TextCol(5, 6,	$myrow['units'], -2);
			$rep->TextCol(6, 7,	$myrow['weight_delivered'], -2);
			$rep->TextCol(7, 8,	$myrow['loc_code'], -2);
			$rep->NewLine(1);
		}
		
		// while 4
		
		$rep->NewLine();
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 2,	"Receipt Details", -2);
		$rep->NewLine();
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->TextCol(0, 1,	"#  ", -2);
		$rep->TextCol(1, 2, "Reference  ", -2);
		$rep->TextCol(2, 3,	"Date ", -2);
		$rep->TextCol(3, 4,	"Item  ", -2);
		$rep->TextCol(4, 5,	"Quantity  ", -2);
		$rep->TextCol(5, 6,	"Unit ", -2);
		$rep->TextCol(6, 7,	"Weight(kg)    ", -2);
		$rep->TextCol(7, 8,	"Service  ", -2);
		$rep->Font();
		$rep->NewLine(2);
		
		
		$result = get_so_grn_details($i);
		
		while ($myrow = db_fetch($result))
		{
			
			$rep->TextCol(0, 1,	$myrow["id"], -2);
			$rep->TextCol(1, 2, $myrow['reference'], -2);
			$rep->TextCol(2, 3,	sql2date($myrow["delivery_date"]), -2);
			$rep->TextCol(3, 4,	"(".$myrow['item_code'].")" . $myrow['description'], -2);
			
			$rep->TextCol(4, 5,	$myrow['qty_recd'], -2);
			$rep->TextCol(5, 6,	$myrow['units'], -2);
			$rep->TextCol(6, 7,	$myrow['unit_weight_received'], -2);
			$rep->TextCol(7, 8,	"(".$myrow['service_item_code'].")" . $myrow['service_item_description'], -2);
			$rep->NewLine ();
		}
		
		//----------------------------------
		$rep->row = $rep->bottomMargin + (22 * $rep->lineHeight);
		$doctype = ST_SERVICEORDER;
		$rep->NewLine ();
		
		$rep->Font ();
		if ($email == 1) {
			$myrow ['DebtorName'] = $myrow ['supp_name'];
			
			if ($myrow ['reference'] == "")
				$myrow ['reference'] = $myrow ['order_no'];
			$rep->End ( $email );
		}
	}
	if ($email == 0)
		$rep->End ();
}

?>