<?php
/**********************************************************************
 Copyright (C) YIS.
 ***********************************************************************/
/*
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */
$path_to_root = "../";

include_once ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/sales/includes/sales_ui.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");

include_once ($path_to_root . "/admin/db/workflow_db.inc");
include_once ($path_to_root . "/admin/db/attachments_db.inc");

include_once ($path_to_root . "/sales/includes/cart_class.inc");
include_once ($path_to_root . "/includes/ui/db_pager_view.inc");
include_once ($path_to_root . "/manufacturing/includes/db/custom_stuffing_order_db.inc");

$page_security = 'SA_PURCHASEFORSALES';

set_page_security(@$_POST['order_view_mode'], array(
    'OutstandingOnly' => 'SA_SALESDELIVERY',
    'InvoiceTemplates' => 'SA_SALESINVOICE'
), array(
    'OutstandingOnly' => 'SA_SALESDELIVERY',
    'InvoiceTemplates' => 'SA_SALESINVOICE'
));

// If coming to this page for the first time reset all session variables
if (isset($_GET['type'])) // Get variable will be available in the scope only for the first time
{
    unset($_SESSION['selected_stuffing']);
    unset($_SESSION['selected_stuffings']);
}
if (get_post('CreateInvoice')) {
    unset($_SESSION['PO']);
    $error = 0;
    if (! isset($_SESSION['selected_stuffing']) || empty($_SESSION['selected_stuffing'])) {
        display_error(_("Select atleast one order to process."));
    } else if (isset($_SESSION['selected_stuffing']) && ! empty($_SESSION['selected_stuffing'])) { // Check if the selected orders are from same customer)
        $selected_orders = $_SESSION['selected_stuffing'];
        $supplier = '';
        foreach ($selected_orders as $val) {
            $order = get_stuffing_order_no($val);
            $order = get_stuffing_order_header($order['order_no'], ST_SALESORDER_STUFFING);
            if ($supplier == '')
                $supplier = $order['supplier_id'];
            if ($supplier != $order['supplier_id']) {
                $error = 1;
                display_error(_("Select orders from the same supplier."));
            }
        }
    }
    if ($error == 0) {
        // meta_forward($path_to_root . "/manufacturing/create_stuffing_order_invoice.php", "NewInvoice=1");
        meta_forward($path_to_root . "/purchasing/po_entry_items.php", "StuffingInvoice=1");
    }
}

if (get_post('type'))
    $trans_type = $_POST['type'];
elseif (isset($_GET['type']) && $_GET['type'] == ST_SALESORDER_STUFFING)
    $trans_type = ST_SALESORDER_STUFFING;

if ($trans_type == ST_SALESORDER_STUFFING) {
    if (isset($_GET['type']) && $_GET['type'] == ST_SALESORDER_STUFFING)
        $trans_type = ST_SALESORDER_STUFFING;
    $_SESSION['page_title'] = _($help_context = "Search Stuffing Order for Invoice");
}

if (! @$_GET['popup']) {
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 600);
    if ($use_date_picker)
        $js .= get_js_date_picker();
    page($_SESSION['page_title'], false, false, "", $js);
}

$selected_customer = - 1;

// ---------------------------------------------------------------------------------------------

if (isset($_POST['SelectStockFromList']) && ($_POST['SelectStockFromList'] != "") && ($_POST['SelectStockFromList'] != ALL_TEXT)) {
    $selected_stock_item = $_POST['SelectStockFromList'];
} else {
    unset($selected_stock_item);
}

// ---------------------------------------------------------------------------------------------
// Query format functions
//
function view_link($row)
{
    return get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $row['order_no']);
}

function stuffing_reference($row)
{
    return $row['reference'];
}

function stuffing_date($row)
{
    return $row['tran_date'];
}

function supp($row)
{
    $supplier_id = $row['supplier_id'];

    return get_supplier_name($supplier_id);
}

function prt_link($row)
{
    global $trans_type;

    return print_document_link($row['order_no'], _("Print"), true, ST_SALESORDER_STUFFING, ICON_PRINT);
}

function item_code($row)
{
    return $row["stk_code"];
}

function item_name($row)
{
    return $row["description"];
}

function ord_qty($row)
{
    return $row["quantity"] * $row["package_quantity"];
}

function stuffed_qty($row)
{
    return $row["quantity_stuffed"] * $row["package_quantity_stuffed"];
}


