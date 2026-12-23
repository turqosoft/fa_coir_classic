<?php
/*
 * 29052017::Ticket#284-Create purchase invoice against service order receive
 * 09092017::Ticket#401: Filter by Project in Service Invoices screen
 * 09092017::Ticket#402: Unable to modify quantity and price in New Service Invoice
 * 10092017::Ticket#403: New Service Invoice - Filter by Sales Order Reference & Show Sales Order Reference Column
 * 05102017::Ticket#433: Show service tax details in Service Order
 * 08012018::Ticket#540: Service order invoice void not resetting the delivery to be invooicable again
 * 07022018::Ticket#579: Show Service Order Reference in Search Service Orders for Service Invoice
 */
$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

if (get_post('CreateInvoice'))
{
    if (canCreateInvoice()) {
        ///purchasing/po_entry_items.php?NewInvoice=Yes
        //Set the selected supplier into session
        //$_SESSION['selected_so_supplier_id'] = $_POST['supplier_id'];
        //$_SESSION['selected_so_supplier_id'] = get_post('supplier_id');
        meta_forward($path_to_root . "/purchasing/po_entry_items.php","NewInvoice=1");
    }
} else {
    //unset($_SESSION['selected_so_detail_item']);
    unset($_SESSION['PROCESSING_SO']);
}

function canCreateInvoice() {
    $current_supplier_id = 0;
    $current_project_id = 0;
   //Check if the GRNs selected all below to the same supplier else throw error 
   $sql = get_sql_for_so_grn_items();
   $result = db_query($sql, "Could not get SO GRN details");
    //$result = get_so_grn_item_ids();
    while ($myrow = db_fetch($result)) {
        $value = $_SESSION['selected_so_detail_item'][$myrow['id']];
        if ($value == 1) {
            $selected_row_supplier_id = $myrow['supplier_id'];
            $selected_row_project_id = $myrow['dimension_id'];
            if ($current_supplier_id != 0 && $current_supplier_id != $selected_row_supplier_id) {
                display_error("Please select GRNs from same Supplier for invoicing");
                return false;
            } else if ($current_supplier_id == 0) {
                $current_supplier_id = $selected_row_supplier_id;
            }
            
            if ($current_project_id != 0 && $current_project_id != $selected_row_project_id) {
                display_error("Please select GRNs from same Project for invoicing");
                return false;
            } else if ($current_project_id== 0) {
                $current_project_id= $selected_row_project_id;
            }
        }
    }
    return true;
}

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

