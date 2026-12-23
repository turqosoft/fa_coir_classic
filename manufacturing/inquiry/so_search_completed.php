<?php
/**********************************************************************
 YIS::Added::23022017
 17052017::Ticket#274-Ability to clone a service order
 26052017::Ticket#281-Associate Service order to Workflow approval
 29052017::Ticket#285-Add "Required By Date" in Service Order Inquiry and Outstanding Service Order Search
 29052017::Ticket#286-Filter by project and supplier in in Service Order Inquiry and Outstanding Service Order Search	
 10062017::Ticket#295-PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
 12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
 15072017::Ticket#337 - Show attached documents
 22082017::Ticket#350: New Purchase Order and Service Order report with malayalam titles
 10092017::Ticket#403: New Service Invoice - Filter by Sales Order Reference & Show Sales Order Reference Column
 26092017::Ticket#???: Material requirement report
 27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column
 07122017::Ticket#482: Print service order in Excel
 12122017::Ticket#483: Wrong order Total in Outstanding Service Order Inquiry
 16122017::Ticket#493: Additional Service Order PDF report without prices
 30122017::Ticket#524: Show service order status %
 02012018::Ticket#529: New Custom Service Order Report
 06022018::Ticket#573: Service Order settlement report
 11072018::Ticket#711: Show invoice number in service order inquiry, if already invoiced
 02112018::Ticket#867: New report - Outstanding payment report for service orders v2
 11112018::Ticket#961: include a column for displaying approvers name in Purchase Order/ Service order enquiry list.
 17012019::Ticket#1002: Service order inquiry not showing invoice# if there are voided GRNs associated with the service order
 18092019::Feature#107:New service order detailed report similar to service order view with images.
 24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements
 ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");
include_once($path_to_root . "/manufacturing/includes/so_class.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Service Orders"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}

if (isset($_GET['PrintSlip']))
{
    $print_param = $_GET['PrintSlip'];
    $trans_type = ST_SETTLEMENT;
    
    display_notification_centered(_("Settlement report has been generated."));
    
    display_note(print_document_link($print_param, _("Download/Print This Settlement Report"), true, ST_SETTLEMENT), 0, 1);
    
//     display_note(print_document_link($print_param, _("Settlement Excel"), true, ST_SETTLEMENT, false, '', '', 0 , 1), 0, 1);
    
    hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_search_completed.php", _("Generate another Settlement Report."));
    
    display_footer_exit();
}

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchOrders')) 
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
//24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements
if (isset($_POST['GenerateReport']))
{
    $selected_orders = '';
    $sql = get_sql_for_so_search_completed();
    $result = db_query($sql, "Cannot query service orders");
    $selected_count = 0;
    $selected_supplier = 0;
    $supplier_mismatch = false;
    $supplier_id = 0;
    while ($myrow = db_fetch($result)) {
        $supplier_id = $myrow['supplier_id'];
        error_log("Checking for settlement report selection :: " . $myrow['order_no']);
        if ($_SESSION['selected_order_no'][$myrow['order_no']] == 1)
        {
            error_log("Checking for settlement report selection :: " . $myrow['order_no'] . "  SELECTED");
            if ($selected_supplier == 0) $selected_supplier = $myrow['supp_name'];;
            
            if (strlen($selected_orders) > 0) $selected_orders .= ",";
            $selected_orders .= $myrow['order_no'];
            if ($selected_supplier != $myrow['supp_name']) $supplier_mismatch = true;
        }
        if ($supplier_mismatch) continue;
    }
    if (!$supplier_mismatch)
    {
        //24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements
        /*
         * Save the settlement report to database
         */
        $settlement_report = save_settlement_report($supplier_id, $selected_orders);
        $print_url = $selected_orders;
        unset($_SESSION['selected_order_no']);
        //$_SESSION['selected_order_no']
        meta_forward($_SERVER['PHP_SELF'], "PrintSlip=$print_url");
    } else {
        display_error("Select a unique supplier for preparing settlement report");
    }
}
//---------------------------------------------------------------------------------------------
function save_settlement_report($selected_supplier, $selected_orders) {
    //Get the default wastage set
    error_log("in save_settlement_report().... 1");
    $default_wastage = get_company_pref('default_wastage');
    if (strlen($default_wastage) == 0) $default_wastage = 0;
    else $default_wastage = trim($default_wastage);
    error_log("in save_settlement_report().... 2 default wastage = " . $default_wastage);
    
    //Initialize totals
    $subtotal_total = 0;
    $tax_total = 0;
    $order_total = 0;
    $advance_total = 0;
    $issue_total = 0;
    
    $so_grn_details = get_so_grn_details_rpt($selected_orders);
    $num_rows = db_num_rows($so_grn_details);
    
    $order_total = 0;$advance_total = 0;$subtotal_total = 0;$total_returned = 0;
    
    $current_order = 0;
    error_log("in save_settlement_report().... 2 Num Rows = " . $num_rows);
    if ($num_rows > 0)
    {
        error_log("in save_settlement_report().... 2");
        begin_transaction();
        
        //First insert a template record into 0_settlement_report
        $settlement_report_id = add_settlement_report($selected_supplier);
        error_log("in save_settlement_report().... 3");
        
        while ($myrow = db_fetch($so_grn_details))
        {
            error_log("in save_settlement_report().... 3.1");
            if ($current_order == 0 || $current_order != $myrow['order_no'])
            {
                error_log("in save_settlement_report().... 3.2");
                if ($current_order != 0)
                {
                    error_log("in save_settlement_report().... 3.3... Current order changed to new");
                    
                    error_log("in save_settlement_report().... 3.3a");
                    $current_issue_total = 0;
                    $issued_items = get_service_order_delivery_items($current_order);
                    if (db_num_rows($issued_items) > 0)
                    {
                        error_log("in save_settlement_report().... 3.4");
                        while ($issue_row = db_fetch($issued_items)) {
                            error_log("in save_settlement_report().... 3.5");
                            if ($issue_row['qty_delivered'] > 0) {
                                $current_issue_total += $issue_row['qty_delivered'];
                                error_log("current_issue_total = " . $current_issue_total);
                            } else {
                                $total_returned += abs($issue_row['qty_delivered']);
                                error_log("total_returned = " . $total_returned);
                            }
                            error_log("in save_settlement_report().... 3.6");
                        }//while ($issue_row = db_fetch($issued_items))
                    }//if (db_num_rows($issued_items) > 0)
                    error_log("in save_settlement_report().... 3.7");
                    $issue_total += $current_issue_total;
                        //Get the quantity of materials received against this order (including 5% wastage)
                    $current_receive_total = 0;
                    $received_items = get_so_grn_details($current_order);
                    error_log("in save_settlement_report().... 3.8");
                    if (db_num_rows($received_items) > 0)
                    {
                        error_log("in save_settlement_report().... 3.9");
                        while ($receive_row = db_fetch($received_items))
                        {
                            $current_receive_total += $receive_row['unit_weight_received'];
                        }
                        error_log("in save_settlement_report().... 3.10");
                    }
                    error_log("in save_settlement_report().... 3.11");
                    $current_receive_total += $current_receive_total * .01 * $default_wastage;
                    $receive_total += $current_receive_total;
                    $excess = '';
                    if ($current_receive_total - $current_issue_total > 0) {
                        $excess = 1;//Excess
                    } else if ($current_receive_total - $current_issue_total < 0) {
                        $excess = -1;//Short
                    } else {
                        $excess = 0;//NA
                    }
                    error_log("in save_settlement_report().... 3.12");
                    $subtotal_total += round($current_subtotal);
                    $tax_total += round($current_tax);
                    $order_total += round($current_order_total);
                    $advance_total += round($current_order_paid);
                    error_log("in save_settlement_report().... 3.13");
                    
                    error_log("in save_settlement_report().... 3.13a... sl# ". $slno . ",   issue total = " . $current_issue_total . " ,   current_receive_total = " . $current_receive_total . "  ,  current_receive_total = " . $current_receive_total);
                    //The service order has changed, so save the previous one.
                    $success = add_settlement_repor_detailst($settlement_report_id, $slno, $current_order, $current_order_ref, $current_issue_total, $current_receive_total, $default_wastage, $current_receive_total - $current_issue_total, $excess,
                        round($current_subtotal), round($current_tax), round($current_order_total), round($current_order_paid), round($current_order_total - $current_order_paid));
                    
                    
                }//if ($current_order != 0)
                error_log("in save_settlement_report().... 3.14");
                $slno++;
                $current_order = $myrow['order_no'];
                $current_order_ref = $myrow['reference'];
                $current_subtotal = 0;
                $current_tax = 0;
                $current_order_total = 0;
                $current_order_paid = 0;
                error_log("in save_settlement_report().... 3.15");
            }//if ($current_order == 0 || $current_order != $myrow['order_no'])
            error_log("in save_settlement_report().... 3.16");
            $current_subtotal += sub_total($myrow);
            error_log("in save_settlement_report().... 3.17");
            $current_tax += tax($myrow);
            error_log("in save_settlement_report().... 3.18");
            $current_order_total += total($myrow);
            error_log("in save_settlement_report().... 3.19");
            if ($myrow['advance'] > 0)
            {
                $current_order_paid += paid($myrow['advance']);
            }
            error_log("in save_settlement_report().... 3.20--last loop");
        }
        error_log("in save_settlement_report().... 4");
        //For the last one
        $current_issue_total = 0;
        $issued_items = get_service_order_delivery_items($current_order);
        if (db_num_rows($issued_items) > 0)
        {
            while ($issue_row = db_fetch($issued_items))
            {
                if ($issue_row['qty_delivered'] > 0)
                    $current_issue_total += $issue_row['qty_delivered'];
                    else
                        $total_returned += abs($issue_row['qty_delivered']);
            }
        }
        $issue_total += $current_issue_total;
        error_log("in save_settlement_report().... 5");
        //Get the quantity of materials received against this order (including 5% wastage)
        $current_receive_total = 0;
        $received_items = get_so_grn_details($current_order);
        if (db_num_rows($received_items) > 0)
        {
            while ($receive_row = db_fetch($received_items))
            {
                $current_receive_total += $receive_row['unit_weight_received'];
            }
        }
        $current_receive_total += $current_receive_total * .01 * $default_wastage;
        $receive_total += $current_receive_total;
        
        $excess = '';
        if ($current_receive_total - $current_issue_total > 0) {
            $excess = 1;//Excess
        } else if ($current_receive_total - $current_issue_total < 0) {
            $excess = -1;//Short
        } else {
            $excess = 0;//NA
        }
        error_log("in save_settlement_report().... 6");
        
        $subtotal_total += $current_subtotal;
        $tax_total += $current_tax;
        error_log("Tax total::: " . $tax_total);
        $order_total += $current_order_total;
        $advance_total += $current_order_paid;
        
        //Save the last service order
        $success = add_settlement_repor_detailst($settlement_report_id, $slno, $current_order, $current_order_ref, $current_issue_total, $current_receive_total, $default_wastage, $current_receive_total - $current_issue_total, $excess,
            round($current_subtotal), round($current_tax), round($current_order_total), round($current_order_paid), round($current_order_total - $current_order_paid));
        
        
        error_log("in save_settlement_report().... 7");
        $supplier = get_supplier($selected_supplier);
        error_log("in save_settlement_report().... 8");
        $cgst = 0; $sgst = 0;
        error_log("Supplier GST::: " . $supplier['gst_no']);
        if ($supplier['gst_no'])
        {
            $cgst = $tax_total/2;
            $sgst = $tax_total/2;
        }
        $balance_amount = $order_total - $advance_total;
        //$balance_return = $total_returned;
        $less_tds = $subtotal_total * .01;
        $balance_payable = round(($order_total - $advance_total) - ($subtotal_total * .01));
        
        update_settlement_report($settlement_report_id, $balance_amount, $less_tds, 
            $total_returned, 0, $balance_payable, $cgst, $sgst);
        commit_transaction();
        error_log("in save_settlement_report().... 9-END");
    }
}
function sub_total($row)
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
    return round2($total, user_price_dec());
}

