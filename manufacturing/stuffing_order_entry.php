<?php
/**********************************************************************
 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 18112019::Bug #128-Add the ability to set zero price for stuffing order items while modifying a stuffing order.
 01122019::Bug #143::Unable to cancel/delete a stuffing order
 ***********************************************************************/
$path_to_root = "..";
$page_security = 'SA_WORKORDERENTRY';
include_once ($path_to_root . "/manufacturing/includes/so_class.inc");
include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");
include_once ($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once ($path_to_root . "/manufacturing/includes/ui/stuffing_ui.inc");
include_once ($path_to_root . "/manufacturing/includes/db/sto_db.inc");
include_once ($path_to_root . "/sales/includes/cart_class.inc");
include_once ($path_to_root . "/admin/db/workflow_db.inc");
include_once ($path_to_root . "/includes/db/audit_trail_db.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/includes/ui/ui_input.inc");
include_once ($path_to_root . "/includes/ui/ui_globals.inc");
include_once ($path_to_root . "/includes/ui/ui_lists.inc");



set_page_security(@$_SESSION['PO']->trans_type, array(
    ST_SALESORDER_STUFFING => 'SA_PURCHASEORDER'
), array(
    'NewStuffingOrder' => 'SA_PURCHASEFORSALES'
));
$js = '';
if ($use_popup_windows)
    $js .= get_js_open_window(900, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();
if (isset($_GET['ModifyStuffingNumber']) && is_numeric($_GET['ModifyStuffingNumber'])) {
    $_SESSION['page_title'] = _($help_context = "Modify Stuffing Order #") . $_GET['ModifyStuffingNumber'];
    create_new_sto(ST_SALESORDER_STUFFING, $_GET['ModifyStuffingNumber']);
    copy_from_cart();
} else if (isset($_GET['NewStuffingOrder']) && is_numeric($_GET['NewStuffingOrder'])) {
    $_SESSION['page_title'] = _($help_context = "Stuffing Order Entry");
    create_new_sto(ST_SALESORDER_STUFFING, 1, 0, 0, 1);
    copy_from_cart();
}
page($_SESSION['page_title'], false, false, "", $js);
// ---------------------------------------------------------------------------------------------------

check_db_has_suppliers(_("There are no suppliers defined in the system."));

check_db_has_purchasable_items(_("There are no purchasable inventory items defined in the system."));

// ---------------------------------------------------------------------------------------------------------------
if (isset($_GET['AddedID'])) {
    $order_no = $_GET['AddedID'];
    $trans_type = ST_SALESORDER_STUFFING;

    if (! isset($_GET['Updated']))
        display_notification_centered(_("Stuffing Order has been entered"));
    else
        display_notification_centered(_("Stuffing Order has been entered") . " #$order_no");
    display_note(get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $order_no, _("&View This Stuffing Order")), 0, 1);

    display_note(print_document_link($order_no, _("&Print This Stuffing Order"), true, $trans_type), 0, 1);

//     display_note(print_document_link($order_no, _("&Email This Stuffing Order"), true, $trans_type, false, "printlink", "", 1));

    hyperlink_params("$path_to_root/manufacturing/inquiry/sales_orders_view.php", _("Select Another Sales Order For Stuffing"), "type=30");

//     hyperlink_no_params($path_to_root . "/manufacturing/inquiry/outstanding_stuffing_order.php", _("Select An &Outstanding Stuffing Order"));

    display_footer_exit();
}

if (isset($_GET['ClosedID'])) {
    $order_no = $_GET['ClosedID'];
    $trans_type = ST_SERVICEORDER;

    if (! isset($_GET['ClosedID']))
        display_notification_centered(_("No action"));
    else
        display_notification_centered(_("Service Order has been closed") . " #$order_no");

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Service Order"), "NewOrder=yes");

    hyperlink_no_params($path_to_root . "/manufacturing/inquiry/so_search.php", _("Select An &Outstanding Service Order"));

    display_footer_exit();
}

// ------------------------------------------------------------------------------------
function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('items_table');
    set_focus('_stock_id_edit');
}

// --------------------------------------------------------------------------------------------------
function unset_form_variables()
{
    unset($_POST['stock_id']);
    unset($_POST['qty']);
    unset($_POST['price']);
}

