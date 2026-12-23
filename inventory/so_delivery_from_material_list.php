<?php
/**********************************************************************
 Added::19102017::Ticket#444: Multi Step Service Order Item Issue
 27102017::Ticket#456: Consolidate Inventory specific actions into inventory module
 02112017::Ticket#461: Inquiry for Landings & Release
 06112017::Ticket#466: Print landing report (in pass), Service order release (out pass) immediately after executing the action
 15122017::Ticket#485: Service order delivery not getting into the Work Flow block
 18122017::Ticket#501: Disallow issuing more quantity than planned in material list
 18122017::Ticket#502: Show issue date as a column in delivery against material issue
 19122017::Ticket#504: Restructure Issue Items to service order screen - Show issue# column
 29012018::Ticket#566: Delivery against material issue not considering wastage
 30012018::Ticket#559: Ability to modify service order Deliveries
 06032018::Ticket#621: Unable to deliver items against issue for service order
 26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
 ***********************************************************************/
$page_security = 'SA_RELEASE_SO';
$path_to_root="../";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/manufacturing.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/reporting/includes/reporting.inc");

if (!@$_GET['popup'])
{
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 500);
    if ($use_date_picker)
        $js .= get_js_date_picker();
}

if (isset($_GET['ModifyDeliveryNumber']))
{
    $selected_id = $_GET['ModifyDeliveryNumber'];
    $_POST['delivery_number'] = $_GET['ModifyDeliveryNumber'];
    $page_title = "Modify Delivery#". $_GET['ModifyDeliveryNumber'] . " against Service Order#" . $_GET['SONumber'];
    $id = $_GET['SONumber'];
} else {
    $page_title = "Delivery against Materials Issue List for Service Order#" . $_GET['SONumber'];
}

page(_($help_context = $page_title), false, false, "", $js);


simple_page_mode(true);

if (isset($_GET['AddedID']))
{
    $delivery_number = $_GET['AddedID'];
    $trans_type = ST_DELIVER;
    
    display_notification_centered(_("Delivery has been processed."));
    
    display_note(get_trans_view_str($trans_type, $delivery_number, _("&View this Delivery")), 1);
    
//     display_note(print_document_link($delivery_number, _("Delivery Report"), true, ST_SOISSUE), 0, 1);
    
    hyperlink_no_params("$path_to_root/inventory/inquiry/so_issue_material_list.php", _("Select a different issue for delivery."));
        
    display_footer_exit();
}
if (isset($_GET['UpdatedID']))
{
    $delivery_number = $_GET['UpdatedID'];
    $trans_type = ST_SOISSUE;
    
    display_notification_centered(_("Delivery has been modified."));
    display_note(get_trans_view_str($trans_type, $delivery_number, _("&View this Delivery")), 1);
    display_note(print_document_link($delivery_number, _("Delivery Report"), true, ST_SOISSUE), 0, 1);
    hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_search.php", _("Select a different service order for receiving items against"));
    hyperlink_no_params("$path_to_root/inventory/inquiry/deliveries.php", _("Select a different delivery for modification."));
    display_footer_exit();
}

//---------------------------------------------------------------------------------------------


    
if (!@$_GET['popup'])
    start_form();
    
    //---------------------------------------------------------------------------------------------
    function landing_order($row)
    {
        return $row["id"];
    }
