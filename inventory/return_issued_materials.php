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
 * 12082019::Feature#2::Material Tracking
 * 18112019::Bug #128 - Material return saving each line item as different transaction with same reference but with different trans no.
 */
$page_security = 'SA_LOCATIONTRANSFER';
$path_to_root = "..";
include_once ($path_to_root . "/includes/ui/items_cart.inc");

include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/inventory/includes/return_stock_issued_materials_ui.inc");
include_once ($path_to_root . "/inventory/includes/inventory_db.inc");
include_once ($path_to_root . "/inventory/includes/db/return_issuing_materials_db.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();
page(_($help_context = "Return Issued Materials"), false, false, "", $js);

// -----------------------------------------------------------------------------------------------

check_db_has_costable_items(_("There are no inventory items defined in the system (Purchased or manufactured items)."));

if (isset($_GET['ISNumber']))
    $trans_id = $_GET['ISNumber'];
else 
    $trans_id = $_POST['trans_id'];

// -----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {

    $trans_no = $_GET['AddedID'];
    $trans_type = ST_ISSUEMATERIAL_RETURN;

    display_notification_centered(_("Return Of Issued Material  has been processed"));

    display_note((print_document_link($trans_no . "-" . $trans_type, _("Return Issued Material - In Pass"),
    true, $trans_type)));
    display_footer_exit();
}

// --------------------------------------------------------------------------------------------------
function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('items_table');
    set_focus('_stock_id_edit');
}
// --------------------------------------------------------------------------------------------------

if ($_POST['Process']) {

    global $Refs;
    $issued_items = get_return_issued_materials(ST_ISSUEMATERIAL, $_POST['trans_id']);
    $myrow = db_fetch($issued_items);
    $entered_qty = $_POST[$myrow["issue_id"] . 'return_qty'];
    $return_items = get_return_materials(ST_ISSUEMATERIAL_RETURN, $myrow['issue_id']);
    $myrow1 = db_fetch($return_items);
    $total_returened_qty = price_format($myrow1['returned_qty']) + $entered_qty;
    $input_error = 0;
    if (! $Refs->is_valid($_POST['ref'])) {
        display_error(_("You must enter a reference."));
        set_focus('ref');
        $input_error = 1;
    } elseif (! is_new_reference($_POST['ref'], ST_ISSUEMATERIAL_RETURN)) {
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
    } 
    elseif (date2sql($_POST['AdjDate']) < $myrow['tran_date']) {
        display_error(_("Return date should be greater than issued date."));
        set_focus('AdjDate');
        $input_error = 1;
    } elseif ($entered_qty > $myrow["qty"]) {
        display_error(_("The entered quantity should not be greater than issued quantity."));
        set_focus('return_qty');
        $input_error = 1;
    } elseif ($total_returened_qty > $myrow["qty"]) {
        display_error(_("The entered quantity should not be greater than Returned quantity."));
        set_focus('return_qty');
        $input_error = 1;
    }

    if ($input_error == 1)
        unset($_POST['Process']);
}

// -------------------------------------------------------------------------------
if ($_POST['Process']) {
    $issued_items = get_return_issued_materials(ST_ISSUEMATERIAL, $_POST['trans_id']);
    
    begin_transaction();
    $return_trans_no = get_next_trans_no(ST_ISSUEMATERIAL_RETURN);
    $reference = get_post('ref');
    
    while ($item = db_fetch($issued_items)) {
        $entered_qty = $_POST[$item["issue_id"] . 'return_qty'];
        if ($entered_qty > 0) {
            $trans_no = add_return_issue_materials($return_trans_no, $item['stock_id'], $item['qty'], $entered_qty, $_POST['loc_from'], $_POST['AdjDate'], $item['supplier_id'], get_post('ref'), $_POST['memo_'], $item['issue_id'], $_POST['ToStockLocation']);
        }
    }

    $Refs->save(ST_ISSUEMATERIAL_RETURN, $return_trans_no, $reference);
    add_audit_trail(ST_ISSUEMATERIAL_RETURN, $return_trans_no, $_POST['AdjDate']);
    
    commit_transaction();
    new_doc_date($_POST['AdjDate']);
    meta_forward($_SERVER['PHP_SELF'], "AddedID=$return_trans_no");
}

/* end of process credit note */

// --------------------------------------------------------------------------------------
function check_item_data()
{
    if (! check_num('return_qty', 0)) {
        display_error(_("The quantity entered must be a positive number."));
        set_focus('return_qty');
        return false;
    }
    return true;
}

// -----------------------------------------------------------------------------------------------

if (isset($_POST['CancelItemChanges'])) {
    line_start_focus();
}

// -----------------------------------------------------------------------------------------------
start_form();
if ($trans_id != null) {
    hidden('trans_id', $trans_id);
}

//display_order_header($_GET['ISNumber']);//
display_order_header($trans_id);
start_table(TABLESTYLE, "width=70%", 10);
start_row();
echo "<td>";

display_return_items(_("Items"), $_GET['ISNumber']);
return_materials_options_controls();
echo "</td>";
end_row();
end_table(1);

submit_center_first('Update', _("Update"), '', null);
submit_center_last('Process', _("Process Return"), '', 'default');

end_form();
end_page();

?>
