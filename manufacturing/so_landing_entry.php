<?php
/*
 * 01092017::Added - Ticket#393: Multi Step GRN for Service Order
 * 13092017::Ticket#407: Add notes in Landing for Purchase Order and Service Order
 * 15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
 * 27102017::Ticket#456: Consolidate Inventory specific actions into inventory module
 * 06112017::Ticket#466: Print landing report (in pass), Service order release (out pass) immediately after executing the action
*/
$page_security = 'SA_LANDING_SO';
$path_to_root="../";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");

include_once($path_to_root . "/reporting/includes/reporting.inc");

if (!@$_GET['popup'])
{
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 500);
        if ($use_date_picker)
            $js .= get_js_date_picker();
            page(_($help_context = "Landing against Service Order#" . $_GET['SONumber']), false, false, "", $js);
}

simple_page_mode(true);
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
    function location($row)
    {
        $location = get_location_name($row["loc_code"]);
        return $location;
    }
    function item_code($row)
    {
        return $row["item_code"];
    }
    function description($row)
    {
        return $row["description"];
        //return "(" . $row['stock_code'] . ")" . $row["description"]; // Not working, since stock_code is not available
    }
    function category($row)
    {
        $so_detail_info = get_so_item($row['po_detail_item']);
        
        return $so_detail_info["categoryname"];
    }
    function units($row)
    {
        $so_detail_info = get_so_item($row['po_detail_item']);
        
        return $so_detail_info["units"];
    }
    function qty_landed($row)
    {
        return $row["qty_landed"];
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
    
    function view_controls($so_number)
    {
        global $selected_id;
        
        display_heading("Previous Deliveries");
        
        $sql = get_sql_for_landed_so_items($so_number);
//         $th = array(_("Item Code"), _("Description"), _("Category"), _("Comments"), _("Ordered"), _("Units"), _("Received"),_("Weight(Kg)"),
//                 _("Outstanding"), _("This Delivery"), _("Weight(Kg)"), _("Price"), _("Total"));
        
        $cols = array(
                _("Landing#") => array('fun'=>'landing_order'),
                //_("Supplier") => array('fun'=>'supplier'),
                _("Landed By") => array('fun'=>'landed_by'),
                _("Date") => array('fun'=>'landing_date', 'type'=>'date'),
                _("Into Location") => array('fun'=>'location'),
                _("Item") => array('fun'=>'description'),
                _("Category") => array('fun'=>'category'),
                _("Landed Qty") => array('fun'=>'qty_landed', 'type'=>'qty'),
                _("Approved Qty") => array('fun'=>'qty_approved', 'type'=>'qty'),
                _("Unit") => array('fun'=>'units'),
                // _("Approved") => array('fun'=>'qty_approved'),
                _("Kg Landed") => array('fun'=>'wt_landed', 'type'=>'qty'),
                _("Kg Approved") => array('fun'=>'wt_approved', 'type'=>'qty'),
               // _("Approved (Kg)") => array('fun'=>'wt_approved'),
                _("Status") => array('fun'=>'approved'),
                _("Notes") => array('fun'=>'notes')
        );
        $table =& new_db_pager('orders_tbl', $sql, $cols);
        $table->width = "95%";
        display_db_pager($table);
        
    }
    //---------------------------------------------------------------------------------------------
    
    
    function display_so_info($order_no)
    {
        $order = get_so_info($order_no);
        start_table(TABLESTYLE, "width=80%");
        
        $_POST['supplier'] = $order["supplier_id"];
        
        start_row();
        label_cells(_("Order#"), $order['order_no'], "class='tableheader2'");
        label_cells(_("Reference"), $order['reference'], "class='tableheader2'");
        
        label_cells(_("Supplier"), $order['supp_name'], "class='tableheader2'");
        
        label_cells(_("Order Date"), sql2date($order['ord_date']), "class='tableheader2'");
        label_cells(_("Required By"), sql2date($order['required_by']), "class='tableheader2'");
        
        end_row();
        start_row();
        label_cells(_("Deliver Into Location"), get_location_name($order['into_stock_location']), "class='tableheader2'");
        
        label_cells(_("Project"), get_dimension_string($order['dimension_id']), "class='tableheader2'", "colspan=7");
        //label_cells(_("Order Comments"), $po->Comments, "class='tableheader2'", "colspan=3");
        end_row();
        end_table(1);
    }
    
    //15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
    function display_so_details($order_no)
    {
        $order = get_so_info($order_no);
        $result = get_so_items($order_no);
        
        start_table(TABLESTYLE, "width=70%");
        start_row();
        supplier_list_cells(_("Landing By"), 'dellivered_by', $order['supplier_id']);
        locations_list_cells(_("Into Location"), 'location', $order['into_stock_location']);
        date_cells(_("Landed Date"), 'landed_on');
        end_row();
        
        start_row();
        textarea_cells(_("Memo"), 'Comments', null, 40, 2);
        end_row();
        
        end_table(1);
        
        div_start('code_table');
        start_table(TABLESTYLE, "width=60%");
        
        $th = array(_("Item Code"), _("Item"), _("Category"), _("Ordered Quantity"), _("Unit"),_("Landed & Approved"), _("Pending Approval"), _("This Delivery"), _("Ordered Weight"), _("Landed & Approved Weight"), _("Pending Approval"), _("This Delivery(Kg)"), );
        
        table_header($th);
        
        $k = $j = 0; //row colour counter
        
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);
            
            //label_cell($myrow["item_code"]);
            view_stock_status_cell($myrow["item_code"], $myrow["item_code"]);
            
            $item_info = get_item($myrow["item_code"]);
            
            label_cell($item_info['description']);
            label_cell($item_info['category_description']);
            
            qty_cell($myrow["quantity_ordered"], $dec);
            label_cell($item_info["units"]);
            
            qty_cell($myrow["quantity_received"], $dec);
            
            $qty_pending_approval = get_po_qty_landed_pending_approval($order_no, $myrow['so_detail_item']);
            
            qty_cell($qty_pending_approval, $dec);//Pending approval
            
            //$qty_outstanding = $myrow["quantity_ordered"] - $myrow["quantity_received"];
            //$is_landable = is_so_landable($order_no, $myrow['so_detail_item'], $myrow["quantity_ordered"]);
            
            if ($myrow["quantity_received"] + $qty_pending_approval < $myrow["quantity_ordered"])
                qty_cells(null, 'qty_' . $myrow["so_detail_item"],number_format2(0, $dec),"align=right", null, $dec);
            else 
                label_cell('');
            
            qty_cell($myrow["unit_weight_ordered"], $dec);
            qty_cell($myrow["unit_weight_received"], $dec);
            
            qty_cell(get_so_wht_landed_pending_approval($order_no, $myrow['so_detail_item']), $dec);
            
            if ($myrow["quantity_received"] + $qty_pending_approval < $myrow["quantity_ordered"])
                qty_cells(null, 'wht_' . $myrow["so_detail_item"],number_format2(0, $dec),"align=right", null, $dec);
            else 
                label_cell('');
            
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
        submit_center('AddLanding', _("Add Landing"), true, '', 'default');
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
    
    //----------------------------------------------------------------------------------------
    if (isset($_POST['AddLanding']))
    {
        //Check if a Purchase Order is selected
        if ($_SESSION['SONumber'] != null && $_SESSION['SONumber'] != 0)
        {
            //Iterate through the landing list and check if atleast one item has quantity greater than zero, else backout
            $result = get_so_items($_SESSION['SONumber']);
            $available = false;
            while ($myrow = db_fetch($result))
            {
                if ($_POST['qty_' . $myrow["so_detail_item"]] > 0) $available = true;
            }
            
            if (!$available) display_error( _("Please enter atleast one landing."));
            else {
                $result= get_so_items($_SESSION['SONumber']);
                $soinfo = get_so_info($_SESSION['SONumber']);
                
                $delivered_by = $_POST['dellivered_by'];
                $landed_on= $_POST['landed_on'];
                $next_landing_no = get_next_landing_no();
                while ($myrow = db_fetch($result))
                {
                    if ($_POST['qty_' . $myrow["so_detail_item"]] > 0)
                    {
                        $item_info = get_item($myrow["item_code"]);
                        add_so_landed_item($next_landing_no, $_SESSION['SONumber'], $soinfo['supplier_id'], $delivered_by, $landed_on,
                                $_POST['location'], $myrow["so_detail_item"], $item_info['description'], input_num('qty_' . $myrow["so_detail_item"]),
                                input_num('wht_' . $myrow["so_detail_item"]), $_POST['Comments']);
                    }
                }
                //display_notification(_("Successfully added landing."));
                
                display_notification_centered(sprintf(_('Landing Details # %d has been added.'),$next_landing_no));
                
                display_note(print_document_link($next_landing_no, _("Landing Report"), true, ST_PURCHORDER));
                
                unset($_POST);
                $Ajax->activate('_page_body');
            }
            
        } else {
            display_error( _("Please Select a Service Order."));
        }
    }
    //---------------------------------------------------------------------------------------------
    
    
    hidden('supplier');
    
    //error_log(sprintf(_("YIS::landing_entry.php::main()::Selected PO::: %s"), $selected_so));
    display_so_info($selected_so);
    display_so_details($selected_so);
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