//     function supplier($row)
//     {
//         $supplier = get_supplier($row["supplier_id"]);
//         return $supplier['supp_name'];
//     }
    function landed_by($row)
    {
        $supplier = get_supplier($row["landed_by"]);
        return $supplier['supp_name'];
    }
    function landing_date($row)
    {
        return $row["landing_date"];
    }
    function item_code($row)
    {
        return $row["item_code"];
    }
    function qty_approved($row)
    {
        return $row["qty_approved"];
    }
    function wt_landed($row)
    {
        return $row["unit_weight_landed"];
    }
    function wt_approved($row)
    {
        return $row["unit_weight_approved"];
    }
    function approved($row)
    {
        return $row["approved"]==1?'Approved':'Pending Approval';
    }
    function notes($row)
    {
        return $row['landing_notes'];
    }
    
    function select_link($row)
    {
        return $row["approved"]==1?'':button('Edit'.$row["id"], _("Select"), _("Select"), ICON_EDIT);
        //return button('Edit'.$row["id"], _("Select"), _("Select"), ICON_EDIT);
    }
    
    function delete_link($row)
    {
        return $row["approved"]==1?'':button('Delete'.$row["id"], _("Delete"), _("Delete"), ICON_DELETE);
        //return button('Delete'.$row["id"], _("Delete"), _("Delete"), ICON_DELETE);
    }
    
    
    
    //-----------
    function description($row)
    {
        $item_info = get_item_short_info($row["stock_id"]);
        return "(" . $row["stock_id"]. ")" . $item_info["description"];
    }
    function category($row)
    {
        $item_info = get_item_short_info($row["stock_id"]);
        return $item_info["category"];
    }
    function location($row)
    {
        $location = get_location_name($row["loc_code"]);
        return $location;
    }
    function date_delivered($row)
    {
        return $row["date_delivered"];
    }
    function qty_delivered($row)
    {
        return $row["qty_delivered"];
    }
    function units($row)
    {
        $item_info = get_item_short_info($row["stock_id"]);
        return $item_info["units"];
    }
    function weight_delivered($row)
    {
        return $row["weight_delivered"];
    }

    function issue_no($row)
    {
        return $row["issue_no"];
    }
    
    function issue($row)
    {
        return $row["reference"];
    }
    
    function del_no($row)
    {
        return $row["delivery_no"];
    }
    
    function issue_date($row)
    {
        return sql2date($row["issue_date"]);
    }
    
    function for_item($row)
    {
        return "(".$row["item_code"].")".$row["soitem"];
    }
    
    //18122017::Ticket#502: Show issue date as a column in delivery against material issue - show additional columns
    function view_controls($so_number)
    {
        display_heading("Previous Deliveries");
        
        $sql = get_sql_for_so_delivered_items($so_number);
        
        $cols = array(
                _("Item") => array('fun'=>'description'),
                _("Category") => array('fun'=>'category'),
                _("Issue#") => array('fun'=>'issue_no'),
                _("Issue") => array('fun'=>'issue'),
                _("Issue Date") => array('fun'=>'issue_date'),
                _("For Item") => array('fun'=>'for_item'),
                _("From Location") => array('fun'=>'location'),
                _("Del#") => array('fun'=>'del_no'),
                _("Del. Date") => array('fun'=>'date_delivered', 'type'=>'date'),
                _("Quantity") => array('fun'=>'qty_delivered', 'type'=>'qty'),
                _("Unit") => array('fun'=>'units'),
                _("Weight") => array('fun'=>'weight_delivered', 'type'=>'qty')
        );
        $table =& new_db_pager('orders_tbl', $sql, $cols);
        $table->width = "80%";
        display_db_pager($table);
        
    }