function tax($row)
{
    $service_order = new service_order();
    read_so_grn($row["receipt_no"], $service_order);

    $total = 0;
    // foreach ($service_order->line_items as $stock_item)
    // {
    // $item_info = get_item($stock_item->stock_id);
    // $quantity = $stock_item->qty_received;
    // $item_info_size = $item_info['m_size'] * $quantity;

    // $line_total = $item_info_size * $stock_item->price;
    // $total += $line_total;
    // }
    $taxes = $service_order->get_taxes(null, true);
    foreach ($taxes as $taxitem) {
        if ($taxitem['Value'] != 0) {
            if (! $tax_included) {
                $total += round2($taxitem['Value'], user_price_dec());
            }
        }
    }

    return round2($total, user_price_dec());
    // return round($total);
}

function total($row)
{
    $service_order = new service_order();
    read_so_grn($row["receipt_no"], $service_order);

    $total = 0;
    foreach ($service_order->line_items as $stock_item) {
        $item_info = get_item($stock_item->stock_id);
        $quantity = $stock_item->qty_received;
        $item_info_size = $item_info['m_size'] * $quantity;

        $line_total = $item_info_size * $stock_item->price;
        $total += $line_total;
    }
    $taxes = $service_order->get_taxes(null, true);
    foreach ($taxes as $taxitem) {
        if ($taxitem['Value'] != 0) {
            if (! $tax_included) {
                // $total += round2($taxitem['Value'], user_price_dec());
                $total += $taxitem['Value'];
            }
        }
    }
    return $total;
    // return round2($total, user_price_dec());
    // return round($total);
}

