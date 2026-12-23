<?php
/**********************************************************************
 Copyright (C) FrontAccounting, LLC.
 Released under the terms of the GNU General Public License, GPL, 
 as published by the Free Software Foundation, either version 3 
 of the License, or (at your option) any later version.
 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
 See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
 ***********************************************************************/
/*
 * 12082019::Feature#2::Material Tracking - NEW
 *
 */
$page_security = 'SA_LOCATIONTRANSFER';
$path_to_root = "..";
include_once ($path_to_root . "/includes/ui/items_cart.inc");

include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/inventory/includes/stock_issued_materials_ui.inc");
include_once ($path_to_root . "/inventory/includes/inventory_db.inc");
include_once ($path_to_root . "/inventory/includes/db/issuing_materials_db.inc");

include_once ($path_to_root . "/admin/db/workflow_db.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();
page(_($help_context = "Move Materials"), false, false, "", $js);

// -----------------------------------------------------------------------------------------------

check_db_has_costable_items(_("There are no inventory items defined in the system (Purchased or manufactured items)."));

// -----------------------------------------------------------------------------------------------
if (isset($_GET['AddedID'])) {
    $trans_no = $_GET['AddedID'];
    $trans_type = ST_ISSUEMATERIAL;

    display_notification_centered(_("Issued Material  has been processed"));

    display_note(get_trans_view_str($trans_type, $trans_no, _("&View this Issued Materials")));

//     display_note((print_document_link($trans_no , _("Issued Material - Out Pass"),
//         true, $trans_type)));
    
    hyperlink_no_params($_SERVER['PHP_SELF'], _("Enter &Another Material Movements"));

    display_footer_exit();
}

// --------------------------------------------------------------------------------------------------
function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('items_table');
    set_focus('_stock_id_edit');
}

// if($_POST['supplier_id']){

// $Ajax->activate('ToStockLocation');
// }

// -----------------------------------------------------------------------------------------------
function handle_new_order()
{
    if (isset($_SESSION['issue_material'])) {
        $_SESSION['issue_material']->clear_items();
        unset($_SESSION['issue_material']);
    }

    $_SESSION['issue_material'] = new items_cart(ST_ISSUEMATERIAL);
    $_POST['AdjDate'] = new_doc_date();
    if (! is_date_in_fiscalyear($_POST['AdjDate']))
        $_POST['AdjDate'] = end_fiscalyear();
    $_SESSION['issue_material']->tran_date = $_POST['AdjDate'];
}

// -----------------------------------------------------------------------------------------------

if (isset($_POST['Process'])) {
    global $Refs;

    $tr = &$_SESSION['issue_material'];
    $input_error = 0;
    
    if (count($tr->line_items) == 0) {
        display_error(_("You must enter at least one non empty item line."));
        set_focus('stock_id');
        return false;
    }
    if (! $Refs->is_valid($_POST['ref'])) {
        display_error(_("You must enter a reference."));
        set_focus('ref');
        $input_error = 1;
    } elseif (! is_new_reference($_POST['ref'], ST_ISSUEMATERIAL)) {
        display_error(_("The entered reference is already in use."));
        set_focus('ref');
        $input_error = 1;
    } elseif (! is_date($_POST['AdjDate'])) {
        display_error(_("The entered transfer date is invalid."));
        set_focus('AdjDate');
        $input_error = 1;
    } elseif (! is_date_in_fiscalyear($_POST['AdjDate'])) {
        display_error(_("The entered date is not in fiscal year."));
        set_focus('AdjDate');
        $input_error = 1;
    } elseif ($_POST['supplier_id'] == null) {
        display_error(_("You must Select a Supplier."));
        set_focus('supplier_id');
        $input_error = 1;
    } elseif (!isset($_POST['supp_loc']) || $_POST['supp_loc'] == "0") {
        display_error(_("You must Add location for a Supplier."));
        set_focus('supplier_id');
        $input_error = 1;
    } else {
        $failed_item = $tr->check_qoh($_POST['FromStockLocation'], $_POST['AdjDate'], true);
        if ($failed_item >= 0) {
            $line = $tr->line_items[$failed_item];
            display_error(_("The quantity entered is greater than the available quantity for this item at the source location :") . " " . $line->stock_id . " - " . $line->item_description);
            echo "<br>";
            $_POST['Edit' . $failed_item] = 1; // enter edit mode
            $input_error = 1;
        }
    }

    if ($input_error == 1)
        unset($_POST['Process']);
}

// -------------------------------------------------------------------------------

if (isset($_POST['Process'])) {
    $trans_no = add_issue_materials($_SESSION['issue_material']->line_items, $_POST['FromStockLocation'], $_POST['supp_loc'], $_POST['AdjDate'], $_POST['supplier_id'], $_POST['ref'], $_POST['memo_']);

    new_doc_date($_POST['AdjDate']);
    $_SESSION['issue_material']->clear_items();
    unset($_SESSION['issue_material']);

    meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");
}

/* end of process credit note */

// --------------------------------------------------------------------------------------
function check_item_data()
{
    if (! check_num('qty', 0)) {
        display_error(_("The quantity entered must be a positive number."));
        set_focus('qty');
        return false;
    }
    return true;
}

// -----------------------------------------------------------------------------------------------
function handle_update_item()
{
    if ($_POST['UpdateItem'] != "" && check_item_data()) {
        $id = $_POST['LineNo'];
        if (! isset($_POST['std_cost']))
            $_POST['std_cost'] = $_SESSION['issue_material']->line_items[$id]->standard_cost;
        $_SESSION['issue_material']->update_cart_item($id, input_num('qty'), $_POST['std_cost'], 0, 0, 0, '', 0, $_POST['returnable']);
    }
    line_start_focus();
}

// -----------------------------------------------------------------------------------------------
function handle_delete_item($id)
{
    $_SESSION['issue_material']->remove_from_cart($id);
    line_start_focus();
}

// -----------------------------------------------------------------------------------------------
function handle_new_item()
{
    if (! check_item_data())
        return;
    if (! isset($_POST['std_cost']))
        $_POST['std_cost'] = 0;
    add_to_order($_SESSION['issue_material'], $_POST['stock_id'], input_num('qty'), $_POST['std_cost'], $_POST['returnable']);
    line_start_focus();
}

// -----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != - 1)
    handle_delete_item($id);

if (isset($_POST['AddItem']))
    handle_new_item();

if (isset($_POST['UpdateItem']))
    handle_update_item();

if (isset($_POST['CancelItemChanges'])) {
    line_start_focus();
}

// if($_POST['supplier_id']){
// $Ajax->activate('ToStockLocation');
// }

// -----------------------------------------------------------------------------------------------

if (isset($_GET['NewTracking']) || ! isset($_SESSION['issue_material'])) {
    handle_new_order();
}

// -----------------------------------------------------------------------------------------------
start_form();

display_order_header($_SESSION['issue_material']);

start_table(TABLESTYLE, "width=70%", 10);
start_row();
echo "<td>";
display_issue_items(_("Items"), $_SESSION['issue_material']);
issued_materials_options_controls();
echo "</td>";
end_row();
end_table(1);

submit_center_first('Update', _("Update"), '', null);
submit_center_last('Process', _("Process Material Movement"), '', 'default');

end_form();
end_page();

?>