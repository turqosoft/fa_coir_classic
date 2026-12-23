<?php
/**********************************************************************
 * New:01062018::Ticket#737: Packing management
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

include_once($path_to_root . "/manufacturing/includes/pack_order_issue_ui.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Packing"), false, false, "", $js);

simple_page_mode(true);
//--------------------------------------------------------------------------------------------------
start_form();

if (isset($_GET['PackOrder']))
{
    $pack_order = $_GET['PackOrder'];
    $_POST['pk_order_id'] = $_GET['PackOrder'];
}

//-----------------------------------------------------------------------------------------------
if (isset($_GET['AddedID']))
{
    $id = $_GET['AddedID'];
    $stype = ST_PACKING;
    display_notification_centered(_("Packing Order# " . $id ." has been updated."));
    display_note(get_packing_trans_view_str($stype, $id, _("View Packing Order.")), 0, 1);
    //submenu_print(_("&Print Packing Order"), ST_PACKING, $id, 'prtopt');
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
    $pack_order_details = get_pack_order_details($_POST['pk_order_id']);
    while ($myrow = db_fetch($pack_order_details))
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
        display_error( _("Please enter order quantity greater than zero for atleast one packing order item."));
        return false;
    }
    
    /*
     * Check for quantity
     */
    $pack_order_details = get_pack_order_details($_POST['pk_order_id']);
    while ($myrow = db_fetch($pack_order_details))
    {
        if ($myrow["package_quantity"] > 0)
        {
            if ($myrow["pkd_package_quantity"] + $_POST['pkg_qty_' . $myrow["id"]] > $myrow["package_quantity"])
            {
                $invalid_quantity = true;
                set_focus('pkg_qty_' . $myrow["id"]);
            }
        } else {
            if ($myrow["pkd_quantity"] + $_POST['qty_' . $myrow["id"]] > $myrow["quantity"])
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
    
    if (!is_date($_POST['PackingDate']))
    {
        display_error( _("The date entered is in an invalid format."));
        set_focus('PackingDate');
        return false;
    }
    elseif (!is_date_in_fiscalyear($_POST['PackingDate']))
    {
        display_error(_("The entered date is not in fiscal year."));
        set_focus('PackingDate');
        return false;
    }
    return true;
}

//-------------------------------------------------------------------------------------
if (isset($_POST['ADD_ITEM']) && can_process())
{
    begin_transaction();
    $pack_order_details = get_pack_order_details($_POST['pk_order_id']);
    while ($myrow = db_fetch($pack_order_details))
    {
        if ($myrow["package_quantity"] > 0)
        {
            if ($_POST['pkg_qty_' . $myrow["id"]] > 0)
            {
                $id = add_packing($myrow["id"], $_POST['PackingDate'], $myrow["stock_id"], $myrow["description"], 
                        $_POST['qty_' . $myrow["id"]], $myrow["units"],
                        $_POST['pkg_qty_' . $myrow["id"]], $myrow["packages"]);
                update_pack_order_details_qty($myrow["id"], $_POST['qty_' . $myrow["id"]], $_POST['pkg_qty_' . $myrow["id"]]);
            }
        } else {
            if ($_POST['qty_' . $myrow["id"]] > 0)
            {
                $id = add_packing($myrow["id"], $_POST['PackingDate'], $myrow["stock_id"], $myrow["description"],
                        $_POST['qty_' . $myrow["id"]], $myrow["units"]);
                update_pack_order_details_qty($myrow["id"], $_POST['qty_' . $myrow["id"]]);
            }
        }
    }
    
    //Close the packing order if all items have been packed
    close_pack_order($_POST['pk_order_id']);
    
    commit_transaction();
    //meta_forward($_SERVER['PHP_SELF'], "AddedID=$id&type=".ST_PACKING);
    meta_forward($_SERVER['PHP_SELF'], "AddedID=".$_POST['pk_order_id']."&type=".ST_PACKING);
}


global $selected_id;


function display_order_header()
{
    display_heading(_("Packing Order Information"));
    $pk_order_info = get_pack_order($_POST['pk_order_id']);
    
    start_outer_table(TABLESTYLE2, "width=70%"); // outer table
    table_section(1);
    label_row(_("For Sales Order"), get_trans_view_str(ST_SALESORDER, $pk_order_info['sales_order_no']));
    label_row(_("Reference"), $pk_order_info['reference']);
    label_row(_("Project"), $pk_order_info['dimension_id']);
    
    
    table_section(2, "33%");
    label_row(_("Packing Order"), get_trans_view_str(ST_PACKING, $_POST['pk_order_id']));
    label_row(_("Packing Order Date"), sql2date($pk_order_info['pk_order_date']));
    label_row(_("Due Date"), sql2date($pk_order_info['pk_due_date']));
    
    table_section(3, "33%");
    date_row(_("Packing Date:"), 'PackingDate', '', true);
    label_row(_("Location"), $pk_order_info['location_name']);
    
    end_outer_table(1); // outer table
    
    $comments_result = get_comments(ST_PACKING, $_POST['pk_order_id']);
    while ($comment_myrow = db_fetch($comments_result))
    {
        $comments .= $comment_myrow['memo_'];
    }
    
    if ($comments != "")
    {
        start_outer_table(TABLESTYLE2, "width=70%");
        table_section(1);
        label_row(_("Memo"), $comments);
        end_outer_table(1);
    }
}

hidden('pk_order_id');
//-----------------------------------------------------------------------------------------------
display_order_header();
echo "<br>";
display_heading(_("Packing Items"));

$pack_order_details = get_pack_order_details($_POST['pk_order_id']);

div_start('code_table');
start_table(TABLESTYLE, "width=60%");

$th = array(_("Item Code"), _("Item"), _("Category"), _("Quantity"), _("Unit"), 
        _("Packed"), _("This Pack"), _("Pkg Qty"), _("Package"), _("Packed"), _("This Pack"));

table_header($th);

$k = $j = 0; //row colour counter

while ($myrow = db_fetch($pack_order_details))
{
    alt_table_row_color($k);
    
    label_cell($myrow["stock_id"]);
    
    $item_info = get_item($myrow["stock_id"]);
    
    label_cell($myrow['description']);
    label_cell($item_info['category_description']);
    
    qty_cell($myrow["quantity"], $dec);
    label_cell($myrow["units"]);
    qty_cell($myrow["pkd_quantity"], $dec);//Packed Quantity
    
    if ($myrow["package_quantity"] > 0)
    {
        $_POST['qty_' . $myrow["id"]] = $myrow["quantity"];
        qty_cell($myrow["quantity"], $dec);
        hidden('qty_' . $myrow["id"]);
        $_POST['pkg_qty_' . $myrow["id"]] = $myrow["package_quantity"] - $myrow["pkd_package_quantity"];
    } else {
        $_POST['qty_' . $myrow["id"]] = $myrow["quantity"] - $myrow["pkd_quantity"];
        qty_cells(null, 'qty_' . $myrow["id"],number_format2(0, $dec),"align=right", null, $dec);
        $_POST['pkg_qty_' . $myrow["id"]] = 0;
    }
    
    qty_cell($myrow["package_quantity"], $dec);
    label_cell($myrow["packages"]);
    qty_cell($myrow["pkd_package_quantity"], $dec);//Packed package quantity
    
    if ($myrow["package_quantity"] > 0 && $myrow["package_quantity"] - $myrow["pkd_package_quantity"] > 0)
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

echo "<br>";
submit_center('ADD_ITEM', _("Add Packing"), true, '', 'default');

end_form();

display_pk_order_previous_issues($pack_order);

//------------------------------------------------------------------------------------------------

end_page();