// ---------------------------------------------------------------------------------------------------
function handle_delete_item($line_no)
{
    if ($_SESSION['PO']->some_already_received($line_no) == 0) {
        if($_SESSION['PO']->lines_on_order > 1){
            $_SESSION['PO']->remove_from_order($line_no);
            unset_form_variables();
        }else{
            display_error(_("This item cannot be deleted because atleast one item should be present in the order."));
        }
    } else {
        display_error(_("This item cannot be deleted because some of it has already been received."));
    }
    line_start_focus();
}

// ---------------------------------------------------------------------------------------------------
function handle_close_so()
{
    global $path_to_root;
    if ($_SESSION['PO']->sales_order != 0) {
        close_so($_SESSION['PO']->sales_order);
    } else {
        unset($_SESSION['PO']);
        meta_forward($path_to_root . '/index.php', 'application=manuf');
    }
    $closed_order = $_SESSION['PO']->sales_order;

    unset($_SESSION['PO']);
    meta_forward($_SERVER['PHP_SELF'], "ClosedID=$closed_order&Updated=1");
}

//01122019::Bug #143::Unable to cancel/delete a stuffing order
function handle_cancel_sto()
{
    global $path_to_root;

    // need to check that not already dispatched or invoiced by the supplier
    if (($_SESSION['PO']->order_no != 0) && $_SESSION['PO']->any_already_received() == 1) {
        display_error(_("This order cannot be cancelled because some of it has already been stuffed.") . "<br>" . _("The line item quantities may be modified to quantities more than already stuffed. prices cannot be altered for lines that have already been stuffed and quantities cannot be reduced below the quantity already stuffed."));
        return;
    }
    if ($_SESSION['PO']->order_no != 0) {
        delete_sto($_SESSION['PO']->order_no);
    } else {
        unset($_SESSION['PO']);
        meta_forward($path_to_root . '/index.php', 'application=manuf');
    }

    $_SESSION['PO']->clear_items();
    $_SESSION['PO'] = new service_order();

    display_notification(_("This stuffing order has been cancelled."));

//     hyperlink_params($path_to_root . "/manufacturing/inquiry/sales_orders_view.php?");
    echo "<br>";

    hyperlink_params($path_to_root . "/manufacturing/inquiry/sto_search.php?", _("Back"), "");
    exit();
}

// ---------------------------------------------------------------------------------------------------
//18112019::Bug #128-Add the ability to set zero price for stuffing order items while modifying a stuffing order.
function check_data()
{
    if(!get_post('stock_id_text', true)) {
        display_error( _("Item description cannot be empty."));
        set_focus('stock_id_edit');
        return false;
    }
    
    $dec = get_qty_dec($_POST['stock_id']);
    $min = 1 / pow(10, $dec);
    
//     if (!check_num('price', 1))
//     {
        
//         display_error(_("The price entered must be numeric and greater than zero."));
//         set_focus('price');
//         return false;
//     }
    if (!check_num('qty', 1))
    {
        
        display_error(_("The quantity entered must be numeric and greater than zero."));
        set_focus('qty');
        return false;
    }
    if (!check_num('pkg_qty', 1))
    {
        
        display_error(_("The package quantity entered must be numeric and greater than zero."));
        set_focus('pkg_qty');
        return false;
    }
 return true;
}

// ---------------------------------------------------------------------------------------------------
function handle_update_item()
{
    $allow_update = check_data();
    if ($allow_update==true) {

        $_SESSION['PO']->update_order_item($_POST['line_no'], input_num('qty'), input_num('price'), '', $_POST['item_description'], $_POST['comments'], input_num('unit_weight'), $_POST['service_stock_id'], input_num('pkg_qty'));
        unset_form_variables();
    }
    line_start_focus();
}

// ---------------------------------------------------------------------------------------------------

