<?php
/**********************************************************************
 Added::22092017::Ticket#420: New - Inquiry Service Order Receipts
 22122017::Ticket#511: Service Order Receipt Inquiry - Show amount and 80% column
 28122017::Ticket#515: Round off total in Service Order Recipts Inquiry
 28122017::Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
 29012018::Ticket#553: Ability to modify service order receipts
 17032018::Ticket#614: Do not consider service items in 80% calculation for service order advance
 27042018::Ticket#678: Voiding Service Order Receipt not actually voiding the transaction
 06092018::Ticket#840: Do not show payment link if so grn is replacement
 25092018::Ticket#868: Manufacturing—>Inquiries and Reports—>Service order Receipts: Show advance amount paid total v2
 23012020::Bug #181 - Inpass formatting issue if . number of rows does not fit on a single half sheet.
 19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
 ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Service Order Receipts"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchReceipts')) 
{
	$Ajax->activate('orders_tbl');
} elseif (get_post('_order_number_changed')) 
{
	$disable = get_post('order_number') !== '';

	$Ajax->addDisable(true, 'OrdersAfterDate', $disable);
	$Ajax->addDisable(true, 'OrdersToDate', $disable);
	$Ajax->addDisable(true, 'StockLocation', $disable);
	$Ajax->addDisable(true, '_SelectStockFromList_edit', $disable);
	$Ajax->addDisable(true, 'SelectStockFromList', $disable);

	if ($disable) {
		$Ajax->addFocus(true, 'order_number');
	} else
		$Ajax->addFocus(true, 'OrdersAfterDate');

	$Ajax->activate('orders_tbl');
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("SO Ref:"), 'order_number', '',null, '');

date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
date_cells(_("to:"), 'OrdersToDate');

dimensions_list_cells(_("Project:"), 'project', null, true, 'All Projects');

text_cells(_("Project: "), 'dimension');

end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("Receipt#:"), 'receipt_no', '',null, '');
locations_list_cells(_("into location:"), 'StockLocation', null, true);
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

//stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

//check_cells(_("Show closed:"), 'show_closed', null, false);

submit_cells('SearchReceipts', _("Search"),'',_('Search Service Order Receipts'), 'default');
end_row();
end_table(1);
//---------------------------------------------------------------------------------------------
if (isset($_POST['order_number']))
{
	$order_number = $_POST['order_number'];
}

if (isset($_POST['SelectStockFromList']) &&	($_POST['SelectStockFromList'] != "") &&
	($_POST['SelectStockFromList'] != ALL_TEXT))
{
 	$selected_stock_item = $_POST['SelectStockFromList'];
}
else
{
	unset($selected_stock_item);
}

//---------------------------------------------------------------------------------------------
function trans_view($trans)
{
	return get_trans_view_str(ST_SERVICEORDER, $trans["order_no"]);
}

function status($row)
{
    if ($row["is_closed"] == 0)
        return "Open";
    else 
        return "Closed";
}

function wf_status($row)
{
    return get_wf_status(ST_SOISSUE, $row["issue_issue_no"]);
}

//06032017::Show project info
function project($trans)
{
    if ($trans["dimension_id"] != 0)
    {
        $dimension_string = get_dimension_string($trans["dimension_id"]);
        if (!$dimension_string)
            $dimension_string = "NIL";
            else
                return $dimension_string;
    } else {
        return "NIL";
    }
}

//10092017::Ticket#403: New Service Invoice - Filter by Sales Order Reference & Show Sales Order Reference Column
function sales_order($row)
{
    if ($row['sales_order'] > 0)
    {
        $result = get_sales_order_header($row['sales_order'], ST_SALESORDER);
        return $result['reference'];
    } else 
    {
        return '';
    }
}

//10062017::Ticket#295: PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
function project_description($trans)
{
    if ($trans["dimension_id"] != 0)
    {
        $dimension_string = get_dimension_description($trans["dimension_id"]);
        if (!$dimension_string)
            $dimension_string = "NIL";
            else
                return $dimension_string;
    } else {
        return "NIL";
    }
}

function supplier($row)
{
    return $row['supp_name'];
}
function location($row)
{
    return $row['location_name'];
}
function ord_date($row)
{
    return $row['ord_date'];
}
function required_by($row)
{
    return $row['required_by'];
}
function so_ref($row)
{
    return $row['reference'];
}
function receipt_trans_view($row)
{
    //return $row['issue_issue_no'];
    //return get_trans_view_str(ST_SOISSUE, $row["issue_issue_no"]);
    return get_trans_view_str(ST_SORECEIVE, $row["receipt_no"]);
}

function receipt_ref($row)
{
    return $row['receipt_ref'];
}
function to_location($row)
{
    return $row['location_name'];
}
function item($row)
{
    return "(" . $row['stock_id'] . ")" . $row['item_name'];
}
function units($row)
{
    return $row['units'];
}

function quantity($row)
{
    return $row['qty_issued'];
}
function weight($row)
{
    return $row['unit_weight_issued'];
}
function receipt_date($row)
{
    return $row['delivery_date'];
}
function total_extax($row)
{
    $service_order = new service_order;
    read_so_grn($row["receipt_no"], $service_order);
    
    $total = 0;
    foreach ($service_order->line_items as $stock_item)
    {
        $item_info = get_item($stock_item->stock_id);
        $quantity = $stock_item->qty_received;
        $item_info_size = $item_info['m_size'] * $quantity;
        
        $line_total = $item_info_size * $stock_item->price;
        $total += $line_total;
    }
    //return round($total);
    return round2($total, user_price_dec());
}

//28122017::Ticket#515: Round off total in Service Order Recipts Inquiry
function total($row)
{
    $service_order = new service_order;
    read_so_grn($row["receipt_no"], $service_order);
    
    $total = 0;
    foreach ($service_order->line_items as $stock_item)
    {
        $item_info = get_item($stock_item->stock_id);
        $quantity = $stock_item->qty_received;
        $item_info_size = $item_info['m_size'] * $quantity;
        
        $line_total = $item_info_size * $stock_item->price;
        $total += $line_total;
    }
    $taxes = $service_order->get_taxes(null, true);
    foreach ($taxes as $taxitem)
    {
        if ($taxitem['Value'] != 0) {
            if (!$tax_included)
            {
                $total +=  round2($taxitem['Value'], user_price_dec());
            }
        }
    }
    
    return round2($total, user_price_dec());
    //return round($total);
}
//28122017::Ticket#515: Round off total in Service Order Recipts Inquiry
function part_total($row)
{
    $service_order = new service_order;
    read_so_grn($row["receipt_no"], $service_order);
    
    $total = 0;
    foreach ($service_order->line_items as $stock_item)
    {
        $item_info = get_item($stock_item->stock_id);
        if (!is_service_item($stock_item->stock_id)) {
            $quantity = $stock_item->qty_received;
            $item_info_size = $item_info['m_size'] * $quantity;
            
            $line_total = $item_info_size * $stock_item->price;
            $total += $line_total;
        }
    }
    
    return round($total * .7);
    //return round2(($total * .7), user_price_dec());
}

function part_total_rounded($row)
{
    $service_order = new service_order;
    read_so_grn($row["receipt_no"], $service_order);
    
    $total = 0;
    foreach ($service_order->line_items as $stock_item)
    {
        $item_info = get_item($stock_item->stock_id);
        if (!is_service_item($stock_item->stock_id)) {
            $quantity = $stock_item->qty_received;
            $item_info_size = $item_info['m_size'] * $quantity;
            
            $line_total = $item_info_size * $stock_item->price;
            $total += $line_total;
        }
    }
    
    $reminder = ($total*.7) % 100;
    if ($reminder > 50)
        return ceil( $total * .7 / 100 ) * 100;
    else 
        return floor( $total * .7 / 100 ) * 100;
}

function notes($row)
{
    return $row['delivery_notes'];
}

//28122017::Ticket#515: Round off total in Service Order Recipts Inquiry
//28122017::Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
//17032018::Ticket#614: Do not consider service items in 80% calculation for service order advance
//06092018::Ticket#840: Do not show payment link if so grn is replacement
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function adv_payment_link($row)
{
    if (get_voided_entry(ST_SORECEIVE, $row["receipt_no"]))
    {
        return '';
    }
    
    if (strtoupper($row['delivery_notes']) == 'RETURN')
    {
        return 'RETURN';
    }
    if ($row['type'] == 1) {
        return 'RETURN';
    }
    
    if ($row['advance'] == 0)
    {
        $service_order = new service_order;
        read_so_grn($row["receipt_no"], $service_order);
        
        $total = 0;
        foreach ($service_order->line_items as $stock_item)
        {
            $item_info = get_item($stock_item->stock_id);
            if (!is_service_item($stock_item->stock_id)) {
                $quantity = $stock_item->qty_received;
                $item_info_size = $item_info['m_size'] * $quantity;
                
                $line_total = $item_info_size * $stock_item->price;
                $total += $line_total;
            }
        }
        
        $payment = 0;
        $reminder = ($total*.7) % 100;
        if ($reminder > 50)
            
            $payment = ceil( $total*.7 / 100 ) * 100;
        else
            $payment = floor( $total*.7 / 100 ) * 100;
                
        
        $memo = "Advance against SO:" . $row['reference'] . "  Receipt:" . $row['receipt_ref'];
        return pager_link( _("Advance payment against delivery"),
                "/purchasing/supplier_payment.php?pymt_type=" . $row["receipt_no"] . "&supplier_id=" . $row["supplier_id"] . "&amount=" . $payment . "&memo=" . $memo, ICON_MONEY);
    } else {
        return get_trans_view_str(ST_SUPPAYMENT, $row['advance']);
    }
}

function paid($row)
{
    if ($row['advance'] != 0)
    {
        $trans = get_supp_trans($row['advance'], ST_SUPPAYMENT);
        return abs($trans['Total']);
    } else {
        return "";
    }
}

function prt_link($row)
{
    if (get_voided_entry(ST_SORECEIVE, $row["receipt_no"]))
    {
        return '';
    }
    
    return print_document_link($row["receipt_no"], _("In Pass"), true, ST_SORECEIVE, ICON_PRINT);
}

//23012020::Bug #181 - Inpass formatting issue if . number of rows does not fit on a single half sheet.
function prt_link_large($row)
{
    if (get_voided_entry(ST_SORECEIVE, $row["receipt_no"]))
    {
        return '';
    }
    
    return print_document_link($row["receipt_no"], _("In Pass Large"), true, ST_SORECEIVE, ICON_PRINT);
}


//29012018::Ticket#553: Ability to modify service order receipts
function edit_link($row)
{
    if (get_voided_entry(ST_SORECEIVE, $row["receipt_no"]))
    {
        return '';
    }
    
    if ($row['advance'] == 0 && $_SESSION['wa_current_user']->can_access(SA_MANUFISSUE))
    {
        return pager_link( _("Edit"),
                "/manufacturing/so_receive_items.php?SONumber=".$row["order_no"]."&ModifyReceiptNumber=" . $row["receipt_no"], ICON_EDIT);
    }
}

function approve_link($row) {
    if (get_voided_entry(ST_SORECEIVE, $row["receipt_no"]))
    {
        return '';
    }
    
    if ($row['approved']==1) {
        $time = strtotime($row['approved_on']);
        return date("d/m/Y", $time);
        //return $row['approved_on'];
    }
    else {
        return pager_link( _("QC Approve"),
            "/manufacturing/so_receive_items_approve.php?SONumber=".$row["order_no"]."&ApproveReceiptNumber=" . $row["receipt_no"], ICON_OK);
    }
}

function approver($row) {
    if ($row['approved_by'] > 0) {
        $user = get_user($row['approved_by']);
        return $user['real_name'];
    } else {
        return '';
    }
}

//---------------------------------------------------------------------------------------------

$sql = get_sql_for_so_grn();

$cols = array(
        _("#") => array('fun'=>'trans_view', 'ord'=>''),
        _("SO Ref.")=> array('fun'=>'so_ref'),
        _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Project")=> array('fun'=>'project', 'ord'=>''),
        _("Receipt#") => array('fun'=>'receipt_trans_view', 'ord'=>''),
        _("Receipt Ref.")=> array('fun'=>'receipt_ref'),
        _("Date") => array('fun'=>'receipt_date', 'type'=>'date'),
//         _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Supplier") => array('fun'=>'supplier', 'ord'=>''),
//         _("Status") => array('fun'=>'status', 'ord'=>''),
//         _("Order Date") => array('fun'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
//         _("Required By") => array('fun'=>'required_by', 'type'=>'date', 'ord'=>'desc'),
        _("To Location") => array('fun'=>'to_location'),
        _("Total") => array('align'=>'right', 'fun'=>'total', 'type'=>'amount'),
        _("Total Ex. Tax") => array('align'=>'right', 'fun'=>'total_extax', 'type'=>'amount'),
        _("70%") => array('align'=>'right', 'fun'=>'part_total', 'type'=>'amount'),
        _("70%(Rounded)") => array('align'=>'right', 'fun'=>'part_total_rounded', 'type'=>'amount'),
        _("Notes") => array('align'=>'right', 'fun'=>'notes'),
//         _("Unit") => array('fun'=>'units'),
//         _("Kg") => array('fun'=>'weight'),
        array('insert'=>true, 'fun'=>'edit_link'),
        _("Total Paid") => array('align'=>'right', 'fun'=>'paid', 'type'=>'amount'),
        array('insert'=>true, 'fun'=>'adv_payment_link'),
//         array('insert'=>true, 'fun'=>'wf_status'),
        array('insert'=>true, 'fun'=>'prt_link'),
    array('insert'=>true, 'fun'=>'prt_link_large'),
    _("Approve") => array('fun'=>'approve_link'),
    _("Approver") => array('fun'=>'approver')
);

//---------------------------------------------------------------------------------------------------

$table =& new_db_pager('orders_tbl', $sql, $cols);

$table->width = "80%";

display_db_pager($table);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}	
?>
