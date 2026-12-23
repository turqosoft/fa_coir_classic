<?php
/**********************************************************************
 Added::18042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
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

if (isset($_GET['ReturnDeliveryNumber']))
{
    $selected_id = $_GET['ReturnDeliveryNumber'];
    $_POST['delivery_number'] = $_GET['ReturnDeliveryNumber'];
    $page_title = "Return Delivery#". $_GET['ReturnDeliveryNumber'] . " against Service Order#" . $_GET['SONumber'];
}
 else {
    $page_title = "Return against Materials Delivery List for Service Order#" . $_GET['SONumber'];
}
if (isset($_GET['SONumber']))
{
    $selected_so = $_GET['SONumber'];
    $_POST['so_number'] = $_GET['SONumber'];
}

page(_($help_context = $page_title), false, false, "", $js);


simple_page_mode(true);

if (isset($_GET['AddedID']))
{
    $delivery_number = $_GET['AddedID'];
    $trans_type = ST_SOISSUE;
    
    display_notification_centered(_("Delivery Return has been processed."));
    
    display_note(get_trans_view_str($trans_type, $delivery_number, _("&View this Delivery Return")), 1);
    
    display_note(print_document_link($delivery_number, _("Delivery Return Report"), true, ST_SOISSUE), 0, 1);
    
    hyperlink_no_params("$path_to_root/inventory/inquiry/so_release_material_detail_list.php", _("Select a different delivery for return."));
    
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
    function view_controls($so_number, $stock_id)
    {
        display_heading("Previous Deliveries");
        
        $sql = get_sql_for_so_delivered_items($so_number, false, $stock_id);
        
        $cols = array(
                _("Item") => array('fun'=>'description'),
                _("Category") => array('fun'=>'category'),
                _("Issue#") => array('fun'=>'issue_no'),
                _("Issue") => array('fun'=>'issue'),
                _("Issue Date") => array('fun'=>'issue_date'),
                _("For Item") => array('fun'=>'for_item'),
                _("Location") => array('fun'=>'location'),
                _("Del#") => array('fun'=>'del_no'),
                _("Del/Return Date") => array('fun'=>'date_delivered', 'type'=>'date'),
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
        //$_POST['return_date'] = sql2date($delivery['date_delivered']);
        $_POST['to_location'] = $delivery['loc_code'];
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
    locations_list_cells(_("To Location"), 'to_location');
    
    date_cells(_("Return Date"), 'return_date', "class='tableheader2'",
            "colspan=2");
    textarea_cells(_("Memo"), 'Comments', null, 40, 2);
    end_row();
    
    end_table(1);
}

function display_so_issue_materials_for_return($delivery_no=0, $stock_id=0)
{
    //$result = get_so_issue_materials($order_no);
    $result = get_so_deliveries($delivery_no, $stock_id);
    
    start_table(TABLESTYLE, "width=80%");
    
//     $th = array(_("Item Code"), _("Item"), _("Category"), _("Issue Qty."), _("Unit"), _("Issue Date"), _("Issue#"), _("For Item"), 
//             _("Delivered Qty."), _("Balance Qty."), _("This Return"), _("Issued Wht."), _("Delivered Wht."), _("Balance Wht."), 
//             _("This Return(Kg)"), );
    $th = array(_("Item Code"), _("Item"), _("Category"), 
            _("Delivered Qty."), _("Unit"), _("This Return"), _("Delivered Wht."),
            _("This Return(Kg)"), );
    
    table_header($th);
    
    $k = $j = 0; //row colour counter
    
    while ($myrow = db_fetch($result))
    {
        //$_POST['qty_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]] = $myrow['qty_delivered'];
       // $_POST['wht_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]] = $myrow['weight_delivered'];
        
        
        alt_table_row_color($k);
        view_stock_status_cell($myrow["stock_id"], $myrow["stock_id"]);
        
        $item_info = get_item($myrow["stock_id"]);
        
        label_cell($item_info['description']);
        label_cell($item_info['category_description']);
        
        hidden('qty_delivered_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"], $myrow["qty_delivered"]);
        qty_cell($myrow["qty_delivered"], $dec);
        label_cell($item_info["units"]);
        if ($myrow['qty_delivered'] > 0 and $myrow['stock_id'] == $stock_id)
        {
            qty_cells(null, 'qty_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"],number_format2(0, $dec),"align=right", null, $dec);
        } else {
            label_cell('');
        }
        
        hidden('unit_weight_delivered' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"], $myrow["unit_weight_delivered"]);
        qty_cell($myrow["unit_weight_delivered"], $dec);
        
        //qty_cell($issued_weight - $myrow["unit_weight_delivered"], $dec);
        
        if ($myrow['weight_delivered'] > 0)
        {
            qty_cells(null, 'wht_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"],number_format2(0, $dec),"align=right", null, $dec);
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
    submit_center('ProcessReturn', _("Process Return"), true, '', 'default');
}
    
    //----------------------------------------------------------------------------------------
    $selected_so = null;
    if (isset($_GET['ReturnDeliveryNumber']))
    {
        unset($_SESSION['ReturnDeliveryNumber']);
        unset($_SESSION['ReturnStockId']);
        $selected_delivery_no = $_GET['ReturnDeliveryNumber'];
        $selected_stock_id = $_GET['stock_id'];
        $_SESSION['ReturnDeliveryNumber'] = $selected_delivery_no;
        $_SESSION['ReturnStockId'] = $selected_stock_id;
    } elseif(isset($_SESSION['ReturnDeliveryNumber']))
    {
        $selected_delivery_no = $_SESSION['ReturnDeliveryNumber'];
        $selected_stock_id = $_SESSION['ReturnStockId'];
    }
    
    if (isset($_POST['ProcessReturn']))
    {
        if ($_SESSION['ReturnDeliveryNumber'] != null && $_SESSION['ReturnDeliveryNumber'] != 0)
        {
            $available = false;
            $negative = false;
            $result = get_so_deliveries($_SESSION['ReturnDeliveryNumber'], $_SESSION['ReturnStockId']);
            while ($myrow = db_fetch($result))
            {
                //Check if atleast one quantity is non-zero
                if ($_POST['qty_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]] > 0) $available = true;
                
                if ($_POST['qty_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]] < 0 || $_POST['wht_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]] < 0)
                {
                    $negative = true;
                    set_focus('qty_' . $myrow["id"]);
                }
                
                //Check if returning more than released quantity
                if ($_POST['qty_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]] > 
                    $_POST['qty_delivered_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]])
                {
                    $returning_more = true;
                    set_focus('qty_' . $myrow["id"]);
                }
            }
            if ($negative) display_error( _("Negative quantity not allowed."));
            else if ($returning_more) display_error( _("Cannot return more than released quantity."));
            else if (!$available) display_error( _("Please enter quantity for atleast one delivery."));
            else {
                begin_transaction();
                
                $delivery_number = add_service_order_delivery_return($_POST['so_number'], ST_SOISSUE, $_POST['to_location'], $_POST['return_date'], $_POST['Comments']);
                $result = get_so_deliveries($_SESSION['ReturnDeliveryNumber'], $_SESSION['ReturnStockId']);
                while ($myrow = db_fetch($result))
                {
                    if ($_POST['qty_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]] > 0)
                    {
                        add_service_order_delivery_return_details($_POST['so_number'], $delivery_number, $myrow["issue_detail_no"], $myrow["stock_id"], $_POST['to_location'], input_num('qty_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]), input_num('wht_' . $myrow["id"] . $myrow["delivery_no"] . $myrow["issue_detail_no"]), $_POST['return_date']);
                    }
                }
                commit_transaction();
                
                unset($_SESSION['ReturnDeliveryNumber']);
                unset($_SESSION['ReturnStockId']);
                meta_forward($_SERVER['PHP_SELF'], "AddedID=".$delivery_number);
                
            }
        }
    }
    
    //----------------------------------------------------------------------------------------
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
    hidden('so_number');
    hidden('stock_id');
    
    display_so_info($_GET['SONumber'], $_GET['ReturnDeliveryNumber']);
    //display_so_issue_materials_for_return($_GET['SONumber'], $_GET['ReturnDeliveryNumber'], $_GET['stock_id']);
    display_so_issue_materials_for_return($_GET['ReturnDeliveryNumber'], $_GET['stock_id']);
    
    
    echo(br(1));
    //---------------------------------------------------------------------------------------------
    div_start('landings');
    view_controls($_GET['SONumber'], $_GET['stock_id']);
    div_end();
    
    //---------------------------------------------------------------------------------------------
    
    if (!@$_GET['popup'])
    {
        end_form();
        end_page();
    }
    ?>