// ---------------------------------------------------------------------------------------------------
function can_commit()
{
    global $Refs;

    if (! get_post('supplier_id')) {
        display_error(_("There is no supplier selected."));
        set_focus('supplier_id');
        return false;
    }

    if (! is_date($_POST['OrderDate'])) {
        display_error(_("The entered order date is invalid."));
        set_focus('OrderDate');
        return false;
    }

    if (! $_SESSION['PO']->order_no) {
        if (! $Refs->is_valid(get_post('ref'))) {
            display_error(_("There is no reference entered for this stuffing order."));
            set_focus('ref');
            return false;
        }

        if (! is_new_reference(get_post('ref'), $_SESSION['PO']->trans_type)) {
            display_error(_("The entered reference is already in use."));
            set_focus('ref');
            return false;
        }
    }

    if ($_SESSION['PO']->trans_type == ST_SALESORDER_STUFFING && get_post('delivery_address') == '') {
        display_error(_("There is no delivery address specified."));
        set_focus('delivery_address');
        return false;
    }
    if (get_post('StkLocation') == '') {
        display_error(_("There is no location specified to move any items into."));
        set_focus('StkLocation');
        return false;
    }
    if ($_SESSION['PO']->order_has_items() == false) {
        display_error(_("The order cannot be placed because there are no lines entered on this order."));
        return false;
    }

    return true;
}

// ---------------------------------------------------------------------------------------------------
function handle_commit_order()
{
    
    $cart = &$_SESSION['PO'];

    if (can_commit()) {

        copy_to_cart();
        // order modification add to stuffing order
        if ($cart->order_no == 0  ) { 
           
            $order_no = add_sto($cart);
            
            unset($_SESSION['PO']);
            meta_forward($_SERVER['PHP_SELF'], "AddedID=$order_no");
        }else{
            $order_no = update_sto($cart);
            unset($_SESSION['PO']);
            meta_forward($_SERVER['PHP_SELF'], "AddedID=$order_no&Updated=1");
        }
    }
}
// ---------------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != - 1)
    handle_delete_item($id);
if (isset($_POST['update'])) {
    $Ajax->activate('items_table');
}
if (isset($_POST['Commit'])) {
    handle_commit_order();
}
if (isset($_POST['UpdateLine']))
    handle_update_item();

if (isset($_POST['CancelOrder'])) {
    handle_cancel_sto();
}

if (isset($_POST['close'])) {
    handle_close_so();
}

// if (isset($_GET['ConfirmCancelOrder'])) {
// handle_cancel_po();
// }

if (isset($_POST['CancelUpdate']))
    unset_form_variables();

if (isset($_POST['CancelUpdate']) || isset($_POST['UpdateLine'])) {
    line_start_focus();
}
// ---------------------------------------------------------------------------------------------------
start_form();
display_sto_header($_SESSION['PO']);
echo "<br>";

display_sto_items($_SESSION['PO']);

start_table(TABLESTYLE2);
start_row();
if ($_SESSION['PO']->Misc == "") {
    textarea_cells(_("T&C:"), 'Misc', "Terms of Freight: On the a/c of Suppliers \nAcceptance of items only after satisfactory testing: YES", 60, 6);
} else {
    textarea_cells(_("T&C:"), 'Misc', $_SESSION['PO']->Misc, 60, 6);
}

textarea_cells(_("Memo:"), 'Comments', $_SESSION['PO']->Comments, 60, 6);

end_row();

end_table();
echo "<br>";
div_start('controls', 'items_table');
$process_txt= _("Process Stuffing Order");
$update_txt = _("Update Stuffing Order");
$cancel_txt = _("Cancel Order");


 if ($_SESSION['PO']->order_has_items()) {
    if ($_SESSION['PO']->sales_order) {
        submit_center_first('Commit', $process_txt, '', 'default');
        submit_center_last('CancelOrder', $cancel_txt);
    }
} else {
    submit_center('CancelOrder', $cancel_txt, true, false, 'cancel');
}
// if ($_GET['NewStuffingOrder']) {
//     submit_center_first('Commit', $process_txt, '', 'default');
//     submit_center_last('CancelOrder', $cancel_txt);
// } else if ($_GET['ModifyStuffingNumber']) {
//     submit_center_first('Commit', $update_txt, '', 'default');
//     submit('clone', $clone_txt, true, '', true);
//     submit('close', $close_txt, true, '', true);
// } 
// else {
//     submit_center('CancelOrder', $cancel_txt, true, false, 'cancel');
// }
div_end();
// ---------------------------------------------------------------------------------------------------

end_form();
end_page();
?>