function service()
{
    $service_item_code = get_company_pref('default_stuffing_item');
    $stock_item = get_item($service_item_code);
    $service_item_description = $stock_item["description"];
    if (strlen($service_item_code) > 0) {
        $service_item = "(" . $service_item_code . ")" . $service_item_description;
        return $service_item;
    } else {
        return 'NIL';
    }
}

function invoice($row)
{
    return $row['invoice_id'];
}

// ---------------------------------------------------------------------------------------------

if (! @$_GET['popup'])
    start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("Order#:"), 'OrderNumber', '', null, '', true);
ref_cells(_("Order Ref"), 'OrderReference', '', null, '', true);

date_cells(_("Stuffing from:"), 'StuffingAfterDate', '', null, - 180);
date_cells(_("to:"), 'StuffingToDate', '', null, 1);

supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true, true);

$item_result = get_item(get_post('SelectStockFromList'));
$category_description = $item_result['category_description'];
if ($category_description != '')
    label_cell("Category : " . $category_description);

submit_cells('SearchStuffing', _("Search"), '', _('Select documents'), 'default');
hidden('type', $trans_type);

end_row();
end_table(1);

function rec_checkbox($row)
{
    if ($row["quantity_stuffed"] - $row["quantity_inv"] > 0) {
        $name = "rec_" . $row["id"];
        $hidden = 'last[' . $row["id"] . ']';
        $value = $_SESSION['selected_stuffings'][$row["id"]];
        return checkbox(null, $name, $value, true, _('Select this Stuffing Order')) . hidden($hidden, $value, false);
    } else {
        return '';
    }
}

//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag($id)
{
    global $Ajax;
    $selected_value = check_value("rec_" . $id);

    if (isset($_SESSION['selected_stuffing']) && ! empty($_SESSION['selected_stuffing'])) {
        $selected_orders = $_SESSION['selected_stuffing'];
    } else {
        $selected_orders = array();
    }

    // If the selected order is already in the array, no action required
    // If the deselected order is already in the array, remove it
    if (in_array($id, $selected_orders) && $selected_value == 0) {
        if (($key = array_search($id, $selected_orders)) !== false) {
            unset($selected_orders[$key]);
        }
    }
    // If the selected order is not in the array, add it
    if (! in_array($id, $selected_orders) && $selected_value == 1) {
        array_push($selected_orders, $id);
    }
    $_SESSION['selected_stuffing'] = $selected_orders;
    $_SESSION['selected_stuffings'][$id] = $selected_value;
    return true;
}

$selected_line_id = find_submit('_rec_');
if ($selected_line_id != - 1) {
    change_tpl_flag($selected_line_id);
    $Ajax->activate('_page_body');
}

$order_view_mode = "OutstandingOnly";

// ---------------------------------------------------------------------------------------------
// Stuffing inquiry table
//
$sql = get_sql_for_stuffing_order_invoice();

$cols = array(
    _("Stuffing #") => array(
        'fun' => 'view_link',
        'ord' => ''
    ),
    _("Stuffing Reference") => array(
        'fun' => 'stuffing_reference'
    ),
    _("Date") => array(
        'fun' => 'stuffing_date',
        'type' => 'date',
        'ord' => ''
    ),
    _("Supplier") => array(
        'fun' => 'supp'
    ),
    _("Item Code") => array(
        'fun' => 'item_code'
    ),
    _("Item Name") => array(
        'fun' => 'item_name',
        'ord' => ''
    ),
    _("Order Qty.") => array(
        'fun' => 'ord_qty',
        'ord' => ''
    ),
    _("Stuffed Qty.") => array(
        'fun' => 'stuffed_qty',
        'ord' => ''
    ),
    _("Service") => array(
        'insert' => true,
        'fun' => 'service'
    ),
    _("Invoice#") => array(
        'fun' => 'invoice'
    ),
    array(
        'insert' => true,
        'fun' => 'prt_link'
    ),
    _("Select") => array(
        'align' => 'center',
        'insert' => true,
        'fun' => 'rec_checkbox'
    )
);

// array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));

$table = & new_db_pager('orders_tbl', $sql, $cols);
// $table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "80%";

display_db_pager($table);
echo ("<br>");
start_table();
start_row();

submit_cells('CreateInvoice', _("Create Invoice"), '', _('Click to go to Invoicing Screen'));

end_row();

if (! @$_GET['popup']) {
    end_form();
    end_page();
}
?>