function paid($trans_no)
{
    if ($trans_no != 0) {
        $trans = get_supp_trans($trans_no, ST_SUPPAYMENT);
        return abs($trans['Total']);
    } else {
        return "";
    }
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'order_number', '',null, '', true);

date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
date_cells(_("to:"), 'OrdersToDate');

dimensions_list_cells(_("Project:"), 'project', null, true, 'All Projects');

text_cells(_("Project Name: "), 'dimension');

text_cells(_("Sales Order Ref: "), 'sales_ref');

end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();

locations_list_cells(_("into location:"), 'StockLocation', null, true);

supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

check_cells(_("Show closed:"), 'show_closed', null, false);

submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');
end_row();
start_row();
echo("<td></td><td></td><td></td><td></td>");
submit_cells('GenerateReport', _("Generate Settlement Report"),'',_('Generate Settlement Report from Selected Service Orders'), false);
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

function edit_link($row) 
{
	if (@$_GET['popup'])
		return '';
  	return pager_link( _("Edit"),
		"/manufacturing/service_order_entry.php?" . SID 
		. "ModifyOrderNumber=" . $row["order_no"], ICON_EDIT);
}

function prt_link($row)
{
    
	return print_document_link($row['order_no'], _("Print"), true, ST_SERVICEORDER, ICON_PRINT);
}

