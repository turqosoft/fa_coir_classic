<?php
/**********************************************************************
 Copyright (C) YIS.
 ***********************************************************************/
/*
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */
$path_to_root = "../..";

include_once ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/sales/includes/sales_ui.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");

include_once ($path_to_root . "/admin/db/workflow_db.inc");
include_once ($path_to_root . "/admin/db/attachments_db.inc");

include_once ($path_to_root . "/sales/includes/cart_class.inc");
include_once ($path_to_root . "/includes/ui/db_pager_view.inc");
include_once ($path_to_root . "/includes/ui/db_pager_view.inc");
include_once ($path_to_root . "/includes/ui/ui_msgs.inc");

include_once ($path_to_root . "/manufacturing/includes/db/sto_db.inc");

$page_security = 'SA_PURCHASEFORSALES';

set_page_security(@$_POST['order_view_mode'], array(
    'OutstandingOnly' => 'SA_SALESDELIVERY',
    'InvoiceTemplates' => 'SA_SALESINVOICE'
), array(
    'OutstandingOnly' => 'SA_SALESDELIVERY',
    'InvoiceTemplates' => 'SA_SALESINVOICE'
));

//If coming to this page for the first time reset all session variables
if (isset($_GET['type']))//Get variable will be available in the scope only for the first time
{
    unset($_SESSION['selected_orders']);
    unset($_SESSION['selected_so']);
}
if (get_post('CreateStuffingOrder')) {
    $error = 0;
    if (! isset($_SESSION['selected_orders']) || empty($_SESSION['selected_orders'])) {
        display_error(_("Select atleast one order to process."));
    } else if (isset($_SESSION['selected_orders']) && ! empty($_SESSION['selected_orders'])) { // Check if the selected orders are from same customer)
       
        $selected_orders = $_SESSION['selected_orders'];
        $debtor_no = '';
        foreach ($selected_orders as $val) {
            $order = get_sales_order_header($val, ST_SALESORDER);
            if ($debtor_no == '')
                $debtor_no = $order['debtor_no'];
                if ($debtor_no != $order['debtor_no']) {
                $error = 1;
                display_error(_("Select orders from the same customer."));
            }
        }
    }
    if(isset($_SESSION['selected_orders']) && $error == 0){
        
        meta_forward($path_to_root . "/manufacturing/stuffing_order_entry.php", "NewStuffingOrder=1");
    }
//     if ($error == 0) {
// //         meta_forward($path_to_root . "/manufacturing/create_custom_stuffingorder.php", "NewStuffingOrder=1");
//         meta_forward($path_to_root . "/manufacturing/stuffing_order_entry.php", "NewStuffingOrder=1");
//     }
}



if (get_post('type'))
    $trans_type = $_POST['type'];
    elseif (isset($_GET['type']) )
    $trans_type = ST_SALESORDER;
    
    if ($trans_type == ST_SALESORDER)
    {
        
        if (!isset($_POST['order_view_mode']))
        {
            $_POST['order_view_mode'] = false;
            $_SESSION['page_title'] = _($help_context = "Search All Sales Orders");
        }
    }
    
    
    if (!@$_GET['popup'])
    {
        $js = "";
        if ($use_popup_windows)
            $js .= get_js_open_window(900, 600);
            if ($use_date_picker)
                $js .= get_js_date_picker();
                page($_SESSION['page_title'], false, false, "", $js);
    }
    
    if (isset($_GET['selected_customer']))
    {
        $selected_customer = $_GET['selected_customer'];
    }
    elseif (isset($_POST['selected_customer']))
    {
        $selected_customer = $_POST['selected_customer'];
    }
    else
        $selected_customer = -1;
        
        //---------------------------------------------------------------------------------------------
        
        if (isset($_POST['SelectStockFromList']) && ($_POST['SelectStockFromList'] != "") &&
            ($_POST['SelectStockFromList'] != ALL_TEXT))
        {
            $selected_stock_item = $_POST['SelectStockFromList'];
        }
        else
        {
            unset($selected_stock_item);
        }

