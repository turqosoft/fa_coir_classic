<?php
/*
 * 15082017::Added - Ticket#358 - Multi step GRN to trap errors entered by the receiver.
 * 01092017::Ticket#393: Multi Step GRN for Service Order
 * 14092017::TICKET#409: Approve landing - Ability to enter approved quantity and weight
 * 16092017::Ticket#413: Approve Landing- Approval validations
 */
$page_security = 'SA_INBOXLANDINGS';
$path_to_root = "../";
include_once ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once ($path_to_root . "/admin/db/workflow_db.inc");

include_once ($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once ($path_to_root . "/purchasing/includes/db/po_db.inc");

include_once ($path_to_root . "/purchasing/includes/db/grn_db.inc");
include_once ($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");

include_once ($path_to_root . "/purchasing/includes/po_class.inc");
include_once ($path_to_root . "/manufacturing/includes/so_class.inc");

include_once ($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once ($path_to_root . "/includes/db/inventory_db.inc");

include_once ($path_to_root . "/admin/db/approve_landing_db.inc");

if (! @$_GET['popup']) {
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 500);
    if ($use_date_picker)
        $js .= get_js_date_picker();
    page(_($help_context = "Approve Landings"), false, false, "", 
            $js);
}

simple_page_mode(true);
// ---------------------------------------------------------------------------------------------
if ($Mode=='ADD_ITEM'){
    display_error( _("Add not allowed."));
}
if ($Mode=='UPDATE_ITEM'){
    if ($selected_id == 0)
    {
        
    }
    if (!input_num('qty_landed'))
    {
        $input_error = 1;
        display_error( _("The quantity entered was not positive number."));
        set_focus('qty_landed');
    } elseif (!input_num('wt_landed'))
    {
        $input_error = 1;
        display_error( _("The weight entered was not positive number."));
        set_focus('wt_landed');
    }
    if ($input_error == 0)
    {
        $poinfo = get_po_info($_POST['po_number']);
        $po_detail_info = get_po_item($_POST['po_detail_item']);
        update_landed_item($selected_id, $_POST['po_number'], $poinfo['supplier_id'], $_POST['dellivered_by'], $_POST['landed_on'], $_POST['location'], $_POST['po_detail_item'], $po_detail_info['name'], input_num('qty_landed'), input_num('wt_landed'), $_POST['landing_notes']);
        display_notification(_("Selected Landing has been updated."));
        $Mode = 'RESET';
    }
}
//--------------------------------------------------------------------------------------------------

if ($Mode == 'Delete')
{
    delete_landed_item($selected_id);
    display_notification(_("Selected Landing has been sucessfully deleted."));
    $Mode = 'RESET';
}

if ($Mode == 'RESET')
{
    $selected_id = -1;
    unset($_POST);
}

// --------------------------------------------------------------------------------------------------

// --------------------------------------------------------------------------------------------------

if (! @$_GET['popup'])
    start_form();

// ---------------------------------------------------------------------------------------------
    function land_landing_order($row)
    {
        return $row["id"];
    }
    //     function supplier($row)
    //     {
    //         $supplier = get_supplier($row["supplier_id"]);
    //         return $supplier['supp_name'];
    //     }
    function landing_order($row)
    {
        return $row["order_no"];
    }
    function land_landed_by($row)
    {
        $supplier = get_supplier($row["landed_by"]);
        return $supplier['supp_name'];
    }
    function land_landing_date($row)
    {
        return sql2date($row["landing_date"]);
    }
    function land_location($row)
    {
        $location = get_location_name($row["loc_code"]);
        return $location;
    }
    function land_item_code($row)
    {
        return $row["item_code"];
    }
    function land_description($row)
    {
        return $row["description"];
    }
    function land_category($row)
    {
        $po_detail_info = get_po_item($row['po_detail_item']);
        
        return $po_detail_info["categoryname"];
    }
    function land_units($row)
    {
        $po_detail_info = get_po_item($row['po_detail_item']);
        
        return $po_detail_info["units"];
    }
    function land_qty_landed($row)
    {
        return $row["qty_landed"];
    }
    function land_qty_approved($row)
    {
        return $row["qty_approved"];
    }
    function land_wt_landed($row)
    {
        return $row["unit_weight_landed"];
    }
    function land_wt_approved($row)
    {
        return $row["unit_weight_approved"];
    }
    function land_approved($row)
    {
        return $row["approved"]==1?'Approved':'Pending Approval';
    }
    function land_select_link($row)
    {
        return $row["approved"]==1?'':button('Edit'.$row["id"], _("Select"), _("Select"), ICON_EDIT);
        //return button('Edit'.$row["id"], _("Select"), _("Select"), ICON_EDIT);
    }
    
    function land_delete_link($row)
    {
        return $row["approved"]==1?'':button('Delete'.$row["id"], _("Delete"), _("Delete"), ICON_DELETE);
        //return button('Delete'.$row["id"], _("Delete"), _("Delete"), ICON_DELETE);
    }
    
    function land_rec_checkbox ($row)
    {
        $name = "land_rec_" . $row['id'];
        $hidden = 'landlast[' . $row['id'] . ']';
        
//         error_log(sprintf(_("YIS::approve_landings.php::rec_checkbox()::Order#::: %s"), $row['order_no']));
//        error_log(sprintf(_("YIS::approve_landings.php::land_rec_checkbox()::Landing ID::: %s -  Session Value::: %s"), $row['id'], $_SESSION['selected_landed_item'][$row['id']]));
        if ($row["approved"] != 1) {
            if ($_SESSION['selected_landed_item'][$row['id']] == 1)
                $value = 1;
            else 
                $value = 0;
            return checkbox(null, $name, $value, true, _('Select this line item')) . hidden($hidden, $value, false);
        } else {
            return "";
        }
    }
    //
    // Update the session value if respective checkbox value has changed.
    //
    function land_change_tpl_flag ($selected_landed_line_id)
    {
        global $Ajax;
        
        $selected_value = check_value("land_rec_" . $selected_landed_line_id);
        $_SESSION['selected_landed_item'][$selected_landed_line_id] = $selected_value;
        return true;
    }
    $selected_landed_line_id = find_submit('_land_rec_');
    if ($selected_landed_line_id != - 1 && $_SESSION['selected_landed_order'] != null && $_SESSION['selected_landed_order'] != 0)
    {
        land_change_tpl_flag($selected_landed_line_id);
        $Ajax->activate('_page_body');
    }
    
//---------------------------------------------------------------------------------------------
    
function view_controls ($order_number=0)
{
    global $selected_id;
    
    div_start('landings');
    
    display_heading(_("Landings"));
    
    if ($_SESSION['selected_landed_order'] != null) {
        $order_number = $_SESSION['selected_landed_order'];
    } else {
        $order_number = 0;
    }
    
    //Get all un-approved landing for the selected Order
    $sql = get_sql_for_item_landings($order_number, true, false);
//     $cols = array(
//             _("Landing#") => array(
//                     'fun' => 'land_landing_order'
//             ),
//             _("Order#") => array(
//                     'fun' => 'landing_order'
//             ),
//             // _("Supplier") => array('fun'=>'supplier'),
//             _("Landed By") => array(
//                     'fun' => 'land_landed_by'
//             ),
//             _("Date") => array(
//                     'fun' => 'land_landing_date'
//             ),
//             _("Into Location") => array(
//                     'fun' => 'land_location'
//             ),
//             _("Item") => array(
//                     'fun' => 'land_description'
//             ),
//             _("Category") => array(
//                     'fun' => 'land_category'
//             ),
//             _("Unit") => array(
//                     'fun' => 'land_units'
//             ),
//             _("Landed") => array(
//                     'fun' => 'land_qty_landed'
//             ),
//             _("Approved") => array(
//                     'fun' => 'land_qty_approved'
//             ),
//             _("Landed (Kg)") => array(
//                     'fun' => 'land_wt_landed'
//             ),
//             _("Approved (Kg)") => array(
//                     'fun' => 'land_wt_approved'
//             ),
//             _("Status") => array(
//                     'fun' => 'land_approved'
//             ),
//             array(
//                     'insert' => true,
//                     'fun' => 'land_select_link',
//                     align => 'center'
//             ),
//             array(
//                     'insert' => true,
//                     'fun' => 'land_delete_link',
//                     align => 'center'
//             ),
//             _("Select") => array('align' => 'center', 'insert' => true, 'fun' => 'land_rec_checkbox')
//     );
//     $table = & new_db_pager('landing_tbl', $sql, $cols);
//     $table->width = "80%";
//     display_db_pager($table);

    $landings = db_query($sql, 'Could not get landing details');
    //div_start('issue_table');
    start_table(TABLESTYLE, "width=90%");
    
    $th = array(
            _("Landing#"),
            _("Order#"),
            _("Landed By"),
            _("Date"),
            _("Into Location"),
            _("Item"),
            _("Category"),
            _("Unit"),
            _("Landed"),
            _("Approve"),
            _("Landed(Kg)"),
            _("Approve(Kg)"),
            _("Status"),
            _("Edit"),
            _("Delete"),
            _("Select")
    );
    
    table_header($th);
    $k = $j = 0; // row colour counter
    
    $dec = user_price_dec();
    
    while ($landing_row_item=db_fetch($landings))
    {
        label_cell($landing_row_item['id']);
        label_cell($landing_row_item['order_no']);
        $supplier = get_supplier($landing_row_item["landed_by"]);
        label_cell($supplier['supp_name']);
        label_cell(sql2date($landing_row_item['landing_date']));
        $location = get_location_name($landing_row_item["loc_code"]);
        label_cell($location);
        label_cell($landing_row_item['description']);
        $po_detail_info = get_po_item($landing_row_item['po_detail_item']);
        label_cell($po_detail_info["categoryname"]);
        label_cell($po_detail_info["units"]);
        label_cell($landing_row_item['qty_landed']);
        
        //label_cell($landing_row_item['qty_approved']);
        qty_cells(null, 'qty_' . $landing_row_item['id'],number_format2(0, $dec),"align=right", null, $dec);
        
        label_cell($landing_row_item['unit_weight_landed']);
        
        //label_cell($landing_row_item['unit_weight_approved']);
        qty_cells(null, 'wht_' . $landing_row_item['id'],number_format2(0, $dec),"align=right", null, $dec);
        
        label_cell($landing_row_item["approved"]==1?'Approved':'Pending Approval');
        
        label_cell($landing_row_item["approved"]==1?'':button('Edit'.$landing_row_item["id"], _("Select"), _("Select"), ICON_EDIT));
        label_cell($landing_row_item["approved"]==1?'':button('Delete'.$landing_row_item["id"], _("Delete"), _("Delete"), ICON_DELETE));
        
        $name = "land_rec_" . $landing_row_item['id'];
        $hidden = 'landlast[' . $landing_row_item['id'] . ']';
        
        if ($landing_row_item["approved"] != 1) {
            if ($_SESSION['selected_landed_item'][$landing_row_item['id']] == 1)
            {
                $value = 1;
            } else 
            {
                $value = 0;
            }
            label_cell(checkbox(null, $name, $value, true, _('Select this line item')) . hidden($hidden, $value, false));
        }
        
        alt_table_row_color($k);
        
        $j ++;
        If ($j == 12) {
            $j = 1;
            table_header($th);
        }
    }
    
    end_table();
    
    div_end();
    
    echo (br(1));
    
    submit_center('ApproveLanding', _("Approve Selected"), true, '', 'default');
    
    $po_info = get_po_info($order_number);
    $_POST['dellivered_by'] = $po_info["supplier_id"];
    
    start_table(TABLESTYLE2);
    
    if ($selected_id != - 1) {
        hidden('po_landed_item', $selected_id);
        hidden('selected_id', $selected_id);
        
        // $myrow = get_po_item($selected_id);
        $myrow = get_landed_item($selected_id);
        
        $_POST['landed_on'] = $myrow["landing_date"];
        
        $_POST['po_detail_item'] = $myrow["po_detail_item"];
        
        $_POST['location'] = $myrow["loc_code"];
        
        $_POST['dellivered_by'] = $myrow["landed_by"];
        
        $_POST['landed_on'] = sql2date($myrow["landing_date"]);
        
        $_POST['qty_landed'] = $myrow["qty_landed"];
        $_POST['wt_landed'] = $myrow["unit_weight_landed"];
        
        $_POST['landing_notes'] = $myrow["landing_notes"];
    } else {
        hidden('po_landed_item', '');
    }
    echo '<br>';
    
    div_start('landing');
    
    label_row(_("Landing#"), ($selected_id == - 1 ? '' : $selected_id));
    // hidden('po_number', $order_number);
    
    label_row(_("Order #:"), ($order_number == - 1 ? '' : $order_number));
    hidden('po_number', $order_number);
    
    if (isset($_POST['dellivered_by']))
        supplier_list_row(_("Landing By"), 'dellivered_by', 
                $_POST['dellivered_by']);
    else
        supplier_list_row(_("Landing By"), 'dellivered_by');
    
    locations_list_row(_("Location"), 'location');
    
    // PO item list drop down
    if (isset($_POST['po_detail_item']))
        po_items_list_row(_("Item"), 'po_detail_item', $order_number, 
                $_POST['po_detail_item']);
    else
        po_items_list_row(_("Item"), 'po_detail_item', $order_number);
    
    // PO item category
    
    qty_row(_('Quantity'), 'qty_landed', ($_POST['qty_landed'] == '' ? 0 : $_POST['qty_landed']));
    qty_row(_('Weight'), 'wt_landed', ($_POST['wt_landed'] == '' ? 0 : $_POST['wt_landed']));
        
    date_row(_("Landed Date"), 'landed_on');
    
    textarea_row(_("Memo:"), 'landing_notes', null, 30, 4);
    end_table(1);
    
    submit_add_or_update_center($selected_id == - 1, '', 'both');
    
    div_end();
}

// ---------------------------------------------------------------------------------------------
function order_no($myrow)
{
    return get_trans_view_str(ST_PURCHORDER, $myrow["order_no"]);
}
function reference($myrow)
{
    return $myrow["reference"];
}
function ord_type($myrow)
{
    global $systypes_array;
    return $systypes_array[$myrow["landing_type"]];
}

function supplier($myrow)
{
    return $myrow["supp_name"];
}
function ord_date($myrow)
{
    return sql2date($myrow["orddate"]);
}
function required_by($myrow)
{
    return sql2date($myrow["requiredby"]);
}
function project($myrow)
{
    return get_dimension_string($myrow["dimensionid"]);
}

function rec_checkbox ($row)
{
    
    $name = "rec_" . $row['order_no'];
    $hidden = 'last[' . $row['order_no'] . ']';
    
    if ($row['order_no'] == $_SESSION['selected_landed_order'])
        $value = 1;
    else 
        $value = 0;
    
    return checkbox(null, $name, $value, true, _('Select this line item')) . hidden($hidden, $value, false);
    
}
//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag ($order_no)
{
    global $selected_id;
    global $Ajax;
    
    $selected_value = check_value("rec_" . $order_no);
    
    $_SESSION['selected_landed_item'] = null;
    unset($_POST);
    $selected_id = -1;
    
    if ($selected_value == 1)
        $_SESSION['selected_landed_order'] = $order_no;
    else
        $_SESSION['selected_landed_order'] = 0;
            
    return true;
}

$selected_line_id = find_submit('_rec_');
if ($selected_line_id != - 1)
{
    change_tpl_flag($selected_line_id);
    $Ajax->activate('_page_body');
}

$selected_order_type = find_submit('_ordtype_');
if ($selected_order_type != - 1)
{
    $selected_ord_value = check_value("ordtype_" . $selected_order_type);
    if ($selected_ord_value == 1)
    {
        $_SESSION['selected_order_type'] = $selected_order_type;
    } else
    {
        $_SESSION['selected_order_type'] = 0;
    }
    $_SESSION['selected_landed_order'] = null;
    $Ajax->activate('_page_body');
}

function display_landed_order_info()
{
    if ($_SESSION['selected_order_type'] != null)
    {
        //error_log(sprintf(_("YIS::approve_landing.php::display_landed_order_info()::selected_order_type::: %s"), $_SESSION['selected_order_type']));
        if ($_SESSION['selected_order_type'] == ST_PURCHORDER)
        {
            $purch_order = 1;
            $servc_order = 0;
        } else if ($_SESSION['selected_order_type'] == ST_SERVICEORDER)
        {
            $purch_order = 0;
            $servc_order = 1;
        } else 
        {
            $purch_order = 0;
            $servc_order = 0;
        }
        //error_log(sprintf(_("YIS::approve_landing.php::display_landed_order_info()::purch_order = %s -- servc_order = %s"), $purch_order, $servc_order));
    }
    
    display_heading(_("Order Type"));
    start_table();
    start_row();
    check_cells(_("Purchase Order"), "ordtype_" . ST_PURCHORDER, $purch_order, true);
    check_cells(_("Service Order"), "ordtype_" . ST_SERVICEORDER, $servc_order, true);
    end_row();
    end_table(1);
    
    
    if ($_SESSION['selected_order_type'] != null)
    {
        display_heading(_("Outstanding Orders With Landings"));
        
        $sql = get_sql_for_landings($_SESSION['selected_order_type']);
        
        $cols = array(
                _("Order#") => array('fun'=>'order_no'),
                _("Reference") => array('fun'=>'reference'),
                _("Type") => array('fun'=>'ord_type'),
                _("Supplier") => array('fun'=>'supplier'),
                _("Order Date") => array('fun'=>'ord_date'),
                _("Required By") => array('fun'=>'required_by'),
                _("Project") => array('fun'=>'project'),
                //_("Select") => array('insert'=>true, 'fun'=>'select_link'),
                _("Select") => array('align' => 'center', 'insert' => true, 'fun' => 'rec_checkbox')
        );
        $table =& new_db_pager('po_tbl', $sql, $cols);
        $table->width = "85%";
        
        display_db_pager($table);
    }
    
}

function display_po_details ($order_no)
{
    $result = get_po_items($order_no);
    
    div_start('code_table');
    start_table(TABLESTYLE, "width=60%");
    
    $th = array(
            _("Item Code"),
            _("Item"),
            _("Category"),
            _("Ordered Quantity"),
            _("Unit"),
            _("Received"),
            _("Ordered Weight"),
            _("Received Weight")
    );
    
    table_header($th);
    
    $k = $j = 0; // row colour counter
    
    while ($myrow = db_fetch($result)) {
        alt_table_row_color($k);
        
        label_cell($myrow["item_code"]);
        
        $item_info = get_item($myrow["item_code"]);
        
        label_cell($item_info['description']);
        label_cell($item_info['category_description']);
        
        qty_cell($myrow["quantity_ordered"], $dec);
        label_cell($item_info["units"]);
        
        qty_cell($myrow["quantity_received"], $dec);
        
        qty_cell($myrow["unit_weight_ordered"], $dec);
        qty_cell($myrow["unit_weight_received"], $dec);
        
        end_row();
        
        $j ++;
        If ($j == 12) {
            $j = 1;
            table_header($th);
        } // end of page full new headings
    } // end of while loop
    
    end_table();
    div_end();
}

function create_landing_approval_cart($selected_order)
{
    global $Refs;
    //Set the cart to read the PO
    $cart = new purch_order;
    $cart->trans_type = ST_PURCHORDER;
    read_po($selected_order, $cart);
    //By default received quantity will be set as ordered quantity in line items, so reset all to 0
    foreach ($cart->line_items as $line){
        $cart->line_items[$line->line_no]->receive_qty = 0;
        $cart->line_items[$line->line_no]->unit_weight_received = 0;
    }
    //Set the cart for GRN
    $cart->due_date = $cart->orig_order_date = new_doc_date();
    $cart->trans_type = ST_SUPPRECEIVE;
    $cart->reference = $Refs->get_supp_next(ST_SUPPRECEIVE,$cart->supplier_id);
    return $cart;
}

function approve_landings($landings)
{
    for ($i = 0; $i < count($landings); $i++) {
        $landing_no =  $landings[$i];
        approve_landed_item($landing_no);
    }
}

function approve_landing()//New working function - Will create GRN with multiple landings.
{
    global $Refs;
    
    //Get the selected Order from the session
    $selected_order =  $_SESSION['selected_landed_order'];
    //Get the selected Order type from the session
    $selected_order_type = $_SESSION['selected_order_type'];
    
    //Set the cart to read the order
    if ($selected_order_type == ST_PURCHORDER)
    {
        $cart = new purch_order;
        $cart->trans_type = ST_PURCHORDER;
        read_po($selected_order, $cart);
        $cart->trans_type = ST_SUPPRECEIVE;
        $cart->reference = $Refs->get_supp_next(ST_SUPPRECEIVE,$cart->supplier_id);
    } else 
    {
        $cart = new service_order;
        $cart->trans_type = ST_SERVICEORDER;
        read_so($selected_order, $cart);
        $cart->trans_type = ST_SORECEIVE;
        //$cart->reference = $Refs->get_supp_next(ST_SORECEIVE,$cart->supplier_id);
        $cart->reference = $Refs->get_next(ST_SORECEIVE);
    }
    foreach ($cart->line_items as $line){
        $cart->line_items[$line->line_no]->receive_qty = 0;
        $cart->line_items[$line->line_no]->unit_weight_received = 0;
    }
    $cart->due_date = $cart->orig_order_date = new_doc_date();
    
    $delivered_by = null;
    $delivery_notes = null;
    $delivery_location = null;
    $req_del_date = null;
    $orig_order_date = null;
    
    $approved_landed_count = 0;
    
    //Iterate through the ORDER items
    foreach ($cart->line_items as $line)
    {
        $result = get_landings_for_orderdetailitem($line->po_detail_rec, $selected_order_type);
        //Iterate through the un-approved list
        while ($myrow = db_fetch($result))
        {
            if ($_SESSION['selected_landed_item'][$myrow['id']] == 1 && $_POST['qty_'.$myrow['id']] > 0 && $_POST['qty_'.$myrow['id']] <= $myrow['qty_landed'])
            {
                //$line->receive_qty = $myrow['qty_landed'];
                $line->receive_qty = $_POST['qty_'.$myrow['id']];//Approved quantity
                
                //$line->unit_weight_received = $myrow['unit_weight_landed'];
                $line->unit_weight_received = $_POST['wht_'.$myrow['id']];//Approved weight
                
                //$cart->due_date = $cart->orig_order_date = $myrow['landing_date'];
                $orig_order_date= sql2date($myrow['landing_date']);
                $req_del_date = $myrow['landing_date'];
                $delivery_location = $myrow['loc_code'];
                $delivered_by= $myrow['landed_by'];
                $delivery_notes= $myrow['landing_notes'];
                
                approve_landed_item($myrow['id'], $line->receive_qty, $line->unit_weight_received);
                $approved_landed_count++;
            }
        }
    }
    
    if ($approved_landed_count > 0)
    {
        $cart->orig_order_date = $orig_order_date;
        $cart->req_del_date = $req_del_date;
        $cart->Location = $delivery_location;
        $cart->delivered_by = $delivered_by;
        $cart->delivery_notes = $delivery_notes;
        
        if ($selected_order_type == ST_PURCHORDER)
        {
            $grn_no = add_grn($cart);
        } else 
        {
            $grn_no = add_so_grn($cart);
        }
        //Unset the session variable
        unset($_SESSION['selected_landed_item']);
        display_notification(_("All selected Landing approved and GRN# " . $grn_no . " entered."));
    } else {
        display_error(_("Nothing Selected for approval."));
    }
    return $approved_landed_count;
}

// ----------------------------------------------------------------------------------------
$selected_order = null;
if (isset($_GET['OrderNumber'])) {
    unset($_SESSION['OrderNumber']);
    $selected_order = $_GET['OrderNumber'];
    $_SESSION['OrderNumber'] = $selected_order;
} elseif (isset($_SESSION['OrderNumber'])) {
    $selected_order = $_SESSION['OrderNumber'];
}

//----------------------------------------------------------------------------------------
if (isset($_POST['ApproveLanding']))
{
    //Check if an Order has been selected
    if ($_SESSION['selected_landed_order'] != null && $_SESSION['selected_landed_order'] != 0)
    {
        //Check if atlease one landing is selected for approval
        //BUG::TBD::If a landed item is selected and then un-selected, and then clicking the "Approve" button, this check won't work.
        if ($_SESSION['selected_landed_item'] != null && sizeof($_SESSION['selected_landed_item']) > 0)
        {
            $approved_count = approve_landing($_SESSION['selected_landed_item']);//Check if quantity entered is greater than zero. Done in approve_landing(..)
            if ($approved_count > 0)
            {
                $Ajax->activate('_page_body');
            }
        } else {
            display_error( _("Please Select atleast one landing."));
        }
    } else {
        display_error( _("Please Select a Purchase Order."));
    }
}
//---------------------------------------------------------------------------------------------

hidden('supplier');

display_landed_order_info();
echo (br(1));

//display_po_details($selected_order);
echo (br(1));
// ----------------------------------------------------------------------------------------
// if (isset($_POST['ProcessValidate']))
// {
// process_workflow();
// $Ajax->activate('_page_body');
// }
// ---------------------------------------------------------------------------------------------
if ($_SESSION['selected_landed_order'] != null && $_SESSION['selected_landed_order'] != 0)
{
    view_controls($_SESSION['selected_landed_order']);
}

// ---------------------------------------------------------------------------------------------

if (! @$_GET['popup']) {
    end_form();
    end_page();
}
?>