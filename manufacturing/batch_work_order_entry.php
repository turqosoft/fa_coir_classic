<?php
/**********************************************************************
 YIS::Added::23022017
 10032017::Use Dimension Units to auto calculate quantity required and wastage option
 24032017::Ticket#209-Unable to create batch work order from sales order.
 07092017::Ticket#397: Associate Work Order with Sales Order
 20112017::Ticket#477: Ability to enter required quantity of work order in batch work order
 ***********************************************************************/
$page_security = 'SA_MANUFISSUE';
$path_to_root = "..";

include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/includes/db_pager.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Batch Work Order Entry"), false, false, "", $js);

simple_page_mode(true);
check_db_has_manufacturable_items(_("There are no manufacturable items defined in the system."));
check_db_has_locations(("There are no inventory locations defined in the system."));
//--------------------------------------------------------------------------------------------------
start_form();

if (isset($_GET['SalesOrder']))
{
    $sales_order = $_GET['SalesOrder'];
    $_POST['po_number'] = $_GET['SalesOrder'];
    if (isset($_SESSION['selected_po_detail_item']))
    {
        unset ($_SESSION['selected_po_detail_item']);
    }

    if (isset($_SESSION['po_wo']))
    {
        unset ($_SESSION['po_wo']);
    }
    $_SESSION['po_wo'] = new Cart(ST_SALESORDER, $_GET['SalesOrder']);
}

if (isset($_GET['trans_no']))
{
    $selected_id = $_GET['trans_no'];
}
elseif(isset($_POST['selected_id']))
{
    $selected_id = $_POST['selected_id'];
}

//-----------------------------------------------------------------------------------------------
if (isset($_GET['AddedID']))
{
    $id = $_GET['AddedID'];
    $stype = ST_WORKORDER;
    
    $work_order_ids = explode(",", $id);

    display_notification_centered(_("Work orders " . $id ." has been added."));

    foreach($work_order_ids as $value) //loop over values
    {
        display_note(get_trans_view_str($stype, $value, _("View Work Order - " . $value)), 0, 1);
    }
    

    if ($_GET['type'] != WO_ADVANCED)
    {
        include_once($path_to_root . "/reporting/includes/reporting.inc");

        foreach($work_order_ids as $value1) //loop over values
        {
            submenu_print(_("&Print Work Order " . $value1), ST_WORKORDER, $value1, 'prtopt');
            display_note(get_gl_view_str($stype, $id, _("View the GL Journal Entries for " . $value1)), 1);
        }
    }

    safe_exit();
}

//---------------------------------------------------------------------------------------

function safe_exit()
{
    global $path_to_root;

    //hyperlink_no_params("", _("Enter a new work order"));
    hyperlink_no_params("search_work_orders.php", _("Select an existing work order"));

    display_footer_exit();
}