// ---------------------------------------------------------------------------------------------
// Query format functions
//
function view_link($dummy, $order_no)
{
    global $trans_type;
    return  get_customer_trans_view_str($trans_type, $order_no);
}
function wf_status($row)
{
    global $trans_type;
    return get_wf_status($trans_type, $row["order_no"]);
}


//----------------------------------------------------------------------------------------------------------------------
$show_dates = !in_array($_POST['order_view_mode'], array('OutstandingOnly', 'InvoiceTemplates', 'DeliveryTemplates'));
//---------------------------------------------------------------------------------------------
//	Order range form
//
if (get_post('_OrderNumber_changed') || get_post('_OrderReference_changed')) // enable/disable selection controls
{
    $disable = get_post('OrderNumber') !== '' || get_post('OrderReference') !== '';
    
    if ($show_dates) {
        $Ajax->addDisable(true, 'OrdersAfterDate', $disable);
        $Ajax->addDisable(true, 'OrdersToDate', $disable);
    }
    
    $Ajax->activate('orders_tbl');
}

// ---------------------------------------------------------------------------------------------

if (! @$_GET['popup'])
    start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'OrderNumber', '', null, '', true);
ref_cells(_("Ref"), 'OrderReference', '', null, '', true);
if ($show_dates) {
    // date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
    // YIS::17032015::Show less 6 months
    date_cells(_("from:"), 'OrdersAfterDate', '', null, - 180);
    date_cells(_("to:"), 'OrdersToDate', '', null, 1);
}
locations_list_cells(_("Location:"), 'StockLocation', null, true, true);

if ($show_dates) {
    end_row();
    end_table();

    start_table(TABLESTYLE_NOBORDER);
    start_row();
}
stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true, true);
// Comment::Rosh::Add::04012014
if (list_updated('SelectStockFromList'))
    $Ajax->activate('_page_body');

$item_result = get_item(get_post('SelectStockFromList'));
$category_description = $item_result['category_description'];
if ($category_description != '')
    label_cell("Category : " . $category_description);
// Addition ends here
end_row();
start_row();

text_cells(_("Project: "), 'dimension');
if (! @$_GET['popup'])
    customer_list_cells(_("Select a customer: "), 'customer_id', null, true, true);
if ($trans_type == ST_SALESQUOTE)
    check_cells(_("Show All:"), 'show_all');

submit_cells('SearchOrders', _("Search"), '', _('Select documents'), 'default');
hidden('order_view_mode', $_POST['order_view_mode']);
hidden('type', $trans_type);

end_row();
end_table(1);
                    
function project($row)
{
    //return $row["dimension_id"];
    $dimension_string = get_dimension_string($row["dimension_id"]);
    if ($dimension_string)
        return $dimension_string;
        else
            return "NIL";
}

//Find all the stuffing orders to which this sales order is included
function stuffing_orders($row)
{
    $result = get_stuffing_orders_for_so($row["order_no"]);
    while ($myrow = db_fetch($result)) {
        $so_ref .= $myrow['reference'] . ",";
    }
    return $so_ref;
    
}

//---------------------------------------------------
function stuffing_checkbox ($row)
{
    $name = "rec_" . $row["order_no"];
    $hidden = 'last[' . $row["order_no"] . ']';
    $value = $_SESSION['selected_so'][$row["order_no"]];
    //     error_log("Setting value of " . $row["order_no"] . " to " . $value);
    // save also in hidden field for testing during 'Approval'
    return checkbox(null, $name, $value, true, _('Select this Sales Order')) . hidden($hidden, $value, false);
}

