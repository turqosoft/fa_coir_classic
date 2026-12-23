<?php
/**********************************************************************
 * New:25052018::Ticket#737: Packing management
 ***********************************************************************/
$page_security = 'SA_PACKORDERENTRY';
$path_to_root = "..";

include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/includes/db_pager.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/reporting/includes/reporting.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

//New
include_once($path_to_root . "/manufacturing/includes/db/pack_db.inc");
include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");
include_once($path_to_root . "/includes/db/comments_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Batch Packing Order Entry"), false, false, "", $js);

simple_page_mode(true);
check_db_has_manufacturable_items(_("There are no manufacturable items defined in the system."));
check_db_has_locations(("There are no inventory locations defined in the system."));
//--------------------------------------------------------------------------------------------------
start_form();

if (isset($_GET['SalesOrder']))
{
    $sales_order = $_GET['SalesOrder'];
    $_POST['po_number'] = $_GET['SalesOrder'];
}

//-----------------------------------------------------------------------------------------------
if (isset($_GET['AddedID']))
{
    $id = $_GET['AddedID'];
    $stype = ST_PACKING;
    display_notification_centered(_("Packing order " . $id ." has been added."));
    display_note(get_packing_trans_view_str($stype, $id, _("View Packing Order")), 0, 1);
    submenu_print(_("&Print Packing Order"), ST_PACKING, $id, 'prtopt');
    safe_exit();
}
//---------------------------------------------------------------------------------------

function safe_exit()
{
    global $path_to_root;

    //hyperlink_no_params("", _("Enter a new work order"));
    hyperlink_no_params("inquiry/packorder_search.php", _("Select an existing packing order"));

    display_footer_exit();
}

//---------------------------------------------------------------------------------------
function can_process()
{
    $greater_than_zero = false;
    $invalid_quantity = false;
    //Check if atleast one item has order quantity greater than 0 for creating a pack order
    $sql = get_sql_for_sales_order_details($_POST['po_number'] , ST_SALESORDER);
    $result = db_query($sql, "Could not query sales order details");
    //Iterate through the sales order items
    while ($myrow = db_fetch($result))
    {
        //Check for any if the quantity to create pack order is greater than zero.
        if ($myrow["package_quantity"] > 0)
        {
            if ($_POST['pkg_qty_' . $myrow["id"]] > 0)
            {
                $greater_than_zero = true;
            }
        } else {
            if ($_POST['qty_' . $myrow["id"]] > 0)
            {
                $greater_than_zero = true;
            }
        }
    }
    if (!$greater_than_zero)
    {
        display_error( _("Please enter order quantity greater than zero for atleast one Sales Order Item to create a packing order."));
        return false;
    }
    
    /*
     * Check for quantity
     */
    $sql = get_sql_for_sales_order_details($_POST['po_number'] , ST_SALESORDER);
    $result = db_query($sql, "Could not query sales order details");
    //Iterate through the sales order items
    while ($myrow = db_fetch($result))
    {
        $on_order = get_quantity_on_pack_order($_POST['po_number'], $myrow["stk_code"]);
        if ($myrow["package_quantity"] > 0)
        {
            if ($on_order["pkg_qty"] + $_POST['pkg_qty_' . $myrow["id"]] > $myrow["package_quantity"])
            {
                $invalid_quantity = true;
                set_focus('pkg_qty_' . $myrow["id"]);
            }
        } else {
            if ($on_order["qty"] + $_POST['qty_' . $myrow["id"]] > $myrow["quantity"])
            {
                $invalid_quantity = true;
                set_focus('qty_' . $myrow["id"]);
            }
        }
    }
    if ($invalid_quantity)
    {
        display_error( _("Please enter valid quantity."));
        return false;
    }
    
    
    if (!is_date($_POST['date_']))
    {
        display_error( _("The date entered is in an invalid format."));
        set_focus('date_');
        return false;
    }
    elseif (!is_date_in_fiscalyear($_POST['date_']))
    {
        display_error(_("The entered date is not in fiscal year."));
        set_focus('date_');
        return false;
    }
        if (!is_date($_POST['RequDate']))
        {
            set_focus('RequDate');
            display_error( _("The date entered is in an invalid format."));
            return false;
        }  
        elseif (!is_date_in_fiscalyear($_POST['RequDate']))
        {
        	display_error(_("The entered date is not in fiscal year."));
        	return false;
        }
    
    return true;
}

//-------------------------------------------------------------------------------------
if (isset($_POST['ADD_ITEM']) && can_process())
//if (isset($_POST['ADD_ITEM']))
{
    $id = add_pack_order($_POST['po_number'], $_POST['dimension_id'], $_POST['StockLocation'],
            $_POST['date_'], $_POST['RequDate']);
    $sql = get_sql_for_sales_order_details($_POST['po_number'] , ST_SALESORDER);
    
    $result = db_query($sql, "Could not query sales order details");
    //Iterate through the sales order items
    while ($myrow = db_fetch($result))
    {
        //Check for any if the quantity to create packing order is greater than zero.
        if ($_POST['qty_' . $myrow["id"]] > 0)
        {
            add_pack_order_details($id, $myrow["stk_code"], $myrow['description'], 
                    $_POST['qty_' . $myrow["id"]], $myrow["units"], 
                    $_POST['pkg_qty_' . $myrow["id"]], $myrow["packages"]);
        }
    }
    //New code ends here
    meta_forward($_SERVER['PHP_SELF'], "AddedID=$id&type=".ST_PACKING);
}


global $selected_id;

