<?php
/*
 * 17082017::Ticket#352 - Ability to create Purchase Order from Sales Order
 * 26092017::Ticket#426 - Show link for current stock
 * 06102017::439: Modify Item Data Sheet configuration to use % by weight or size
 * 28122017::Ticket#517: Ability to raise Service Order for Raw Materials as well
 * 29122017::Ticket#523: Service order items repeating on creating service order from Sales Order for Raw Material Class
 * 18012018::Ticket#555: Service order - total ordered quantity wrong
 * 07022018::Ticket#580: Service order from sales Order taking wrong item and quantity for Raw Materials
 * 21082018::Ticket#832: Wrong order quntity shown in Purchase order against sales order
 * 04012019::Ticket#992: Service ordered item count not showing correctly for raw materials in Sales order
 * 08082109::Feature#98::Use Warp & Weft from master in Service Order
 * 10012020::Bug #171 - Warp & Weft showing wrong values if Service order created for datasheet items
 */
$page_security = 'SA_PURCHASEORDER';
$path_to_root = "..";
include_once ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once ($path_to_root . "/admin/db/workflow_db.inc");

include_once ($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once ($path_to_root . "/purchasing/includes/db/po_db.inc");

include_once ($path_to_root . "/purchasing/includes/db/grn_db.inc");

include_once ($path_to_root . "/purchasing/includes/po_class.inc");
include_once ($path_to_root . "/manufacturing/includes/so_class.inc");

include_once ($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once ($path_to_root . "/includes/db/inventory_db.inc");

include_once ($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");



if (! @$_GET['popup']) {
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 500);
    if ($use_date_picker)
        $js .= get_js_date_picker();
    page(_($help_context = "Prepare Purchase/Service Order"), false, false, "", 
            $js);
}

$selected_so = null;
if (isset($_GET['SalesOrder'])) {
    unset($_SESSION['SONumber']);
    $selected_so= $_GET['SalesOrder'];
    $_SESSION['SONumber'] = $selected_so;
} elseif (isset($_SESSION['SONumber'])) {
    $selected_so= $_SESSION['SONumber'];
}


// ---------------------------------------------------------------------------------------------
if (get_post('CreatePO'))
{
    if (check_selection($selected_so))
    {
        create_purchase_order($selected_so);
        $param = "BatchPO=True&SalesOrderNumber=". $selected_so;
        $_SESSION['PROCESSING_S'] = "YES";
        meta_forward($path_to_root . "/purchasing/po_entry_items.php",$param);
    } else {
        display_error(_("Select atleast one item from the list for order creation."), true);
    }
}
if (get_post('CreateSO'))
{
    if (check_selection($selected_so))
    {
        if (check_so_selection_for_service_order($selected_so))
        {
           // display_notification("SO created");
            create_service_order($selected_so);
            $param = "BatchSO=True&SalesOrderNumber=". $selected_so;
            $_SESSION['PROCESSING_S'] = "YES";
            meta_forward($path_to_root . "/manufacturing/service_order_entry.php",$param);
        } else {
            display_error(_("Select Only Finished Goods/Semi-Finished Goods/Raw Materials for Service Order."), true);
        }
    } else {
        display_error(_("Select atleast one item from the list for order creation."), true);
    }
}
// --------------------------------------------------------------------------------------------------

if (! @$_GET['popup'])
    start_form();

// ---------------------------------------------------------------------------------------------
    function rec_checkbox ($row)
    {
        $name = "rec_" . $row['id'];
        $hidden = 'last[' . $row['id'] . ']';
        
        if ($row["approved"] != 1) {
            if ($_SESSION['selected_landed_item'][$row['id']] == 1)
                $value = 1;
            else 
                $value = 0;
            return checkbox(null, $name, $value, true, _('Select this line item')) . hidden($hidden, $value, false);
        } else {
            return "";
        }
    }
    //
    // Update the session value if respective checkbox value has changed.
    //
    function change_tpl_flag ($selected_landed_line_id)
    {
        global $Ajax;
        
        $selected_value = check_value("rec_" . $selected_landed_line_id);
        $_SESSION['selected_landed_item'][$selected_landed_line_id] = $selected_value;
        return true;
    }
    $selected_landed_line_id = find_submit('_rec_');
    if ($selected_landed_line_id != - 1)
    {
        land_change_tpl_flag($selected_landed_line_id);
        $Ajax->activate('_page_body');
    }
//---------------------------------------------------------------------------------------------
    function check_selection($selected_so)
    {
        //First check if atleast one order item is selected.
        $sales_order_details = get_sales_order_details($selected_so, ST_SALESORDER);
        $order_line_counter = 0;
        while ($order_item=db_fetch($sales_order_details))
        {
            if (isset($_POST['chk_' . $order_line_counter . $order_item["stk_code"]]))
            {
                return true;
            }
            $order_line_counter++;
        }
        //Check if atleast one sales order requirement is selected
        $sales_order_requirements = get_sales_order_requirements($selected_so);
        if (db_num_rows($sales_order_requirements) > 0)
        {
            while ($datasheet_item=db_fetch($sales_order_requirements))
            {
                if (isset($_POST['chk_' . $datasheet_item['component']]))
                {
                    return true;
                }
            }
        }
        return false;
    }
// ---------------------------------------------------------------------------------------------
function display_so_summary ($order_no)
{
    $order = get_sales_order_header($order_no, ST_SALESORDER);
    display_heading(_("Order Summary"));
    start_table(TABLESTYLE, "width=80%");
    start_row();
    label_cells(_("Order#"), $order['order_no'], "class='tableheader2'");
    label_cells(_("Reference"), $order['reference'], "class='tableheader2'");
    label_cells(_("Order Date"), sql2date($order['ord_date']), "class='tableheader2'");
    label_cells(_("Required By"), sql2date($order['delivery_date']), "class='tableheader2'");
    end_row();
    start_row();
    label_cells(_("Project"), get_dimension_string($order['dimension_id']), "class='tableheader2'", "colspan=8");
    end_row();
    end_table(1);
}

//18012018::Ticket#555: Service order - total ordered quantity wrong
function display_order_lines_for_selection($selected_so)
{
    
    div_start('code_table');
    start_table(TABLESTYLE, "width=60%");
    
    $th = array(
            _("Item Code"),
            _("Item"),
            _("Category"),
            _("Quantity"),
            _("Unit"),
            _("Ordered"),
            _("Received"),
            _("Balance"),
            _("Select")
    );
    
    table_header($th);
    
    $l = $k = $j = 0; // row colour counter
    
    //Get sales order details
    $sales_order_details = get_sales_order_details($selected_so, ST_SALESORDER);
    while ($order_item=db_fetch($sales_order_details)) {
        $stock_id = $order_item["stk_code"];
        $order_qty = $order_item["quantity"];
        $order_pkg_qty = $order_item["package_quantity"];
        $total_qty = $order_item["package_quantity"] != 0 ? $order_item["package_quantity"] * $order_item["quantity"] : $order_item["quantity"];
        $item_name = $order_item["description"];
        
        alt_table_row_color($k);
        view_stock_status_cell($stock_id, $stock_id);
        label_cell($item_name);
        $item_info = get_item($stock_id);
        label_cell($item_info['category_description']);
        qty_cell($total_qty, $dec);
        label_cell($item_info["units"]);
        
        //Get the po details associated with this item for this sales order
        $on_order = 0;
        $received = 0;
        $result= get_po_details_for_sales_order($selected_so, $stock_id);
        if (db_num_rows($result) > 0) {
            while ($row=db_fetch($result)) {
                $on_order += $row['ord_qty'];
                $received += $row['rcv_qty'];
            }
        }
        //Get the service order details associated with this item for this sales order
        $result = get_so_details_for_sales_order($selected_so, $stock_id);
        if (db_num_rows($result) > 0) {
            while ($row=db_fetch($result)) {
                $on_order += $row['ord_qty'];
                $received += $row['rcv_qty'];
            }
        }
        
        qty_cell($on_order, $dec);
        qty_cell($received, $dec);
        qty_cell($on_order - $received, $dec);
        check_cells(null, 'chk_' . $j . $stock_id);
        end_row();
        
        $j ++;$l ++;
        If ($l == 12) {
            $l = 1;
            table_header($th);
        } // end of page full new headings
        
    }
    end_table();
    div_end();
}

function print_current_component_details($current_component, $required_quantity=0, $ordered_quantity=0, $received_quantity=0, $required_weight=0, $ordered_weight=0, $received_weight=0)
{
        // Print row details
    alt_table_row_color($k);
    view_stock_status_cell($current_component);
    $item_details = get_item($current_component);
    
    label_cell($item_details['description']);
    label_cell($item_details['category_description']);
    qty_cell($required_quantity, $dec);
    label_cell($item_details["units"]);
    
    qty_cell($ordered_quantity, $dec);
    qty_cell($received_quantity, $dec);
    qty_cell($ordered_quantity - $received_quantity, $dec);
    
    qty_cell($required_weight, $dec);
    
    qty_cell($ordered_weight, $dec);
    qty_cell($received_weight, $dec);
    qty_cell($ordered_weight - $received_weight, $dec);
    hidden('qty_' . $current_component, $required_quantity - $ordered_quantity);
    hidden('wht_' . $current_component, $required_weight - $ordered_weight);
    check_cells(null, 'chk_' . $current_component);
    end_row();
    
}


//This method sums upd the repeating components and add quantity/weight. But on selection and moving to the po/so screen again duplicates.
//Need fix for this.
//This is happening becuase of the check box selection logic
//Below ticket seems to fix this problem.
//21082018::Ticket#832: Wrong order quntity shown in Purchase order against sales order
function display_datasheet_lines_for_selection($selected_so)
{
    global  $datasheet_types;
    $current_item_class = null;
    $current_component = null;
    
    $required_quantity = 0;
    $ordered_quantity = 0;
    $received_quantity = 0;
    
    $required_weight = 0;
    $ordered_weight = 0;
    $received_weight = 0;
    
    $selected_so_detail_item = array();
    
    $sales_order_requirements = get_sales_order_requirements($selected_so);
    if (db_num_rows($sales_order_requirements) > 0)
    {
        $l = $k = $j = 0; // row colour counter
        while ($datasheet_item=db_fetch($sales_order_requirements))
        {
            if ($current_item_class != null && $current_item_class != $datasheet_item['item_class'])
            {
                print_current_component_details($current_component, $required_quantity, $ordered_quantity, $received_quantity, $required_weight, $ordered_weight, $received_weight);
                $current_component = $datasheet_item['component'];
                
                $required_quantity = 0;
                $required_weight = 0;
                $ordered_quantity = 0;
                $ordered_weight = 0;
                $received_quantity = 0;
                $received_weight = 0;
                
                
                end_table();
                div_end();
            }
            if ($current_item_class == null || $current_item_class != $datasheet_item['item_class'])
            {
                display_heading($datasheet_types[$datasheet_item['item_class']]);
                
                div_start('code_table');
                start_table(TABLESTYLE, "width=60%");
                
                $th = array(
                        _("Item Code"),
                        _("Item"),
                        _("Category"),
                        _("Required Quantity"),
                        _("Unit"),
                        _("Ordered"),
                        _("Received"),
                        _("Balance"),
                        _("Required Weight(Kg)"),
                        _("Ordered(Kg)"),
                        _("Received(Kg)"),
                        _("Balance(Kg)"),
                        _("Select")
                );
                
                table_header($th);
                $l = $k = $j = 0; // row colour counter
                $current_item_class = $datasheet_item['item_class'];
            }
            
            if ($current_component == null)
            {
                $current_component = $datasheet_item['component'];
            }
            
            if ($current_component != null && $current_component != $datasheet_item['component'])
            {
                print_current_component_details($current_component, $required_quantity, $ordered_quantity, $received_quantity, $required_weight, $ordered_weight, $received_weight);
                $current_component = $datasheet_item['component'];
                $required_quantity = 0;
                $required_weight = 0;
                $ordered_quantity = 0;
                $ordered_weight = 0;
                $received_quantity = 0;
                $received_weight = 0;
            } 
            
            if ($current_component != null) 
            {
                //Do the addition
                switch ($datasheet_item['quantity_criteria'])
                {
                    case 1://Fixed
                        $required_quantity += $datasheet_item['quantity'];
                        break;
                    case 2://By Size
                        $item_info = get_item($datasheet_item['stk_code']);
                        $required_quantity += $item_info['item_length'] * $item_info['item_width'] * $datasheet_item['total_quantity'] * $datasheet_item['quantity'] / 100;
                        break;
                    case 3://By Weight
                        $item_info = get_item($datasheet_item['stk_code']);
                        $req_qty = 0;
                        $req_qty = $item_info['unit_weight'] * $datasheet_item['total_quantity'] * $datasheet_item['quantity'] / 100;
                        $required_quantity += $req_qty;
                        break;
                    case 4://By Quantity
                        $required_quantity += $datasheet_item['total_quantity'] * $datasheet_item['quantity'] / 100;
                        break;
                }
                
                switch ($datasheet_item['weight_criteria'])
                {
                    case 1://Fixed
                        $required_weight += $datasheet_item['weight'];
                        break;
                    case 2://By Size
                        $item_info = get_item($datasheet_item['stk_code']);
                        $required_weight += $item_info['item_length'] * $item_info['item_width'] * $datasheet_item['total_quantity'] * $datasheet_item['weight'] / 100;
                        break;
                    case 3://By Weight
                        $item_info = get_item($datasheet_item['stk_code']);
                        $required_weight += $item_info['unit_weight'] * $datasheet_item['total_quantity'] * $datasheet_item['weight'] / 100;
                        break;
                    case 4://By Quantity
                        $required_weight += $datasheet_item['total_quantity'] * $datasheet_item['weight'] / 100;
                        break;
                }
                
                //Get the Purchase order details associated with the component
                $result= get_po_details_for_sales_order($selected_so, $datasheet_item['component']);
                if (db_num_rows($result) > 0) {
                    while ($row=db_fetch($result))
                    {
                        //$ordered_quantity += $row['ord_qty'];
                        $ordered_quantity = $row['ord_qty'];
                        //$received_quantity += $row['rcv_qty'];
                        $received_quantity = $row['rcv_qty'];
                        
//                         $ordered_weight += $row['ord_weight'];
//                         $received_weight += $row['rcv_weight'];
                        $ordered_weight = $row['ord_weight'];
                        $received_weight = $row['rcv_weight'];
                    }
                }
                //Get the Service order details associated with this component
                $result = get_so_details_for_sales_order($selected_so, $datasheet_item['component']);
                if (db_num_rows($result) > 0) {
                    while ($row=db_fetch($result)) {
                        if (!in_array($row['so_detail_item'], $selected_so_detail_item)) {
//                         $ordered_quantity+= $row['quantity_ordered'];
//                         $received_quantity+= $row['quantity_received'];
                        
//                         $ordered_weight += $row['ord_weight'];
//                         $received_weight += $row['rcv_weight'];
                            $ordered_quantity+= $row['ord_qty'];
                            $received_quantity+= $row['rcv_qty'];
                        
                            $ordered_weight += $row['ord_weight'];
                            $received_weight += $row['rcv_weight'];
                            $selected_so_detail_item[] = $row['so_detail_item'];
                        }
                    }
                }
                
            }
        }
        //Print the last component
        print_current_component_details($current_component, $required_quantity, $ordered_quantity, $received_quantity, $required_weight, $ordered_weight, $received_weight);
    }
}

//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function display_datasheet_lines_for_selection_orig($selected_so)
{
    global  $datasheet_types;
    
    $current_item_class = null;
    $sales_order_requirements = get_sales_order_requirements($selected_so);
    if (db_num_rows($sales_order_requirements) > 0)
    {
        $l = $k = $j = 0; // row colour counter
        while ($datasheet_item=db_fetch($sales_order_requirements))
        {
            if ($current_item_class != null && $current_item_class != $datasheet_item['item_class'])
            {
                end_table();
                div_end();
            }
            if ($current_item_class == null || $current_item_class != $datasheet_item['item_class'])
            {
                //echo (br());
                //display_heading($datasheet_item['item_class']);
                display_heading($datasheet_types[$datasheet_item['item_class']]);
                
                div_start('code_table');
                start_table(TABLESTYLE, "width=60%");
                
                $th = array(
                        _("Item Code"),
                        _("Item"),
                        _("Category"),
                        _("Required Quantity"),
                        _("Unit"),
                        _("Ordered"),
                        _("Received"),
                        _("Balance"),
                        _("Required Weight(Kg)"),
                        _("Ordered(Kg)"),
                        _("Received(Kg)"),
                        _("Balance(Kg)"),
                        _("Select")
                );
                
                table_header($th);
                $l = $k = $j = 0; // row colour counter
                $current_item_class = $datasheet_item['item_class'];
            }
            
            alt_table_row_color($k);
            view_stock_status_cell($datasheet_item['component'], $datasheet_item['component']);
            label_cell($datasheet_item['item_name']);
            label_cell($datasheet_item['category']);
            
            
            //qty_cell($datasheet_item['required_quantity'], $dec);//Re-calculate this value
            //Get the quantity criteria
            $quantity_criteria = $datasheet_item['quantity_criteria'];
            $required_quantity = 0;
            switch ($quantity_criteria) 
            {
                case 1:
                    $required_quantity = $datasheet_item['quantity'];
                    break;
                case 2:
                    $item_info = get_item($datasheet_item['stk_code']);
                    $required_quantity = $item_info['item_length'] * $item_info['item_width'] * $datasheet_item['total_quantity'] * $datasheet_item['quantity'] / 100;
                    break;
                case 3:
                    $item_info = get_item($datasheet_item['stk_code']);
                    $required_quantity = $item_info['unit_weight'] * $datasheet_item['total_quantity'] * $datasheet_item['quantity'] / 100;
                    break;
                case 4:
                    $required_quantity = $datasheet_item['total_quantity'] * $datasheet_item['quantity'] / 100;
                    break;
            }
            qty_cell($required_quantity, $dec);
            
            label_cell($datasheet_item["units"]);
            
            //qty_cell($required_quantity, $dec);//Re-calculate this value
            //Get the Weight criteria
            $weight_criteria = $datasheet_item['weight_criteria'];
            $required_weight = 0;
            switch ($weight_criteria)
            {
                case 1://Fixed
                    $required_weight= $datasheet_item['weight'];
                    break;
                case 2://By Size
                    $item_info = get_item($datasheet_item['stk_code']);
                    $required_weight= $item_info['item_length'] * $item_info['item_width'] * $datasheet_item['total_quantity'] * $datasheet_item['weight'] / 100;
                    break;
                case 3://By Weight
                    $item_info = get_item($datasheet_item['stk_code']);
                    $required_weight= $item_info['unit_weight'] * $datasheet_item['total_quantity'] * $datasheet_item['weight'] / 100;
                    break;
                case 4://By Quantity
                    $required_weight= $datasheet_item['total_quantity'] * $datasheet_item['weight'] / 100;
                    break;
            }
            
            
            //Get the po details associated with this item for this sales order
            $result = null;
            $result= get_po_details_for_sales_order($selected_so, $datasheet_item['component']);
            if (db_num_rows($result) > 0) {
                $row=db_fetch($result);
                qty_cell($row['ord_qty'], $dec);
                qty_cell($row['rcv_qty'], $dec);
                qty_cell($row['ord_qty']-$row['rcv_qty'], $dec);
                
                //qty_cell($datasheet_item['required_weight'], $dec);//Re-calculate this value
                qty_cell($required_weight, $dec);
                
                qty_cell($row['ord_weight'], $dec);
                qty_cell($row['rcv_weight'], $dec);
                qty_cell($row['ord_weight']-$row['rcv_weight'], $dec);
//                 hidden('qty_' . $datasheet_item['component'], $datasheet_item['required_quantity'] - $row['ord_qty']);
//                 hidden('wht_' . $datasheet_item['component'], $datasheet_item['required_weight'] - $row['ord_weight']);
                hidden('qty_' . $datasheet_item['component'], $required_quantity - $row['ord_qty']);
                hidden('wht_' . $datasheet_item['component'], $required_weight - $row['ord_weight']);
            } else {
                qty_cell(0, $dec);
                qty_cell(0, $dec);
                qty_cell(0, $dec);
                //qty_cell($datasheet_item['required_weight'], $dec);//Re-calculate this value
                qty_cell($required_weight, $dec);
                
                qty_cell(0, $dec);
                qty_cell(0, $dec);
                qty_cell(0, $dec);
//                 hidden('qty_' . $datasheet_item['component'], $datasheet_item['required_quantity']);
//                 hidden('wht_' . $datasheet_item['component'], $datasheet_item['required_weight']);
                hidden('qty_' . $datasheet_item['component'], $required_quantity);
                hidden('wht_' . $datasheet_item['component'], $required_weight);
            }
            check_cells(null, 'chk_' . $datasheet_item['component']);
            end_row();
            
            $j ++;$l ++;
            If ($l == 12) {
                $l = 1;
                table_header($th);
            } // end of page full new headings
        }
        end_table();
        div_end();
    }
}

//28122017::Ticket#517: Ability to raise Service Order for Raw Materials as well
function check_so_selection_for_service_order($selected_so)
{
    $sales_order_details = get_sales_order_details($selected_so, ST_SALESORDER);
    while ($order_item=db_fetch($sales_order_details))
    {
        /*
         * Check if the datasheet items associated with the sales order item is selected, if so add to cart
         */
        $sales_order_requirements = get_sales_order_requirements($selected_so);
        if (db_num_rows($sales_order_requirements) > 0)
        {
            while ($datasheet_item=db_fetch($sales_order_requirements))
            {
                if (isset($_POST['chk_' . $datasheet_item['component']]))
                {
                    //Get the component type for this item.
                    if ($datasheet_item['item_class'] != 'S' && $datasheet_item['item_class'] != 'F' 
                            && $datasheet_item['item_class'] != 'R')
                        return false;
                }
            }
        }
    }
    return true;
}

//Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function create_purchase_order($selected_so)
{
    global $Refs;
    //Get the list of sales order items
    $sales_order_details = get_sales_order_details($selected_so, ST_SALESORDER);
    
    
    $po = new purch_order();
    $po->sales_order = $selected_so;
    $po->reference = $Refs->get_next(ST_PURCHORDER);
    $po->order_no = 0;
    $po->orig_order_date = new_doc_date();
    $po->req_del_date= add_days(new_doc_date(), 10);
    
    $order_line_counter = 0;
    while ($order_item=db_fetch($sales_order_details)) {
        $stock_id = $order_item["stk_code"];
        $order_qty = $order_item["quantity"];
        $order_pkg_qty = $order_item["package_quantity"];
        $total_qty = $order_item["package_quantity"] != 0 ? $order_item["package_quantity"] * $order_item["quantity"] : $order_item["quantity"];
        $order_item_name = $order_item["description"];
        $price = 0;
        $uom = $order_item["units"];
        $req_del_date = new_doc_date();
        $order_item_weight = $total_qty * $order_item["unit_weight"];
        
        /*
         * Check if the sales order item itself is selected, if so add to cart.
         */
        if (isset($_POST['chk_' . $order_line_counter . $stock_id]) && !$po->order_has_item($stock_id))
        {
            $po->add_to_order($po->lines_on_order, $stock_id, $total_qty, $order_item_name, $price, $uom, $req_del_date, 0, 0, 0, 0, 0, 0, 0, '', $order_item_weight);
        }
        $order_line_counter++;
    }
    
    /*
     * Check if the datasheet items associated with the sales order item is selected, if so add to cart
     */
    $sales_order_requirements = get_sales_order_requirements($selected_so);
    if (db_num_rows($sales_order_requirements) > 0)
    {
        $k = $j = 0; // row colour counter
        while ($datasheet_item=db_fetch($sales_order_requirements))
        {
            //$part_quantity = $datasheet_item['required_quantity'];
            //$part_quantity = $_POST['qty_' . $datasheet_item['component']];
            $part_quantity = get_post('qty_' . $datasheet_item['component']);
            //$part_weight = $datasheet_item['required_weight'];
            //$part_weight = $datasheet_item['wht_' . $datasheet_item['component']];
            $part_weight= get_post('wht_' . $datasheet_item['component']);
            $item_code = $datasheet_item['component'];
            $item_name = $datasheet_item['item_name'];
            $price = 0;
            $uom = $datasheet_item['units'];
            
            
            //If selected and not already in CART
            if (isset($_POST['chk_' . $datasheet_item['component']]) && !$po->order_has_item($datasheet_item['component']))
            {
                $po->add_to_order($po->lines_on_order, $item_code, $part_quantity, $item_name, $price, $uom, $req_del_date, 0, 0, 0, 0, 0, 0, 0, '', $part_weight);
            }
        }
    }
    
    $_SESSION['BATCH_PO'] = $po;
    return true;
}


function create_purchase_order1($selected_so)
{
    global $Refs;
    //Get the list of sales order items
    $sales_order_details = get_sales_order_details($selected_so, ST_SALESORDER);
    
    
    $po = new purch_order();
    $po->sales_order = $selected_so;
    $po->reference = $Refs->get_next(ST_PURCHORDER);
    $po->order_no = 0;
    $po->orig_order_date = new_doc_date();
    $po->req_del_date= add_days(new_doc_date(), 10);
    
    $order_line_counter = 0;
    while ($order_item=db_fetch($sales_order_details)) {
        $stock_id = $order_item["stk_code"];
        $order_qty = $order_item["quantity"];
        $order_pkg_qty = $order_item["package_quantity"];
        $total_qty = $order_item["package_quantity"] != 0 ? $order_item["package_quantity"] * $order_item["quantity"] : $order_item["quantity"];
        $order_item_name = $order_item["description"];
        $price = 0;
        $uom = $order_item["units"];
        $req_del_date = new_doc_date();
        $order_item_weight = $total_qty * $order_item["unit_weight"];
        
        /*
         * Check if the sales order item itself is selected, if so add to cart.
         */
        if (isset($_POST['chk_' . $order_line_counter . $stock_id]))
        {
            $po->add_to_order($po->lines_on_order, $stock_id, $total_qty, $order_item_name, $price, $uom, $req_del_date, 0, 0, 0, 0, 0, 0, 0, '', $order_item_weight);
        }
        
        /*
         * Check if the datasheet items associated with the sales order item is selected, if so add to cart
         */
        $datasheet_items = get_datasheet_item($stock_id);
        while ($datasheet_item=db_fetch($datasheet_items)) {
            $part_quantity = $datasheet_item['quantity'] * $total_qty;
            $part_weight = $datasheet_item['weight'] * $total_qty;
            $item_code = $datasheet_item['component'];
            $item_name = $datasheet_item['description'];
            $price = 0;
            $uom = $datasheet_item['units'];
            
            
            if (isset($_POST['chk_' . $stock_id . '_' . $datasheet_item['component']]))
            {
                $po->add_to_order($po->lines_on_order, $item_code, $part_quantity, $item_name, $price, $uom, $req_del_date, 0, 0, 0, 0, 0, 0, 0, '', $part_weight);
            }
        }
        $order_line_counter++;
    }
    
    $_SESSION['BATCH_PO'] = $po;
    return true;
}
//29122017::Ticket#523: Service order items repeating on creating service order from Sales Order for Raw Material Class
//07022018::Ticket#580: Service order from sales Order taking wrong item and quantity for Raw Materials
//Bug #171 - Warp & Weft showing wrong values if Service order created for datasheet items
function create_service_order($selected_so)
{
    global $Refs;
    //Get the list of sales order items
    $sales_order_details = get_sales_order_details($selected_so, ST_SALESORDER);
    
    
    $so = new service_order();
    $so->sales_order = $selected_so;
    $so->reference = $Refs->get_next(ST_SERVICEORDER);
    $so->order_no = 0;
    $so->orig_order_date = new_doc_date();
    $so->req_del_date= add_days(new_doc_date(), 10);
    
    //19082109::Feature#8::Use Warp & Weft from master in Service Order
    //$line_notes = "Warp: \nWeft: \nWeight: \nFringes Charge: \nTucking Charges: \nNotes:";
    $line_notes = "\nWeight: \nFringes Charge: \nTucking Charges: \nNotes:";
    
    $order_line_counter = 0;
    while ($order_item=db_fetch($sales_order_details)) {
        $item_info= get_item($order_item["stk_code"]);
        $warpnweft  = "Warp: ".$item_info["item_warp"] ."\nWeft: ".$item_info["item_weft"];
        
        $stock_id = $order_item["stk_code"];
        $order_qty = $order_item["quantity"];
        $order_pkg_qty = $order_item["package_quantity"];
        $total_qty = $order_item["package_quantity"] != 0 ? $order_item["package_quantity"] * $order_item["quantity"] : $order_item["quantity"];
        $order_item_name = $order_item["description"];
        $price = 0;
        $uom = $order_item["units"];
        $req_del_date = new_doc_date();
        $order_item_weight = $total_qty * $order_item["unit_weight"];
        
        /*
         * Check if the sales order item itself is selected, if so add to cart.
         */
        if (isset($_POST['chk_' . $order_line_counter . $stock_id]))
        {
            $so->add_to_order($so->lines_on_order, $stock_id, $total_qty, $order_item_name, $warpnweft.$line_notes, $price, $uom, $req_del_date, 0, 0, $order_item_weight);
        }
        $order_line_counter++;
    }
    $warpnweft = '';
    /*
     * Check if the datasheet items associated with the sales order item is selected, if so add to cart
     */
    $sales_order_requirements = get_sales_order_requirements($selected_so);
    
    $current_component = '';
    if (db_num_rows($sales_order_requirements) > 0)
    {
        $k = $j = 0; // row colour counter
        while ($datasheet_item=db_fetch($sales_order_requirements))
        {
            if ($current_component == '')
            {
                $current_component = $datasheet_item['component'];
            }
            if ($current_component != $datasheet_item['component'])
            {
                if (isset($_POST['chk_' . $current_component]))
                {
                    $so->add_to_order($so->lines_on_order, $current_component, $part_quantity, $item_name, $warpnweft.$line_notes, $price, $uom, $req_del_date, 0, 0, $part_weight);
                        
                }
            } 
            //else {
                //$part_quantity = $datasheet_item['required_quantity'];
                //$part_quantity = $_POST['qty_' . $datasheet_item['component']];
                $part_quantity = get_post('qty_' . $datasheet_item['component']);
                //$part_weight = $datasheet_item['required_weight'];
                //$part_weight = $datasheet_item['wht_' . $datasheet_item['component']];
                $part_weight= get_post('wht_' . $datasheet_item['component']);
                $item_code = $datasheet_item['component'];
                $item_name = $datasheet_item['item_name'];
                $price = 0;
                $uom = $datasheet_item['units'];
            //}
            $current_component = $datasheet_item['component'];
            $item_info= get_item($current_component);
            $warpnweft  = "Warp: ".$item_info["item_warp"] ."\nWeft: ".$item_info["item_weft"];
            
//             if (isset($_POST['chk_' . $datasheet_item['component']]))
//             {
//                 $so->add_to_order($so->lines_on_order, $item_code, $part_quantity, $item_name, $line_notes, $price, $uom, $req_del_date, 0, 0, $part_weight);
//             }
        }
        if (isset($_POST['chk_' . $current_component]))
            $so->add_to_order($so->lines_on_order, $item_code, $part_quantity, $item_name, $warpnweft.$line_notes, $price, $uom, $req_del_date, 0, 0, $part_weight);
    }
    
    if (isset($_SESSION['BATCH_SO']))
        unset ($_SESSION['BATCH_SO']);
        
    $_SESSION['BATCH_SO'] = $so;
    return true;
}

// ----------------------------------------------------------------------------------------
// $selected_so = null;
// if (isset($_GET['SalesOrder'])) {
//     unset($_SESSION['SONumber']);
//     $selected_so= $_GET['SalesOrder'];
//     $_SESSION['SONumber'] = $selected_so;
// } elseif (isset($_SESSION['SONumber'])) {
//     $selected_so= $_SESSION['SONumber'];
// }

//----------------------------------------------------------------------------------------
// if (isset($_POST['CreatePO']))
// {
//     create_purchase_order($selected_so);
//     $Ajax->activate('_page_body');
// }
// //----------------------------------------------------------------------------------------
// if (isset($_POST['CreateSO']))
// {
//     create_service_order($selected_so);
//     $Ajax->activate('_page_body');
// }
//---------------------------------------------------------------------------------------------

hidden('sales_order');

display_so_summary($selected_so);

display_heading(_("Order Line Items"));
display_order_lines_for_selection($selected_so);

display_datasheet_lines_for_selection($selected_so);


echo (br(1));
// ---------------------------------------------------------------------------------------------

start_table();
start_row();
submit_cells('CreatePO', _("New Purchase Order"));
submit_cells('CreateSO', _("New Service Order"));
end_row();
end_table();

// ---------------------------------------------------------------------------------------------

if (! @$_GET['popup']) {
    end_form();
    end_page();
}
?>