function change_tpl_flag ($id)
{
    global $Ajax;
    $selected_value = check_value("rec_" . $id);
    
    if(isset($_SESSION['selected_orders']) && !empty($_SESSION['selected_orders'])) {
        $selected_orders = $_SESSION['selected_orders'];
    } else {
        $selected_orders = array();
    }
    
    //If the selected order is already in the array, no action required
    //If the deselected order is already in the array, remove it
    if (in_array($id, $selected_orders) && $selected_value == 0)
    {
        if (($key = array_search($id, $selected_orders)) !== false) {
            unset($selected_orders[$key]);
        }
    }
    //If the selected order is not in the array, add it
    if (!in_array($id, $selected_orders) && $selected_value == 1)
    {
        array_push($selected_orders, $id);
    }
    $_SESSION['selected_orders'] = $selected_orders;
    $_SESSION['selected_so'][$id] = $selected_value;
    //         error_log("Setting to session id : " . $id . " to value : " . $selected_value);
    return true;
}

$selected_line_id = find_submit('_rec_');
if ($selected_line_id != - 1)
{
    change_tpl_flag($selected_line_id);
    $Ajax->activate('_page_body');
}
//------------------------------------------------------------------------------------------------------------------


$order_view_mode = "OutstandingOnly";

// ---------------------------------------------------------------------------------------------
//---------------------------------------------------------------------------------------------
//	Orders inquiry table
//
$sql = get_sql_for_sales_orders_view($selected_customer, $trans_type, $_POST['OrderNumber'], $_POST['order_view_mode'], @$selected_stock_item, @$_POST['OrdersAfterDate'], @$_POST['OrdersToDate'], @$_POST['OrderReference'], $_POST['StockLocation'], $_POST['customer_id'], $_POST['dimension']);

if ($trans_type == ST_SALESORDER)
    $cols = array(
        _("Order #") => array(
            'fun' => 'view_link',
            'ord' => ''
        ),
        _("Ref") => array(
            'type' => 'sorder.reference',
            'ord' => ''
        ),
        _("Customer") => array(
            'type' => 'debtor.name',
            'ord' => ''
        ),
        _("Branch"),
        _("Cust Order Ref"),
        _("Order Date") => array(
            'type' => 'date',
            'ord' => ''
        ),
        _("Required By") => array(
            'type' => 'date',
            'ord' => ''
        ),
        _("Delivery To"),
        _("Project") => array(
            'fun' => 'project'
        ),
        _("Stuffing Orders") => array(
            'fun' => 'stuffing_orders'
        ),
        
        _("Order Total") => array(
            'type' => 'amount',
            'ord' => ''
        ),
        'Type' => 'skip',
        _("Currency") => array(
            'align' => 'center'
        )
        // _("Qty. Stuffed") =>array('fun'=>'stuffed')
    );
else
    $cols = array(
        _("Quote #") => array(
            'fun' => 'view_link',
            'ord' => ''
        ),
        _("Ref"),
        _("Customer"),
        _("Branch"),
        _("Cust Order Ref"),
        _("Quote Date") => 'date',
        _("Valid until") => array(
            'type' => 'date',
            'ord' => ''
        ),
        _("Delivery To"),
        'Delivery To' => 'skip',
        _("Quote Total") => array(
            'type' => 'amount',
            'ord' => ''
        ),
        'Type' => 'skip',
        _("Currency") => array(
            'align' => 'center'
        )
        // _("Qty. Stuffed") =>array('fun'=>'stuffed')
    );

if ($trans_type == ST_SALESORDER) {
    array_append($cols, array(
        _("Stuffing") => array(
            'align' => 'center',
            'insert' => true,
            'fun' => 'stuffing_checkbox'
        )
    ));
}
;

$table = & new_db_pager('orders_tbl', $sql, $cols);
// $table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "80%";

display_db_pager($table);
// submit_center('Update', _("Update"), true, '', null);

echo ("<br>");

start_table();
start_row();

submit_cells('CreateStuffingOrder', _("Create Stuffing Order"), '', _('Click to go to Stuffing Screen'));

end_row();

end_table();

if (! @$_GET['popup']) {
    end_form();
    end_page();
}
?>