function itemcode($result)
{
    return $result["stk_code"];
}
function description($result)
{
    return $result["description"];
}
function category($result)
{
    return $result["category_description"];
}
function qty($result)
{
    return $result["quantity"];
}
function unit($result)
{
    return $result["units"];
}
function pkg_qty($result)
{
    return $result["package_quantity"];
}
function pkg_unit($result)
{
    return $result["packages"];
}
function line_total($result)
{
    if ($result["package_quantity"] > 0)
        return $result["quantity"] * $result["package_quantity"];
    else 
        return $result["quantity"];
}
function on_wo($result)
{
    $result = get_wo_details_for_sales_order($_POST['po_number'], $result["stk_code"]);
    $row = db_fetch($result);
    return $row["wo_quantity"];
}

function display_order_header()
{
    display_heading(_("Order Information"));
    
    $sales_order_header = get_sales_order_header($_POST['po_number'], ST_SALESORDER);
    start_table(TABLESTYLE, "width=95%");
    //label_row(_("Customer Name"), $_SESSION['po_wo']->customer_name, "class='tableheader2'", "colspan=8");
    start_row();
    label_cells(_("Order#"), $_POST['po_number'], "class='tableheader2'");
    label_cells(_("Reference"), $sales_order_header['reference'], "class='tableheader2'");
    //label_cells(_("Customer Name"), $_SESSION['po_wo']->customer_name, "class='tableheader2'");
    end_row();
    start_row();
    label_cells(_("Ordered On"), sql2date($sales_order_header['ord_date']), "class='tableheader2'");
    label_cells(_("Requested Delivery"), sql2date($sales_order_header['delivery_date']), "class='tableheader2'");
    label_cells(_("Deliver From Location"), $sales_order_header['location_name'], "class='tableheader2'");
    $dimension_string = get_dimension_string($sales_order_header['dimension_id']);
    if (!$dimension_string)
        $dimension_string = "NIL";
        label_cells(_("Project"), $dimension_string, "class='tableheader2'");

    end_row();
    $comments_result = get_comments(ST_SALESORDER, $_POST['po_number']);
    while ($comments_row = db_fetch($comments_result))
    {
        $comments .= $comments_row['memo_'];
    }
    label_row(_("Comments"), $comments, "class='tableheader2'", "colspan=8");
    end_table();
}

function get_on_wo($stock_code)
{
    $qty_on_wo = get_wo_quantity_for_sales_order($_POST['po_number'], $stock_code);
    return $qty_on_wo;
}


hidden('po_number');
//-----------------------------------------------------------------------------------------------
display_order_header();
echo "<br>";
display_heading(_("Sales Order Items"));

$sql = get_sql_for_sales_order_details($_POST['po_number'] , ST_SALESORDER);
$result = db_query($sql, "Could not query sales order details");

div_start('code_table');
start_table(TABLESTYLE, "width=60%");

$th = array(_("Item Code"), _("Item"), _("Category"), _("Quantity"), _("Unit"), _("On Order"), _("This Order"), _("Pkg Qty"), _("Package"), _("On Order"), _("This Order"));

table_header($th);

$k = $j = 0; //row colour counter

while ($myrow = db_fetch($result))
{
    alt_table_row_color($k);
    
    label_cell($myrow["stk_code"]);
    
    //$item_info = get_item($myrow["stk_code"]);
    $on_order = get_quantity_on_pack_order($_POST['po_number'], $myrow["stk_code"]);
    
    label_cell($myrow['description']);
    label_cell($myrow['category_description']);
    
    qty_cell($myrow["quantity"], $dec);
    label_cell($myrow["units"]);
    //qty_cell($myrow["quantity"], $dec);//On order
    qty_cell($on_order["qty"], $dec);//On order
    
    if ($myrow["package_quantity"] > 0)
    {
        $_POST['qty_' . $myrow["id"]] = $myrow["quantity"];
        qty_cell($myrow["quantity"], $dec);
        hidden('qty_' . $myrow["id"]);
        $_POST['pkg_qty_' . $myrow["id"]] = $myrow["package_quantity"] - $on_order["pkg_qty"];
    } else {
        $_POST['qty_' . $myrow["id"]] = $myrow["quantity"] - $on_order["qty"];
        qty_cells(null, 'qty_' . $myrow["id"],number_format2(0, $dec),"align=right", null, $dec);
        $_POST['pkg_qty_' . $myrow["id"]] = 0;
    }
    
    qty_cell($myrow["package_quantity"], $dec);
    label_cell($myrow["packages"]);
    //qty_cell($myrow["package_quantity"], $dec);//On order
    qty_cell($on_order["pkg_qty"], $dec);//On order
    
    if ($myrow["package_quantity"] > 0 && $myrow["package_quantity"] - $on_order["pkg_qty"] > 0)
        qty_cells(null, 'pkg_qty_' . $myrow["id"],number_format2(0, $dec),"align=right", null, $dec);
    else 
        qty_cell(0, $dec);
}
end_table();
div_end();

hidden('selected_id', $selected_id);

//-------------------------------------------------------------------------------------
if (get_post('_type_update'))
{
    $Ajax->activate('_page_body');
}
//-------------------------------------------------------------------------------------

start_table(TABLESTYLE2);
echo "<br>";
$dim = get_company_pref('use_dimension');
if ($dim > 0)
    dimensions_list_row(_("Project").":", 'dimension_id',
            null, true, ' ', false, 1, false);
else
    hidden('dimension_id', 0);

    date_row(_("Date") . ":", 'date_', '', true);
    
    date_row(_("Date Required By") . ":", 'RequDate', '', null, $SysPrefs->default_wo_required_by());
    locations_list_row(_("Destination Location:"), 'StockLocation', null);
    textarea_row(_("Memo:"), 'memo_', null, 40, 5);

end_table();
echo "<br>";
submit_center('ADD_ITEM', _("Add Packing Order"), true, '', 'default');

end_form();

//------------------------------------------------------------------------------------------------

end_page();

?>