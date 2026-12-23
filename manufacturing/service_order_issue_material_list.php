<?php
/**********************************************************************
 YIS::Added::19102017::Ticket#444: Multi Step Service Order Item Issue (Cloned from service_order_issue.php)
 18012018::Ticket#558: Ability to modify service order issues
 26092018::Ticket#869: Handle supplier stock v2 - Popup to show supplier item stock
 31052020::Bug #267-Unable to modify service order issue due to quantity calculation error
 ***********************************************************************/
$page_security = 'SA_MANUFISSUE';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/db_pager.inc");
include($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/ui/so_ui.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/gl/includes/db/gl_db_trans.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");
include_once($path_to_root . "/manufacturing/includes/service_order_issue_ui.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();

if (isset($_GET['ModifyIssueNumber']))
{
    $selected_id = $_GET['ModifyIssueNumber'];
    $page_title = "Modify Issue#". $_GET['ModifyIssueNumber'] . " against Service Order#" . $_GET['SONumber'];
    $id = $_GET['SONumber'];
} else {
    $page_title = "Issue Items to Service Order#" . $_GET['SONumber'];
}
page(_($help_context = $page_title), false, false, "", $js);
//-----------------------------------------------------------------------------------------------
if (isset($_GET['AddedID']))
{
    $id = $_GET['AddedID'];
    display_notification(_("The work order issue has been entered."));
    $_POST['so_number'] = $id;
}
if (isset($_GET['UpdatedID']))
{
    $id = $_GET['UpdatedID'];
    display_notification(_("The work order issue has been updated."));
    $_POST['so_number'] = $id;
}
if (isset($_GET['SONumber']))
{
    $_POST['so_number'] = $_GET['SONumber'];
    
    if (isset($_GET['ModifyIssueNumber']))
    {
        $_POST['issue_no'] = $_GET['ModifyIssueNumber'];
    }
    $so_info = get_so_info($selected_order);
    $_POST['supplier_id'] = $so_info['supplier_id'];
}
    
//--------------------------------------------------------------------------------------------------
//19122017::Ticket#504: Restructure Issue Items to service order screen
function can_process()
{
    global $Refs;
    $quantity_ok = false;
    
    //Check if atleast one line item has quantity greater than zero
    $so_item_info = get_so_item_details($_POST['so_number']);
    while ($so_item=db_fetch($so_item_info))
    {
        $datasheet_items = get_datasheet_item($so_item['item_code']);
        while ($datasheet_item=db_fetch($datasheet_items))
        {
            $item_code = $datasheet_item['component'];
            
            //Check if quantity entered is greater than zero
            if ($_POST['qty_' . $item_code . "_" . $so_item['so_detail_item']] > 0)
            {
                $quantity_ok = true;
                continue;
            }
        }
        if ($quantity_ok) continue;
    }
    if (!$quantity_ok)
    {
        display_error(_("Enter quantity for atleast one item row."));
        return false;
    }
    
    if (!is_date($_POST['date_']))
    {
        display_error(_("The entered date for the issue is invalid."));
        set_focus('date_');
        return false;
    }
    elseif (!is_date_in_fiscalyear($_POST['date_']))
    {
        display_error(_("The entered date is not in fiscal year."));
        set_focus('date_');
        return false;
    }
    if (!$Refs->is_valid($_POST['ref']))
    {
        display_error(_("You must enter a reference."));
        set_focus('ref');
        return false;
    }
    
    // 	if (!is_new_reference($_POST['ref'], ST_SOISSUE))
        // 	{
        // 		display_error(_("The entered reference is already in use."));
        // 		set_focus('ref');
        // 		return false;
        // 	}
        
        // 	$failed_item = $_SESSION['issue_items']->check_qoh($_POST['Location'], $_POST['date_'], !$_POST['IssueType']);
        // 	if ($failed_item != -1)
            // 	{
        //     	display_error( _("The issue cannot be processed because an entered item would cause a negative inventory balance :") .
                //     		" " . $failed_item->stock_id . " - " .  $failed_item->item_description);
        // 		return false;
        // 	}
        
        return true;
}
//31052020::Bug #267-Unable to modify service order issue due to quantity calculation error
function can_update()
{
    global $Refs;
    $quantity_ok = false;
    
    //Check if atleast for one line item the quantity is different from previously saved values
    $so_item_info = get_so_item_details($_POST['so_number']);
    while ($so_item=db_fetch($so_item_info))
    {
        $datasheet_items = get_datasheet_item($so_item['item_code']);
        while ($datasheet_item=db_fetch($datasheet_items))
        {
            $item_code = $datasheet_item['component'];
            
            //Check if quantity entered is not equal to the previously entered quantity
            if (input_num('qty_' . $item_code . "_" . $so_item['so_detail_item']) != input_num('qty_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"))
            {
                $quantity_ok = true;
                continue;
            }
            //Check if quantity wastge entered is not equal to the previously entered quantity
            if (input_num('qty_wst_' . $item_code . "_" . $so_item['so_detail_item']) != input_num('qty_wst_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"))
            {
                $quantity_ok = true;
                continue;
            }
            
            //Check if weight entered is not equal to the previously entered quantity
            if (input_num('wht_' . $item_code . "_" . $so_item['so_detail_item']) != input_num('wht_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"))
            {
                $quantity_ok = true;
                continue;
            }
            //Check if weight wastge entered is not equal to the previously entered quantity
            if (input_num('wht_wst_' . $item_code . "_" . $so_item['so_detail_item']) != input_num('wht_wst_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"))
            {
                $quantity_ok = true;
                continue;
            }
        }
        if ($quantity_ok) continue;
    }
    //Check if on modification the quantity issued will go below quantity delivered
    if ($quantity_ok)
    {
        $issued_items = get_service_order_issue_items($_POST['issue_no']);
        while ($issued_item=db_fetch($issued_items))
        {
            $so_prev_issue_details = get_service_order_issue_item_summary($issued_item['so_detail_item'], $issued_item['stock_id']);
            
            $item_code = $issued_item['stock_id'];
            $quantity_entered = input_num('qty_' . $item_code . "_" . $issued_item['so_detail_item']);
            $wastage_entered = input_num('qty_wst_' . $item_code . "_" . $issued_item['so_detail_item']);
            
//             error_log("line::: " . 'qty_' . $item_code . "_" . $issued_item['so_detail_item']);
//             error_log("quantity_entered::: " . $quantity_entered);
//             error_log("quantity_entered 1::: " . $_POST['qty_' . $item_code . "_" . $issued_item['so_detail_item']]);
//             error_log("wastage_entered::: " . $wastage_entered);
            
            $weight_entered = input_num('wht_' . $item_code . "_" . $issued_item['so_detail_item']);
            $weight_wastage_entered = input_num('wht_wst_' . $item_code . "_" . $issued_item['so_detail_item']);
            
            $total_quntity_entered = $quantity_entered + $quantity_entered * .01 * $wastage_entered;
            $previous_quantity = input_num('qty_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
//             error_log("total_quntity_entered::: " . $total_quntity_entered);
            
            $total_weight_entered = $weight_entered + $weight_entered * .01 * $weight_wastage_entered;
            $previous_weight = input_num('wht_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
//             error_log("total_weight_entered::: " . $total_weight_entered);
            
            $prev_qty_issued = $so_prev_issue_details['total_qty_issued'] - $previous_quantity;
            $prev_wht_issued = $so_prev_issue_details['total_wht_issued'] - $previous_weight;
//             error_log("prev_qty_issued::: " . $prev_qty_issued);
//             error_log("prev_wht_issued::: " . $prev_wht_issued);
            
            $quantity_delivered = input_num('qty_delivered_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
            $weight_delivered = input_num('wht_delivered_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
            
//             error_log("quantity_delivered::: " . $quantity_delivered);
//             error_log("weight_delivered::: " . $weight_delivered);
            
            if ($prev_qty_issued+$total_quntity_entered < $quantity_delivered || $prev_wht_issued+$total_weight_entered < $weight_delivered)
            {
                $quantity_ok = false;
                continue;
            }
            if (!$quantity_ok) continue;
        }
        
    }
    
    if (!$quantity_ok)
    {
        display_error(_("Enter quantity/weight or Correct the quantity/weight for atleast one item row."));
        return false;
    }
    
    if (!is_date($_POST['date_']))
    {
        display_error(_("The entered date for the issue is invalid."));
        set_focus('date_');
        return false;
    }
    elseif (!is_date_in_fiscalyear($_POST['date_']))
    {
        display_error(_("The entered date is not in fiscal year."));
        set_focus('date_');
        return false;
    }
    if (!$Refs->is_valid($_POST['ref']))
    {
        display_error(_("You must enter a reference."));
        set_focus('ref');
        return false;
    }
    return true;
}
function check_item_data()
{
    if (input_num('qty') == 0 || !check_num('qty', 0))
    {
        display_error(_("The quantity entered is negative or invalid."));
        set_focus('qty');
        return false;
    }
    
    if (!check_num('std_cost', 0))
    {
        display_error(_("The entered standard cost is negative or invalid."));
        set_focus('std_cost');
        return false;
    }
    
    return true;
}

//12102017::Ticket#427: Service Order Issue - Add wastage & Round values
//19122017::Ticket#504: Restructure Issue Items to service order screen
if (isset($_POST['Process']) && can_process())
{
    begin_transaction();
    $so_info = get_so_info($_POST['so_number']);
    $supplier_id = $so_info['supplier_id'];
    
    //New
    
    //First add the non-zero line items to the cart
    $trans_no = add_service_order_issue_material_list_new($_POST['so_number'],
            $_POST['ref'], $supplier_id,
            $_POST['Location'], $_POST['WorkCentre'], $_POST['date_'], $_POST['memo_']);
    
    if ($trans_no > 0)
    {
        $so_item_info = get_so_item_details($_POST['so_number']);
        while ($so_item=db_fetch($so_item_info))
        {
            $datasheet_items = get_datasheet_item($so_item['item_code']);
            while ($datasheet_item=db_fetch($datasheet_items))
            {
                $item_code = $datasheet_item['component'];
                
                
                //Check if quantity entered is greater than zero
                if ($_POST['qty_' . $item_code . "_" . $so_item['so_detail_item']] > 0)
                {
                    $current_qty_issue = input_num('qty_' . $item_code . "_" . $so_item['so_detail_item']);
                    $current_qty_wastage = input_num('qty_wst_' . $item_code . "_" . $so_item['so_detail_item']);
                    $current_wht_issue = input_num('wht_' . $item_code . "_" . $so_item['so_detail_item']);
                    $current_wht_wastage = input_num('wht_wst_' . $item_code . "_" . $so_item['so_detail_item']);
                    $current_issue_cost = input_num('cost_' . $item_code . "_" . $so_item['so_detail_item']);
                    
                    add_service_order_issue_material_list_items_new($trans_no, $so_item['so_detail_item'], $item_code, $current_qty_issue,
                            $current_qty_wastage > 0 ? $current_qty_wastage : 0, $current_wht_issue, $current_wht_wastage > 0 ? $current_wht_wastage : 0,
                            $current_issue_cost);
                }
            }
        }
        
        if ($_POST['memo_'])
            add_comments(ST_SOISSUE, $trans_no, $_POST['date_'], $_POST['memo_']);
            
            $Refs->save(ST_SOISSUE, $trans_no, $_POST['ref']);
            add_audit_trail(ST_SOISSUE, $trans_no, $_POST['date_'], "Issue for SO#".$_POST['so_number'], ST_AUDIT_NEW);
            
            
            //New end here
            
            //20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
            //$dimension_id = ($_SESSION['issue_items']->dimension_id != null? $_SESSION['issue_items']->dimension_id:0);
            //add_wf_request(ST_SOISSUE, $trans_no, $_POST['supplier_id'], $dimension_id);
            
            add_wf_request(ST_SOISSUE, $trans_no, $_POST['supplier_id'], 0);
            commit_transaction();
            
            //meta_forward($_SERVER['PHP_SELF'], "AddedID=".$_SESSION['issue_items']->order_id);//Forward to same page, so that the user can continue issue.
            //meta_forward($_SERVER['PHP_SELF'], "AddedID=".$trans_no);
            meta_forward($_SERVER['PHP_SELF'], "AddedID=".$_POST['so_number']);
    } else {
        display_error("Issue items Failed");
    }
} /*end of process credit note */

//19012018::Ticket#558: Ability to modify service order issues
if (isset($_POST['Update']) && can_update())
{
    $issued_items = get_service_order_issue_items($_POST['issue_no']);
    while ($issued_item=db_fetch($issued_items))
    {
        $item_code = $issued_item['stock_id'];
        $quantity_entered = input_num('qty_' . $item_code . "_" . $issued_item['so_detail_item']);
        $wastage_entered = input_num('qty_wst_' . $item_code . "_" . $issued_item['so_detail_item']);
        $weight_entered = input_num('wht_' . $item_code . "_" . $issued_item['so_detail_item']);
        $weight_wastage_entered = input_num('wht_wst_' . $item_code . "_" . $issued_item['so_detail_item']);
        $cost_entered = input_num('cost_' . $item_code . "_" . $issued_item['so_detail_item']);
        
        $previous_quantity = input_num('qty_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
        $previous_wastage = input_num('qty_wst_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
        $previous_weight = input_num('wht_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
        $previous_wastage_weight = input_num('wht_wst_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
        $previous_cost = input_num('cost_' . $item_code . "_" . $issued_item['so_detail_item'] . "_actual");
        
        if ($quantity_entered != $previous_quantity || $wastage_entered != $previous_wastage ||
                $weight_entered != $previous_weight || $weight_wastage_entered != $previous_wastage_weight)
        {
            begin_transaction();
            update_service_order_issue_material_list_items($_POST['issue_no'], $issued_item['so_detail_item'],
                    $item_code, $quantity_entered, $wastage_entered, $weight_entered, $weight_wastage_entered, $cost_entered);
            add_audit_trail(ST_SOISSUE, $_POST['issue_no'], $_POST['date_'], "Issue update for Issue#".$_POST['issue_no'], ST_AUDIT_MODIFY);
            //Set the workflow case back to open state
            update_wf_request(ST_SOISSUE, $_POST['issue_no']);
            commit_transaction();
        }
    }
    meta_forward($_SERVER['PHP_SELF'], "UpdatedID=".$_POST['so_number']);
}

//--------------------------------------------------------------------------------------------------
start_form();

global $selected_id;

hidden('so_number');
hidden('supplier_id');

hidden('issue_no');

echo "<br>";

start_table(TABLESTYLE, "width=95%", 10);

echo "<tr><td>";
//display_product_catalog_for_issue($selected_id, _("Product Catalog for Issue"));
display_product_catalog_detail_for_issue($_POST['so_number'], $_POST['issue_no'], _("Product Catalog for Issue"));
echo "</td></tr>";

end_table();
echo "<br>";
if ($selected_id > 0)
    submit_center('Update', _("Update Issue"), true, '', 'default');
else
    submit_center('Process', _("Process Issue"), true, '', 'default');
echo "<br>";
        
start_table(TABLESTYLE, "width=80%", 10);
        
echo "<tr><td>";
//19122017::Ticket#504: Restructure Issue Items to service order screen
display_so_items_current_issues($_POST['so_number'], _("Issued Items"));
//11102017::Ticket#442: Show consolidated view of issued items in Service Order issue - NEW
//display_so_items_current_issues_summary(_("Issued Items Summary"));
echo "</td></tr>";
        
end_table();
        

end_form();

//------------------------------------------------------------------------------------------------
end_page();

	