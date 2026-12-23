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
 * 06092019::Feature#100::Inventory Transfer
 *
 */
$page_security = 'SA_LOCATIONTRANSFER';
$path_to_root = "..";
include_once ($path_to_root . "/includes/ui/items_cart.inc");

include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/inventory/includes/receive_stock_location_transfer_ui.inc");
include_once ($path_to_root . "/inventory/includes/inventory_db.inc");
//include_once ($path_to_root . "/inventory/includes/db/receive_loc_transfer_db.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();
page(_($help_context = "Receive Location Transfered Items"), false, false, "", $js);

// -----------------------------------------------------------------------------------------------

check_db_has_costable_items(_("There are no inventory items defined in the system (Purchased or manufactured items)."));

if(isset($_GET['ISNumber']))
    $trans_id = $_GET['ISNumber'];
else
    $trans_id = $_POST['trans_id'];
    

// -----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {

    $trans_no = $_GET['AddedID'];
    $trans_type = ST_LOCTRANSFER;

    display_notification_centered(_("Receive Transfered Items  has been processed"));

    display_note((print_document_link($trans_no . "-" . $trans_type, _("Receive Transfered Items - In Pass"),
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
    $transfer_items = get_receive_location_transfer(ST_LOCSEND, $_POST['trans_id']);
    $myrow = db_fetch($transfer_items);
    $entered_qty = $_POST[$myrow["id"] . 'receive_qty'];
    $receive_items = get_received_loc(ST_LOCTRANSFER,  $myrow['id']);
    $myrow1 = db_fetch($receive_items);
    $total_receive_qty = price_format($myrow1['received_qty']) + $entered_qty;
    $input_error = 0;
    
    
    if (! $Refs->is_valid($_POST['ref'])) {
        display_error(_("You must enter a reference."));
        set_focus('ref');
        $input_error = 1;
    } elseif (! is_new_reference($_POST['ref'], ST_LOCTRANSFER)) {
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
        display_error(_("Receive date should be greater than transfered date."));
        set_focus('AdjDate');
        $input_error = 1;
    } 
    
    $transfer_items = get_receive_location_transfer_details(ST_LOCSEND, $_POST['trans_id']);
    while ($item = db_fetch($transfer_items)) {
        $entered_qty = $_POST[$item["id"] . 'receive_qty'];
        $send_qty = $item["send_qty"];
        $return_items = get_received_loc($item['id']);
        $items = db_fetch($return_items);
        $received_qty = $items['received_qty'];
        
        error_log("Validating.....");
        error_log("send_qty = " . $send_qty);
        error_log("received_qty = " . $received_qty);
        error_log("entered_qty = " . $entered_qty);
        
        //Check item details
        if ($entered_qty + $received_qty > $send_qty) {
            display_error(_("The entered quantity should not be greater than transfered quantity."));
            set_focus('receive_qty');
            $input_error = 1;
        } 
//         elseif ($total_receive_qty > $myrow['trans_qty']) {
//             display_error(_("The entered quantity should not be greater than Received quantity."));
//             set_focus('receive_qty');
//             $input_error = 1;
//         }
        
    }
    

    if ($input_error == 1)
        unset($_POST['Process']);
}

// -------------------------------------------------------------------------------
if ($_POST['Process']) {
    //$transfer_items = get_receive_location_transfer(ST_LOCSEND, $_POST['trans_id']);
    $transfer_items = get_receive_location_transfer_details(ST_LOCSEND, $_POST['trans_id']);
    
    $date_ = $_POST['AdjDate'];
    $memo = $_POST['memo_'];
    $reference = $_POST['ref'];
    
    //$trans_no = get_next_trans_no(ST_LOCTRANSFER);
    //First insert into the master table
    begin_transaction();
    error_log("next ref = " . $trans_no);
    error_log("trans_id = " . $_POST['trans_id']);
    error_log("AdjDate = " . $_POST['AdjDate']);
    error_log("ref = " . $_POST['ref']);
    error_log("from_loc = " . $_POST['loc_from']);
    error_log("to_loc = " . $_POST['loc_to']);
    error_log("memo_ = " . $_POST['memo_']);
    
        //add_receive_loc_transfer($_POST['trans_id'], $_POST['AdjDate'], get_post('ref'), $_POST['loc_from'], $_POST['loc_to'],  $_POST['memo_']);
    
    $transfer_id = add_inv_loc_transfer(ST_LOCTRANSFER, $_POST['trans_id'], $_POST['AdjDate'], get_post('ref'), $_POST['loc_from'], $_POST['loc_to'], $_POST['memo_']);
        
    //Insert into details tale
    while ($item = db_fetch($transfer_items)) {
        $entered_qty = $_POST[$item["id"] . 'receive_qty'];
        error_log("Entered quantity for " . $item["id"] . " is " . $_POST[$item["id"] . 'receive_qty']);
        error_log("sent qty " . $item["send_qty"]);
        error_log("stock id " . $item["stock_id"]);
        error_log("transfer id " . $transfer_id);
        error_log("trans_no " . $item["id"]);
        
        add_inv_loc_transfer_details(ST_LOCTRANSFER, $item["stock_id"], $transfer_id,$item["id"],$item["send_qty"], $entered_qty);
    }
    
    add_comments(ST_LOCTRANSFER, $transfer_id, $date_, $memo);
    $Refs->save(ST_LOCTRANSFER, $transfer_id, $reference);
    add_audit_trail(ST_LOCTRANSFER, $transfer_id, $date_);
    
    commit_transaction();
    
    
    
//     while ($item = db_fetch($transfer_items)) {
//         $entered_qty = $_POST[$item["id"] . 'receive_qty'];
      
//         if ($entered_qty > 0) {
//            add_receive_loc_transfer($item['stock_id'],
//                $item['trans_qty'], $entered_qty, $item['from_loc'],$item['to_loc'], $_POST['AdjDate'],
//                get_post('ref'), $_POST['memo_'], $item['id'],$trans_no,$item['adj_type']);
//         }

//     }
    new_doc_date($_POST['AdjDate']);
    meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");
}

/* end of process credit note */

// --------------------------------------------------------------------------------------
function check_item_data()
{
    if (! check_num('receive_qty', 0)) {
        display_error(_("The quantity entered must be a positive number."));
        set_focus('receive_qty');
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
// display_order_header($_GET['ISNumber']);
display_order_header($trans_id);
start_table(TABLESTYLE, "width=70%", 10);
start_row();
echo "<td>";

display_receive_loc_transfer_items(_("Items"), $trans_id);
receive_loc_transfer_controls();
echo "</td>";
end_row();
end_table(1);

submit_center_first('Update', _("Update"), '', null);
submit_center_last('Process', _("Process Receive"), '', 'default');

end_form();
end_page();

?>