//---------------------------------------------------------------------------------------
function can_process()
{
    $greater_than_zero = false;
    //Check if atleast one item has order quantity greater than 0 for creating a work order
    $sql = get_sql_for_sales_order_details($_POST['po_number'] , ST_SALESORDER);
    $result = db_query($sql, "Could not query sales order details");
    //Iterate through the sales order items
    while ($myrow = db_fetch($result))
    {
        //Check for any if the quantity to create work order is greater than zero.
        if ($_POST['qty_' . $myrow["id"]] > 0)
        {
            $greater_than_zero = true;
        }
    }
    if (!$greater_than_zero)
    {
        display_error( _("Please enter order quantity greater than zero for atleast one Sales Order Item to create a work order."));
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
    // only check bom and quantites if quick assembly
    if (!($_POST['type'] == WO_ADVANCED))
    {
        //Check this for each of the selected items
        $sql = get_sql_for_sales_order_details($_POST['po_number'] , ST_SALESORDER);
        $result = db_query($sql, "Could not query sales order details");
        //Iterate through the sales order items
        while ($myrow = db_fetch($result))
        {
            //Check for any if the quantity to create work order is greater than zero.
            if ($_POST['qty_' . $myrow["id"]] > 0)
            {
                if (!has_bom($myrow["stk_code"]))
                {
                    display_error(_("The selected item " . $myrow["stk_code"] . " to manufacture does not have a bom."));
                    set_focus("qty_" . $myrow["id"]);
                    return false;
                }
            }
        }
        if ($_POST['Labour'] == "")
        {
            $_POST['Labour'] = price_format(0);
        }
        if (!check_num('Labour', 0))
        {
            display_error( _("The labour cost entered is invalid or less than zero."));
            set_focus('Labour');
            return false;
        }
        if ($_POST['Costs'] == "")
        {
            $_POST['Costs'] = price_format(0);
        }
        if (!check_num('Costs', 0))
        {
            display_error( _("The cost entered is invalid or less than zero."));
            set_focus('Costs');
            return false;
        }
            
        if (!$SysPrefs->allow_negative_stock())
        {
            if ($_POST['type'] == WO_ASSEMBLY)
            {
                //Check this for each of the selected items
                $result = db_query($sql, "Could not query sales order details");
                //Iterate through the sales order items
                while ($myrow = db_fetch($result))
                {
                    //Check for any if the quantity to create work order is greater than zero.
                    if ($_POST['qty_' . $myrow["id"]] > 0)
                    {
                            // check bom if assembling
                        $result = get_bom($myrow["stk_code"]);
                            while ($bom_item = db_fetch($result)) {
                                if (has_stock_holding($bom_item["ResourceType"])) {
                                    $quantity = $bom_item["quantity"] * input_num('qty_' . $myrow["id"]);
                                    $qoh = get_qoh_on_date($bom_item["component"], $bom_item["loc_code"], $_POST['date_']);
                                    if (-$quantity + $qoh < 0)
                                    {
                                        display_error(_("The work order cannot be processed because there is an insufficient quantity for component:") .
                                                " " . $bom_item["component"] . " - " .  $bom_item["description"] . ".  " . _("Location:") . " " . $bom_item["location_name"]);
                                        set_focus('qty_' . $myrow["id"]);
                                        return false;
                                    }
                                }
                            }
                    }
                }
            }
            elseif ($_POST['type'] == WO_UNASSEMBLY)
            {
                //Check this for each of the selected items
                $result = db_query($sql, "Could not query sales order details");
                //Iterate through the sales order items
                while ($myrow = db_fetch($result))
                {
                    //Check for any if the quantity to create work order is greater than zero.
                    if ($_POST['qty_' . $myrow["id"]] > 0)
                    {
                        // if unassembling, check item to unassemble
                        $qoh = get_qoh_on_date($myrow["stk_code"], $myrow["loc_code"], $_POST['date_']);
                        if (-input_num('qty_' . $myrow["id"]) + $qoh < 0)
                        {
                            display_error(_("The selected item  " . $myrow["loc_code"]. " cannot be unassembled because there is insufficient stock."));
                            return false;
                        }
                    }
                }
            }
        }
    } else {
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
    }
    return true;
}

//-------------------------------------------------------------------------------------
//07092017::Ticket#397: Associate Work Order with Sales Order
if (isset($_POST['ADD_ITEM']) && can_process())
{
    //New Code
    //Get the sales order items
    $sql = get_sql_for_sales_order_details($_POST['po_number'] , ST_SALESORDER);
    $result = db_query($sql, "Could not query sales order details");
    //Iterate through the sales order items
    while ($myrow = db_fetch($result))
    {
        //Check for any if the quantity to create work order is greater than zero.
        if ($_POST['qty_' . $myrow["id"]] > 0)
        {
            if (strlen($work_order_ids) > 0)
                $work_order_ids .= ",";
            $current_ref = get_next_reference(ST_WORKORDER);
            $id = add_work_order($current_ref, $_POST['StockLocation'], $_POST['qty_' . $myrow["id"]],
                    $myrow["stk_code"],  $_POST['type'],  $_POST['dimension_id'], $_POST['date_'],
                                $_POST['RequDate'], $_POST['memo_'], input_num('Costs'), $_POST['cr_acc'], input_num('Labour'), $_POST['cr_lab_acc'], $_POST['po_number']);
                            new_doc_date($_POST['date_']);
            $work_order_ids .= $id;
            
        }
    }
    //New code ends here
    meta_forward($_SERVER['PHP_SELF'], "AddedID=$work_order_ids&type=".$_POST['type']."&date=".$_POST['date_']);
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
    start_table(TABLESTYLE, "width=95%");
    //label_row(_("Customer Name"), $_SESSION['po_wo']->customer_name, "class='tableheader2'", "colspan=8");
    start_row();
    label_cells(_("Order#"), $_SESSION['po_wo']->order_no, "class='tableheader2'");
    label_cells(_("Reference"), $_SESSION['po_wo']->reference, "class='tableheader2'");
    //label_cells(_("Customer Name"), $_SESSION['po_wo']->customer_name, "class='tableheader2'");
    end_row();
    start_row();
    label_cells(_("Ordered On"), $_SESSION['po_wo']->document_date, "class='tableheader2'");
    label_cells(_("Requested Delivery"), $_SESSION['po_wo']->due_date, "class='tableheader2'");
    label_cells(_("Deliver From Location"), $_SESSION['po_wo']->location_name, "class='tableheader2'");
    $dimension_string = get_dimension_string($_SESSION['po_wo']->dimension_id);
    if (!$dimension_string)
        $dimension_string = "NIL";
        label_cells(_("Project"), $dimension_string, "class='tableheader2'");

        end_row();
        label_row(_("Comments"), $_SESSION['po_wo']->Comments, "class='tableheader2'", "colspan=8");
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

$th = array(_("Item Code"), _("Item"), _("Category"), _("Quantity"), _("Unit"),_("Pkg Quantity"), _("Pkg Unit"), _("Line Total"), _("On Work Order"), _("This Work Order"));

table_header($th);

$k = $j = 0; //row colour counter

while ($myrow = db_fetch($result))
{
    alt_table_row_color($k);
    
    label_cell($myrow["stk_code"]);
    
    //$item_info = get_item($myrow["stk_code"]);
    
    label_cell($myrow['description']);
    label_cell($myrow['category_description']);
    
    qty_cell($myrow["quantity"], $dec);
    label_cell($myrow["units"]);
    
    qty_cell($myrow["package_quantity"], $dec);
    label_cell($myrow["packages"]);
    
    qty_cell($myrow["package_quantity"] > 0 ? $myrow["package_quantity"] * $myrow["quantity"] : $myrow["quantity"], $dec);
    
    $wo_quantity = get_on_wo($myrow["stk_code"]);
    qty_cell($wo_quantity, $dec);
    
    qty_cells(null, 'qty_' . $myrow["id"],number_format2(0, $dec),"align=right", null, $dec);
    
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
wo_types_list_row(_("Type:"), 'type', null);
$dim = get_company_pref('use_dimension');
if ($dim > 0)
    dimensions_list_row(_("Project").":", 'dimension_id',
            null, true, ' ', false, 1, false);
else
    hidden('dimension_id', 0);

    if (get_post('type') == WO_ADVANCED)
    {
        date_row(_("Date") . ":", 'date_', '', true);
        date_row(_("Date Required By") . ":", 'RequDate', '', null, $SysPrefs->default_wo_required_by());
    }
    else
    {
        date_row(_("Date") . ":", 'date_', '', true);
        hidden('RequDate', '');
    
        $sql = "SELECT DISTINCT account_code FROM ".TB_PREF."bank_accounts";
        $rs = db_query($sql,"could not get bank accounts");
        $r = db_fetch_row($rs);
        if (!isset($_POST['Labour']))
        {
            $_POST['Labour'] = price_format(0);
            $_POST['cr_lab_acc'] = $r[0];
        }
        amount_row($wo_cost_types[WO_LABOUR], 'Labour');
        gl_all_accounts_list_row(_("Credit Labour Account"), 'cr_lab_acc', null);
        if (!isset($_POST['Costs']))
        {
            $_POST['Costs'] = price_format(0);
            $_POST['cr_acc'] = $r[0];
        }
        amount_row($wo_cost_types[WO_OVERHEAD], 'Costs');
        gl_all_accounts_list_row(_("Credit Overhead Account"), 'cr_acc', null);
    
    }
    locations_list_row(_("Destination Location:"), 'StockLocation', null);
    textarea_row(_("Memo:"), 'memo_', null, 40, 5);

end_table();
echo "<br>";
submit_center('ADD_ITEM', _("Add Workorder"), true, '', 'default');

end_form();

//------------------------------------------------------------------------------------------------

end_page();

?>