// ---------------------------------------------------------------------------------------------
//30012018::Ticket#559: Ability to modify service order Deliveries
function display_so_info ($order_no, $delivery_no=0)
{
    if ($delivery_no > 0)
    {
        $delivery = get_so_delivery($delivery_no);
        $_POST['delivery_date'] = sql2date($delivery['date_delivered']);
        $_POST['from_location'] = $delivery['loc_code'];
        $_POST['Comments'] = $delivery['memo'];
    }
    
    $order = get_so_info($order_no);
    start_table(TABLESTYLE, "width=80%");
    
    $_POST['supplier'] = $order["supplier_id"];
    
    start_row();
    // label_cells(_("Order#"), $order['order_no'], "class='tableheader2'");
    label_cells(_("Reference"), $order['reference'], "class='tableheader2'");
    
    label_cells(_("Supplier"), $order['supp_name'], "class='tableheader2'");
    
    label_cells(_("Order Date"), sql2date($order['ord_date']),
            "class='tableheader2'");
    label_cells(_("Required By"), sql2date($order['required_by']),
            "class='tableheader2'");
    
    end_row();
    start_row();
    // label_cells(_("Deliver From Location"),
    // get_location_name($order['into_stock_location']),
    // "class='tableheader2'");
    
    label_cells(_("Project"), get_dimension_string($order['dimension_id']),
            "class='tableheader2'", "colspan=1");
    locations_list_cells(_("From Location"), 'from_location');
    
    date_cells(_("Delivery Date"), 'delivery_date', "class='tableheader2'",
            "colspan=2");
    textarea_cells(_("Memo"), 'Comments', null, 40, 2);
    end_row();
    
    end_table(1);
}

//18122017::Ticket#502: Show issue date as a column in delivery against material issue
function display_so_issue_materials($order_no)
{
        
        $result = get_so_issue_materials($order_no);
        start_table(TABLESTYLE, "width=80%");
        
        $th = array(_("Item Code"), _("Item"), _("Category"), _("Issue Qty."), _("Unit"), _("Issue Date"), _("Issue#"), _("For Item"), _("Delivered Qty."), _("Balance Qty."), _("This Delivery"), _("Issued Wht."), _("Delivered Wht."), _("Balance Wht."), _("This Delivery(Kg)"), );
        
        table_header($th);
        
        $k = $j = 0; //row colour counter
        
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);
            //label_cell($myrow["stock_id"]);
            view_stock_status_cell($myrow["stock_id"], $myrow["stock_id"]);
            
            $item_info = get_item($myrow["stock_id"]);
            
            label_cell($item_info['description']);
            label_cell($item_info['category_description']);
            
            $issued_quantity = $myrow["qty_issued"]+.01*$myrow["qty_issued"]*$myrow["wastage"];
            //qty_cell($myrow["qty_issued"], $dec);
            qty_cell($issued_quantity, $dec);
            label_cell($item_info["units"]);
            
            label_cell(sql2date($myrow["issue_date"]));
            
            //get_trans_view_str(ST_SERVICEORDER, $row["order_no"]);
            label_cell(get_trans_view_str(ST_SOISSUE, $myrow["issue_no"]));
            
            label_cell("(".$myrow["item_code"].")".$myrow["soitem"]);
            
            qty_cell($myrow["qty_delivered"], $dec);
            
            qty_cell($issued_quantity - $myrow["qty_delivered"], $dec);//Pending approval
            
            //$qty_outstanding = $myrow["quantity_ordered"] - $myrow["quantity_received"];
            //$is_landable = is_so_landable($order_no, $myrow['so_detail_item'], $myrow["quantity_ordered"]);
            
            
            if (wf_is_approved(ST_SOISSUE, $myrow["issue_no"]))
            {
                if ($issued_quantity - $myrow["qty_delivered"] > 0)
                    qty_cells(null, 'qty_' . $myrow["issue_detail_no"],number_format2(0, $dec),"align=right", null, $dec);
                else
                    label_cell('');
            } else {
                label_cell("PA");
            }
                    
            $issued_weight = $myrow["unit_weight_issued"] + .01 * $myrow["unit_weight_issued"] * $myrow["weight_wastage"];
            qty_cell($issued_weight, $dec);
            qty_cell($myrow["unit_weight_delivered"], $dec);
                    
            qty_cell($issued_weight - $myrow["unit_weight_delivered"], $dec);
                    
            if (wf_is_approved(ST_SOISSUE, $myrow["issue_no"]))
            {
                if ($issued_weight - $myrow["unit_weight_delivered"] > 0)
                    qty_cells(null, 'wht_' . $myrow["issue_detail_no"],number_format2(0, $dec),"align=right", null, $dec);
                else
                    label_cell('');
            } else {
                label_cell("PA");
            }
                            
            end_row();
                            
            $j++;
            If ($j == 12)
            {
                $j = 1;
                table_header($th);
            } //end of page full new headings
        } //end of while loop
        
        end_table();
        div_end();
        echo br();
        submit_center('ProcessDelivery', _("Process Delivery"), true, '', 'default');
}
   