if (!@$_GET['popup'])
    start_form();
    
    start_table(TABLESTYLE_NOBORDER);
    start_row();
    
    date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
    date_cells(_("to:"), 'OrdersToDate');
    
    supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);
    end_row();
    text_cells(_("SO#: "), 'so_id');
    text_cells(_("SO Ref: "), 'so_ref');
    end_row();
    start_row();
    
    
    start_row();
    
    dimensions_list_cells(_("Project:"), 'project', null, true, "All Projects");
    
    text_cells(_("Project: "), 'dimension');
    
    text_cells(_("Sales Ref.: "), 'sales_ref');
    
    submit_cells('SearchOrders', _("Search"),'',_('Search Deliveries'), 'default');
    end_row();
    end_table(1);

    //---------------------------------------------------------------------------------------------
    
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
    
    function prt_detail_link($row)
    {
        
        return print_document_link($row['order_no'], _("Print Detail"), true, 200, ICON_PRINT);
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
    
    function trans_view($trans)
    {
        return get_trans_view_str(ST_SERVICEORDER, $trans["order_no"]);
    }
    
    function service_order($row) {
        return get_trans_view_str(ST_SERVICEORDER, $row["service_order_no"]);
    }
    function reference($row)
    {
        return $row["soref"];
    }
    
    function supplier($row) {
        return $row["supp_name"];
    }
    function item_code($row) {
        return $row["item_code"];
    }
    function item_name($row) {
        return $row["description"];
    }
    function category($row) {
        return $row["category"];
    }
    function delivery_date($row) {
        return sql2date($row["delivery_date"]);
    }
    function received_qty($row) {
        return $row["qty_recd"];
    }
    function invoiced_qty($row) {
        return $row["quantity_inv"];
    }
    function unit_price($row) {
        return $row["unit_service_price"];
    }
    function line_total($row) {
        return $row["qty_recd"] * $row["unit_service_price"];
    }
    function id($row) {
        return $row["id"];
    }
    function grn_no($row) {
        //return $row["so_grn_batch_id"];
        return get_trans_view_str(ST_SORECEIVE, $row["so_grn_batch_id"]);
    }
    function grnref($row) {
        return $row["grnref"];
    }
    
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
    
    function service($trans)
    {
        if (strlen($trans['service_item_code']) > 0)
        {
            $service_item = "(" . $trans['service_item_code'] . ")" . $trans['service_item_description'];
            return $service_item;
        }
        else {
            return 'NIL';
        }
    }
    
    function sales_order($row)
    {
        return $row['sales_ref'];
    }
    
    //08012018::Ticket#540: Service order invoice void not resetting the delivery to be invooicable again
    function invoice($row)
    {
        return $row['invoice_id'];
    }
    
    function rec_checkbox ($row)
    {
        if ($row["qty_recd"] - $row["quantity_inv"] > 0) {
            $name = "rec_" . $row['id'];
            $hidden = 'last[' . $row['id'] . ']';
            $value = $_SESSION['selected_so_detail_item'][$row['id']];
            
            // save also in hidden field for testing during 'Approval'
            return checkbox(null, $name, $value, true, _('Select this project')) . hidden($hidden, $value, false);
        } else {
            return '';
        }
    }
    //
    // Update the session value if respective checkbox value has changed.
    //
    function change_tpl_flag ($id)
    {
        global $Ajax;
        $selected_value = check_value("rec_" . $id);
        $_SESSION['selected_so_detail_item'][$id] = $selected_value;
        return true;
    }
    
    $selected_line_id = find_submit('_rec_');
    if ($selected_line_id != - 1)
    {
        change_tpl_flag($selected_line_id);
        $Ajax->activate('_page_body');
    }
    
    //---------------------------------------------------------------------------------------------
    
    $sql = get_sql_for_so_grn_items();
    
    $cols = array(
            _("Service Order#") => array('fun'=>'service_order', 'ord'=>''),
            _("Reference") => array('fun'=>'reference'),
            _("GRN#") => array('fun'=>'grn_no', 'ord'=>''),
            _("GRN Ref.") => array('fun'=>'grnref'),
            _("GRN Det#") => array('fun'=>'id', 'ord'=>''),
            _("Sales Ref.") => array('fun'=>'sales_order'),
            _("Project") => array('fun'=>'project'),
            
            _("Supplier") => array('fun'=>'supplier', 'ord'=>''),
            _("Item Code") => array('fun'=>'item_code'),
            _("Item Name") => array('fun'=>'item_name', 'ord'=>''),
            _("Category") => array('fun'=>'category'),
            _("Delivery Date") => array('fun'=>'delivery_date'),
            _("Qty Received") => array('fun'=>'received_qty'),
            _("Qty Invoiced") => array('fun'=>'invoiced_qty'),
            _("Service") => array('fun'=>'service'),
            //_("Unit Service Cost") => array('fun'=>'unit_price'),
           // _("Line Total") => array('fun'=>'line_total'),
            _("Invoice#") => array('fun'=>'invoice'),
            _("Select") => array('align' => 'center', 'insert' => true, 'fun' => 'rec_checkbox')
    );
    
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
    
    echo("<br>");
    
    start_table();
    start_row();
    
    submit_cells('CreateInvoice', _("Create Invoice"),'',_('Click to go to Invoicing Screen'));
    
    end_row();
    
    end_table();
    
    
    
    if (!@$_GET['popup'])
    {
        end_form();
        end_page();
    }
    ?>