//02012018::Ticket#529: New Custom Service Order Report
function prt_custom($row)
{
    return print_document_link($row['order_no'], _("Print Custom"), true, ST_SERVICEORDER, ICON_PRINT);
}
function prt_localised($row)
{
    return print_document_link($row['order_no'], _("Print SO"), true, ST_SERVICEORDER, ICON_PRINT);
}
function prt_xls($row)
{
    return print_document_link($row['order_no'], _("Print SO Excel"), true, ST_SERVICEORDER, ICON_EXCEL);
}

function prt_detail_link($row)
{
    return print_document_link($row['order_no'], _("Print Detail"), true, 200, ICON_PRINT);
}
function prt_material_req($row)
{
    return print_document_link($row['order_no'], _("Material Requirement Report"), true, 202, ICON_PRINT);
}
function prt_material_req_basic($row)
{
    return print_document_link($row['order_no'], _("Material Requirement Report Basic"), true, 203, ICON_PRINT);
}

function prt_so_settle($row)
{
    return print_document_link($row['order_no'], _("Settlement Report"), true, 204, ICON_PRINT);
}

//18092019::Feature#107:New service order detailed report similar to service order view with images.
function so_detail($row)
{
    return print_document_link($row['order_no'], _("SO Detail Report"), true, 205, ICON_PRINT);
}