//30012018::Ticket#559: Ability to modify service order Deliveries
function display_so_issue_materials_for_modify($order_no, $delivery_no=0)
{
    $result = get_so_issue_materials($order_no);
    start_table(TABLESTYLE, "width=80%");
    
    $th = array(_("Item Code"), _("Item"), _("Category"), _("Issue Qty."), _("Unit"), _("Issue Date"), _("Issue#"), _("For Item"), 
            _("Delivered Qty."), _("Balance Qty."), _("This Delivery"), _("Issued Wht."), _("Delivered Wht."), _("Balance Wht."), 
            _("This Delivery(Kg)"), );
    
    table_header($th);
    
    $k = $j = 0; //row colour counter
    
    while ($myrow = db_fetch($result))
    {
        //get delivery item associated with this issue
        $deliverey_detail = get_so_delivery_items($delivery_no, $myrow['issue_detail_no']);
        $delivery_qty = 0;
        $delivery_wht = 0;
        if (db_num_rows($deliverey_detail) > 0)
        {
            $delivery = db_fetch($deliverey_detail);
            error_log("so_delivery_from_material_list.php::display_so_issue_materials_for_modify()::Quantity = " . $delivery['qty_delivered']);
            $delivery_qty = $delivery['qty_delivered'];
            error_log("so_delivery_from_material_list.php::display_so_issue_materials_for_modify()::Weight = " . $delivery['weight_delivered']);
            $delivery_wht = $delivery['weight_delivered'];
            $_POST['qty_' . $myrow["issue_detail_no"]] = $delivery_qty;
            $_POST['wht_' . $myrow["issue_detail_no"]] = $delivery_wht;
        }
        
        alt_table_row_color($k);
        //label_cell($myrow["stock_id"]);
        view_stock_status_cell($myrow["stock_id"], $myrow["stock_id"]);
        
        $item_info = get_item($myrow["stock_id"]);
        
        label_cell($item_info['description']);
        label_cell($item_info['category_description']);
        
        $issued_quantity = $myrow["qty_issued"]+.01*$myrow["qty_issued"]*$myrow["wastage"];
        //qty_cell($myrow["qty_issued"], $dec);
        qty_cell($issued_quantity, $dec);
        label_cell($item_info["units"]);
        
        label_cell(sql2date($myrow["issue_date"]));
        
        //get_trans_view_str(ST_SERVICEORDER, $row["order_no"]);
        label_cell(get_trans_view_str(ST_SOISSUE, $myrow["issue_no"]));
        
        label_cell("(".$myrow["item_code"].")".$myrow["soitem"]);
        
        qty_cell($myrow["qty_delivered"], $dec);
        
        qty_cell($issued_quantity - $myrow["qty_delivered"], $dec);//Pending approval
        
        //$qty_outstanding = $myrow["quantity_ordered"] - $myrow["quantity_received"];
        //$is_landable = is_so_landable($order_no, $myrow['so_detail_item'], $myrow["quantity_ordered"]);
        
        
        if ($delivery_qty > 0)
        {
            qty_cells(null, 'qty_' . $myrow["issue_detail_no"],number_format2(0, $dec),"align=right", null, $dec);
        } else {
            label_cell('');
        }
        
        $issued_weight = $myrow["unit_weight_issued"] + .01 * $myrow["unit_weight_issued"] * $myrow["weight_wastage"];
        qty_cell($issued_weight, $dec);
        qty_cell($myrow["unit_weight_delivered"], $dec);
        
        qty_cell($issued_weight - $myrow["unit_weight_delivered"], $dec);
        
        if ($delivery_wht > 0)
        {
            qty_cells(null, 'wht_' . $myrow["issue_detail_no"],number_format2(0, $dec),"align=right", null, $dec);
        } else {
            label_cell('');
        }
        
        end_row();
        
        $j++;
        If ($j == 12)
        {
            $j = 1;
            table_header($th);
        } //end of page full new headings
    } //end of while loop
    
    end_table();
    div_end();
    echo br();
    submit_center('ProcessUpdate', _("Process Update"), true, '', 'default');
}
    
    //----------------------------------------------------------------------------------------
    $selected_so = null;
    if (isset($_GET['SONumber']))
    {
        unset($_SESSION['SONumber']);
        $selected_so = $_GET['SONumber'];
        $_SESSION['SONumber'] = $selected_so;
    } elseif(isset($_SESSION['SONumber']))
    {
        $selected_so = $_SESSION['SONumber'];
    }
    
    
    function check_qoh()
    {
        global $SysPrefs;
        $result = get_so_issue_materials($_SESSION['SONumber']);
        if (!$SysPrefs->allow_negative_stock())
        {
            while ($myrow = db_fetch($result))
            {
                $item_info = get_item($myrow['stock_id']);
                if (has_stock_holding($item_info['mb_flag']))
                {
                    $qoh_by_date = get_qoh_on_date($myrow['stock_id'], $_POST['from_location'], $_POST['delivery_date']);
                    //$qoh_abs = get_qoh_on_date($myrow['stock_id'], $_POST['from_location'], null);
                    $delivered = $myrow['unit_weight_delivered'];
                    
                    //$qoh_abs = $qoh_abs - $delivered;
                    //$qoh_by_date = $qoh_by_date - $delivered;
                    if ($_POST['qty_' . $myrow["issue_detail_no"]] > 0 && $_POST['qty_' . $myrow["issue_detail_no"]] > $qoh_by_date) {
                        display_error(_("The delivery cannot be processed because there is an insufficient quantity for item:") .
                                " " . $myrow['stock_id']. " - " . $item_info['description']);
                        set_focus('qty_' . $myrow["issue_detail_no"]);
                        return false;
                    }
                }
            }
        }
        return true;
    }
    
    //01022018::Ticket#559: Ability to modify service order Deliveries 
    function check_qoh_for_update($order, $delivery)
    {
        global $SysPrefs;
        
        $result = get_so_issue_materials($order);
        if (!$SysPrefs->allow_negative_stock())
        {
            while ($myrow = db_fetch($result))
            {
                $item_info = get_item($myrow['stock_id']);
                if (has_stock_holding($item_info['mb_flag']))
                {
                    $qoh_by_date = get_qoh_on_date($myrow['stock_id'], $_POST['from_location'], $_POST['delivery_date']);
                    
                    //Get the actual delivered quantity of this item
                    $sql = "SELECT * FROM ".TB_PREF."so_issue_items_delivery WHERE delivery_no = ". db_escape($delivery)
                    . " AND issue_detail_no = ". $myrow["issue_detail_no"];
                    $result_delivery = db_query($sql, "Could not get service order issue items delivery");
                    $row_delivery = db_fetch($result_delivery);
                    $actual_quantity = $row_delivery['qty_delivered'];
                    $actual_weight = $row_delivery['weight_delivered'];
                    
                    $current_delivery = $_POST['qty_' . $myrow["issue_detail_no"]];
                    
                    //If the delivery location also has changed. Check if the new location had sufficient stock on the date of delivery
                    if ($_POST['from_location'] != $row_delivery['loc_code']
                            && $current_delivery > $qoh_by_date)
                    {
                        display_error(_("The delivery cannot be processed because there is an insufficient quantity for item:") .
                                " " . $myrow['stock_id']. " - " . $item_info['description']);
                        set_focus('qty_' . $myrow["issue_detail_no"]);
                        return false;
                    }
                    
                    if ($current_delivery > $actual_quantity
                            && $current_delivery - $actual_quantity > $qoh_by_date)
                    {
                        display_error(_("The delivery cannot be processed because there is an insufficient quantity for item:") .
                                " " . $myrow['stock_id']. " - " . $item_info['description']);
                        set_focus('qty_' . $myrow["issue_detail_no"]);
                        return false;
                    }
                }
            }
        }
        return true;
    }
    
    //----------------------------------------------------------------------------------------
    //06032018::Ticket#621: Unable to deliver items against issue for service order
    if (isset($_POST['ProcessDelivery']))
    {
        if ($_SESSION['SONumber'] != null && $_SESSION['SONumber'] != 0)
        {
            $result = get_so_issue_materials($_SESSION['SONumber']);
            $available = false;
            $correct = true;
            $sufficient_stock = true;
            $negative = false;
            
            
            while ($myrow = db_fetch($result))
            {
//                 $entered_qty = input_num($_POST['qty_' . $myrow["issue_detail_no"]]);
//                 error_log("so_delivery_from_material_list.php::process_delivery...::Qty = " . $entered_qty);
//                 $entered_wht = input_num($_POST['wht_' . $myrow["issue_detail_no"]]);
//                 error_log("so_delivery_from_material_list.php::process_delivery...::Wht = " . $entered_wht);
                $entered_qty = input_num('qty_' . $myrow["issue_detail_no"]);
                $entered_wht = input_num('wht_' . $myrow["issue_detail_no"]);
                
                //Check if atleast one quantity is non-zero
                if ($entered_qty > 0) $available = true;
                //Check if entered quantity is less than or equal to planned quantity
                if ($entered_qty > 0)
                {
                    if ($entered_qty + $myrow['qty_delivered'] > $myrow['qty_issued']+.01*$myrow["qty_issued"]*$myrow["wastage"]) {
                        $correct = false;
                        set_focus('qty_' . $myrow["issue_detail_no"]);
                    }
                    if ($entered_wht + $myrow['unit_weight_delivered'] > $myrow['unit_weight_issued'] + .01 * $myrow["unit_weight_issued"] * $myrow["weight_wastage"]) {
                        $correct = false;
                        set_focus('wht_' . $myrow["issue_detail_no"]);
                    }
                }
                //Check if quantity or wieht is negative
                if ($entered_qty < 0 || $entered_wht < 0) $negative = true;
            }
            
            if ($negative) display_error( _("Negative quantity not allowed."));
            else if (!$available) display_error( _("Please enter quantity for atleast one delivery."));
            else if (!$correct) display_error( _("Please enter quantity/weight less than or equal to planned."));
            else if (check_qoh())
            {
                $delivered_by = 0;
                //INSERT THE HEADER
                //02112017::Ticket#461: Inquiry for Landings & Release
                $delivery_number = add_service_order_delivery($_SESSION['SONumber'], ST_SOISSUE, $_POST['from_location'], $_POST['delivery_date'], $_POST['Comments']);
                $result = get_so_issue_materials($_SESSION['SONumber']);
                while ($myrow = db_fetch($result))
                {
                    if ($_POST['qty_' . $myrow["issue_detail_no"]] > 0)
                    {
                        //function add_service_order_delivery($service_order, $issue_detail_no, $stock_id, $from_location, $qty_delivered, $weight_delivered, $date_delivered)
                        //add_service_order_delivery($_SESSION['SONumber'], $myrow["issue_detail_no"], $myrow["stock_id"], $_POST['from_location'], $_POST['qty_' . $myrow["issue_detail_no"]], $_POST['wht_' . $myrow["issue_detail_no"]], $_POST['delivery_date']);
                        add_service_order_delivery_details($_SESSION['SONumber'], $delivery_number, $myrow["issue_detail_no"], $myrow["stock_id"], $_POST['from_location'], input_num('qty_' . $myrow["issue_detail_no"]), input_num('wht_' . $myrow["issue_detail_no"]), $_POST['delivery_date']);
                    }
                }
                //display_notification(_("Successfully delivered items."));
                
//                 display_note(print_document_link($delivery_number, _("Delivery Report"), true, ST_SOISSUE));
//                 display_notification_centered(sprintf(_('Delivery Details # %d has been added.'),$delivery_number));
                add_wf_request(ST_DELIVER, $delivery_number, $_SESSION['SONumber']->supplier_id);
                add_audit_trail(ST_DELIVER, $delivery_number, $_POST['delivery_date'], 'New SO Delivery', ST_AUDIT_NEW);
                unset($_POST);
                unset($_SESSION['SONumber']);
                meta_forward($_SERVER['PHP_SELF'], "AddedID=$delivery_number");
            }
        }
    }
    
    if (isset($_POST['ProcessUpdate']))
    {
        if ($_SESSION['SONumber'] != null && $_SESSION['SONumber'] != 0)
        {
            $negative = false;
            $result = get_so_issue_materials($_SESSION['SONumber']);
            while ($myrow = db_fetch($result))
            {
                if ($_POST['qty_' . $myrow["issue_detail_no"]] < 0 || $_POST['wht_' . $myrow["issue_detail_no"]] < 0) 
                {
                    $negative = true;
                    set_focus('qty_' . $myrow["issue_detail_no"]);
                }
            }
            if ($negative) display_error( _("Negative quantity not allowed."));
            else if (check_qoh_for_update($_SESSION['SONumber'], $_POST['delivery_number'])) {
                begin_transaction();
                update_service_order_delivery($_POST['delivery_number'], $_POST['from_location'], $_POST['delivery_date'], $_POST['Comments']);
                $result = get_so_issue_materials($_SESSION['SONumber']);
                while ($myrow = db_fetch($result))
                {
                    if ($_POST['qty_' . $myrow["issue_detail_no"]] > 0)
                    {
                        update_service_order_delivery_details($_SESSION['SONumber'], $_POST['delivery_number'], $myrow["issue_detail_no"], $myrow["stock_id"], $_POST['from_location'], input_num('qty_' . $myrow["issue_detail_no"]), input_num('wht_' . $myrow["issue_detail_no"]), $_POST['delivery_date']);
                    }
                }
                add_audit_trail(ST_DELIVER, $_POST['delivery_number'], $_POST['delivery_date'], 'Modified SO Delivery', ST_AUDIT_MODIFY);
                commit_transaction();
                //unset($_POST);
                unset($_SESSION['SONumber']);
                meta_forward($_SERVER['PHP_SELF'], "UpdatedID=".$_POST['delivery_number']);
            }
        }
    }
    //----------------------------------------------------------------------------------------
    hidden('supplier');
    hidden('delivery_number');
    
    //error_log(sprintf(_("YIS::landing_entry.php::main()::Selected PO::: %s"), $selected_so));
    if (isset($_GET['ModifyDeliveryNumber']) && $_GET['ModifyDeliveryNumber'] > 0)
    {
        display_so_info($selected_so, $_GET['ModifyDeliveryNumber']);
        display_so_issue_materials_for_modify($selected_so, $_GET['ModifyDeliveryNumber']);
    } else {
        display_so_info($selected_so);
        display_so_issue_materials($selected_so);
    }
    
    
    echo(br(1));
    //----------------------------------------------------------------------------------------
//     if (isset($_POST['ProcessValidate']))
//     {
//         process_workflow();
//         $Ajax->activate('_page_body');
//     }
    //---------------------------------------------------------------------------------------------
    div_start('landings');
    view_controls($selected_so);
    div_end();
    
    //---------------------------------------------------------------------------------------------
    
    if (!@$_GET['popup'])
    {
        end_form();
        end_page();
    }
    ?>