function notes_link($row)
{
    if (@$_GET['popup'])
        return '';
        global $trans_type;
        $modify = ($trans_type == ST_SALESORDER ? "OrderNumber" : "QuotationNumber");
        return pager_link( _("Edit"),
                "/purchasing/purchase_notes_entry.php?ModifyOrderNumber=" . $row['order_no'], ICON_EDIT);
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
    return get_wf_status(ST_SERVICEORDER, $row["order_no"]);
}

function wf_approver($row)
{
    return get_approver(ST_SERVICEORDER, $row["order_no"]);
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

//15072017::Ticket#337-Show attached documents
function attachments($row)
{
    global $trans_type;
    
    $trans_no = $row['order_no'];
    $type = ST_SERVICEORDER;
    $class='';
    $id='';
    $icon = ICON_VIEW;
    
    if (has_attachment($type, $trans_no)) {
        return viewer_link("",
                "admin/attachment_download_view.php?type_id=$type&trans_no=$trans_no",
                $class, $id, $icon);
    } else
        return "";
}

//30122017::Ticket#524: Show service order status %
function progress($row)
{
    $so_details = get_so_item_details($row['order_no']);
    $order_qty = 0;
    $received_qty = 0;
    while ($myrow = db_fetch($so_details))
    {
        $order_qty += $myrow['quantity_ordered'];
        $received_qty += $myrow['quantity_received'];
    }
    return round((($received_qty * 100) / $order_qty)) . "%";
}

//11072018::Ticket#711: Show invoice number in service order inquiry, if already invoiced
//17012019::Ticket#1002: Service order inquiry not showing invoice# if there are voided GRNs associated with the service order
function invoice($row)
{
    $invoice_id = array();
    $grn_details = get_so_invoice_info($row["order_no"]);
    if (db_num_rows($grn_details) > 0)
    {
        while ($myrow = db_fetch($grn_details))
        {
            if (strlen($myrow['invoice_id']) > 0) 
            {
                $new_invoice_id = rtrim($myrow['invoice_id'],", ");
                if (!in_array($new_invoice_id, $invoice_id))
                {
                    $invoice_id[] = $new_invoice_id;
                }
            }
        }
    }
    
    return implode(',', $invoice_id);    
}

//22042020::Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements
//25042020::Feature #249 - Phase 3 - Service Order settlement report enhancements - Show check box only if not already settled
function select_link($row)
{
    //Check if already settled
    if (is_settled_service_order($row['order_no'])) return _("Settled");
    
    $so_details = get_so_item_details($row['order_no']);
    $order_qty = 0;
    $received_qty = 0;
    while ($myrow = db_fetch($so_details))
    {
        $order_qty += $myrow['quantity_ordered'];
        $received_qty += $myrow['quantity_received'];
    }
    
    $progress = ($received_qty * 100) / $order_qty;
    error_log("Progress = " . $progress);
    
    //Check if there are receipts associated with this order, if so if they all have been approved
    $so_grn_detail = get_so_grn_details($row['order_no']);
    //If there are no GRNs, then return null
    if (db_num_rows($so_grn_detail) == 0) {
        return '';
    } else {
        $all_approved = true;
        
        //Loop through the details and check if all of them have been approved
        while ($myrow = db_fetch($so_grn_detail)) {
            $void_entry = get_voided_entry(ST_SORECEIVE, $myrow['id']);  
            
            if ($void_entry != null) continue;
            if ($myrow['approved'] == 0) $all_approved = false;
        }
        
        if ($all_approved == false) return '';
        
        if ($progress > 98) {//If greater than 98%
            error_log("1");
            rec_checkbox ($row);
        } else {
            error_log("2");
            return '';
        }
    }
}

function rec_checkbox ($row)
{
    $name = "rec_" . $row['order_no'];
    $hidden = 'last[' . $row['order_no'] . ']';
    $value = $_SESSION['selected_order_no'][$row['order_no']];
    // save also in hidden field for testing during 'Approval'
    return check_cells(null, $name, $value, true, _('Select this order')) .
    hidden($hidden, $value, false);
}
//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag ($order_no)
{
    global $Ajax;
    
    $approval_value = check_value("rec_" . $order_no);
    $_SESSION['selected_order_no'][$order_no] = $approval_value;
    return true;
}

//---------------------------------------------------------------------------------------------

$sql = get_sql_for_so_search_completed();

$cols = array(
		_("#") => array('fun'=>'trans_view', 'ord'=>''), 
		_("Reference"), 
        _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Project")=> array('fun'=>'project', 'ord'=>''), 
        _("Description") => array('fun'=>'project_description'),
		_("Supplier") => array('ord'=>''),
		_("Location"),
		_("Status") => array('fun'=>'status', 'ord'=>''), 
		_("Order Date") => array('name'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
        _("Required By") => array('name'=>'required_by', 'type'=>'date', 'ord'=>'desc'),
		_("Currency") => array('align'=>'center'), 
		_("Order Total") => 'amount',
		array('insert'=>true, 'fun'=>'edit_link'),
        array('insert'=>true, 'fun'=>'prt_link'),
        array('insert'=>true, 'fun'=>'prt_custom'),
        //array('insert'=>true, 'fun'=>'prt_xls'),
        array('insert'=>true, 'fun'=>'prt_detail_link'),
        array('insert'=>true, 'fun'=>'prt_material_req'),
        array('insert'=>true, 'fun'=>'prt_material_req_basic'),
        array('insert'=>true, 'fun'=>'prt_so_settle'),
        array('insert'=>true, 'fun'=>'so_detail'),//18092019::Feature#107:New service order detailed report similar to service order view with images.
        array('insert'=>true, 'fun'=>'wf_status'),
);

array_append($cols, array(_("Approver") => array('insert'=>true, 'fun'=>'wf_approver')));
array_append($cols, array(_("Invoice") => array('insert'=>true, 'fun'=>'invoice')));
array_append($cols, array(_("Progress") => array('insert'=>true, 'fun'=>'progress')));
array_append($cols, array(_("Docs") => array('insert'=>true, 'fun'=>'attachments')));
array_append($cols, array(_("Settle") => array('insert'=>true, 'fun'=>'select_link')));
// array_append($cols, array(
//         _("Notes") => array('insert'=>true, 'fun'=>'notes_link')));
//array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));


if (get_post('StockLocation') != $all_items) {
	$cols[_("Location")] = 'skip';
}
//---------------------------------------------------------------------------------------------------

$table =& new_db_pager('orders_tbl', $sql, $cols);

$table->width = "80%";

display_db_pager($table);

$id = find_submit('_rec_');
if ($id != - 1)
{
    change_tpl_flag($id);
}


if (!@$_GET['popup'])
{
	end_form();
	end_page();
}	
?>
