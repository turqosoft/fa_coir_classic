<?php
/**********************************************************************
    Copyright (C) YIS.
    New::12082017:Ticket#353 - New outstanding sales order inquiry
    30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
    15022018::Ticket#592: Show Purchase Order/Service Order/Work Order details in Quick View of Min. Sales Order
    13102017::Ticket#865: New Report - Material Requirement Report(MRP) - v2
    06032019::Ticket#1025: View Sales order not show all PO details
***********************************************************************/

$page_security = 'SA_PURCHASEFORSALES';
$path_to_root = "../..";
include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

include_once($path_to_root . "/includes/current_user.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");


$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 600);

if ($_GET['trans_type'] == ST_SALESQUOTE)
{
	page(_($help_context = "View Sales Quotation"), true, false, "", $js);
	display_heading(sprintf(_("Sales Quotation #%d"),$_GET['trans_no']));
}
else
{
	page(_($help_context = "View Sales Order"), true, false, "", $js);
	display_heading(sprintf(_("Sales Order #%d"),$_GET['trans_no']));
}

if (isset($_SESSION['View']))
{
	unset ($_SESSION['View']);
}

$_SESSION['View'] = new Cart($_GET['trans_type'], $_GET['trans_no']);

start_table(TABLESTYLE2, "width=95%", 5);

// if ($_GET['trans_type'] != ST_SALESQUOTE)
// {
// 	echo "<tr valign=top><td>";
// 	display_heading2(_("Order Information"));
// 	echo "</td></tr>";
// }
if ($_GET['trans_type'] != ST_SALESQUOTE)
{
    echo "<tr valign=top><td>";
    display_heading2(_("Order Information"));
    echo "</td><td>";
    display_heading2(_("PO/WO/SO"));
    echo "</td></tr>";
}


echo "<tr valign=top><td>";

start_table(TABLESTYLE, "width=95%");
start_row();
label_cells(_("Customer Order Ref."), $_SESSION['View']->cust_ref, "class='tableheader2'", "colspan=3");
end_row();
start_row();
label_cells(_("Ordered On"), $_SESSION['View']->document_date, "class='tableheader2'");
if ($_GET['trans_type'] == ST_SALESQUOTE)
	label_cells(_("Valid until"), $_SESSION['View']->due_date, "class='tableheader2'");
else
	label_cells(_("Requested Delivery"), $_SESSION['View']->due_date, "class='tableheader2'");
end_row();
start_row();
label_cells(_("Deliver From Location"), $_SESSION['View']->location_name, "class='tableheader2'", "colspan=3");
end_row();

label_row(_("Reference"), $_SESSION['View']->reference, "class='tableheader2'", "colspan=3");
label_row(_("Comments"), $_SESSION['View']->Comments, "class='tableheader2'", "colspan=3");
$dimension_string = get_dimension_string($_SESSION['View']->dimension_id);
if (!$dimension_string)
    $dimension_string = "NIL";


label_row(_("Project"), $dimension_string, "class='tableheader2'", "colspan=3");
end_table();

if ($_GET['trans_type'] != ST_SALESQUOTE)
{
    echo "</td><td valign='top'>";
    
    /*
     * Show associated Purchase Order Details
     */
    start_table(TABLESTYLE);
    display_heading2(_("Purchase Orders"));
    $th = array(_("#"), _("Ref"), _("Date"), _("Total"));
    table_header($th);
    
    if ($result = get_sales_associated_documents(ST_PURCHORDER, $_GET['trans_no'])) {
        $k = 0;
        $po_total = 0;
        while ($po_row = db_fetch($result))
        {
            alt_table_row_color($k);
            
            $this_total = $po_row["total"] + $po_row["charges"]  + $po_row["service_charge"] + $po_row["passing_charge"] + $po_row["freight_cost"] + $po_row["roundoff"];
            $po_total+= $this_total;
            
            label_cell(get_trans_view_str(ST_PURCHORDER, $po_row["order_no"]));
            label_cell($po_row["reference"]);
            label_cell(sql2date($po_row["ord_date"]));
            amount_cell($this_total);
            end_row();
        }
        
    }
    
    label_row(null, price_format($po_total), " ", "colspan=4 align=right");
    end_table();
    
    /*
     * Show service order details
     */
    start_table(TABLESTYLE);
    display_heading2(_("Service Orders"));
    $th = array(_("#"), _("Ref"), _("Date"), _("Total"));
    table_header($th);
    
    if ($result = get_sales_associated_documents(ST_SERVICEORDER, $_GET['trans_no'])) {
        $k = 0;
        $total = 0;
        while ($row = db_fetch($result))
        {
            alt_table_row_color($k);
            
            $this_total = $row["total"];
            $total+= $this_total;
            
            label_cell(get_trans_view_str(ST_SERVICEORDER, $row["order_no"]));
            label_cell($row["reference"]);
            label_cell(sql2date($row["ord_date"]));
            amount_cell($this_total);
            end_row();
        }
        
    }
    
    label_row(null, price_format($total), " ", "colspan=4 align=right");
    
    end_table();
    
    /*
     * Show work order details
     */
    start_table(TABLESTYLE);
    display_heading2(_("Work Orders"));
    $th = array(_("#"), _("Ref"), _("Date"), _("Quantity"));
    table_header($th);
    
    if ($result = get_sales_associated_documents(ST_WORKORDER, $_GET['trans_no'])) {
        $k = 0;
        $total_units = 0;
        while ($row = db_fetch($result))
        {
            alt_table_row_color($k);
            
            $this_total = $row["units_reqd"] ;
            $total_units+= $this_total;
            
            label_cell(get_trans_view_str(ST_WORKORDER, $row["id"]));
            label_cell($row["wo_ref"]);
            label_cell(sql2date($row["date_"]));
            qty_cell($this_total);
            end_row();
        }
        
    }
    
    label_row(null, price_format($total_units), " ", "colspan=4 align=right");
    end_table();
    echo "</td></tr>";
    end_table();
}


function show_notes($trans_type, $trans_no)
{
    $result = get_cust_trans_notes($trans_no, $trans_type);
    
    display_heading2(_("Notes"));
    
    start_table(TABLESTYLE, "width=60%");
    $th = array(_("Sl#"), _("Notes"), _("Added On"), _("By"));
    
    table_header($th);
    $k = 0;
    
    while ($myrow = db_fetch($result))
    {
    
        alt_table_row_color($k);
    
        label_cell($myrow["id"]);
        label_cell($myrow["notes"]);
        label_cell(sql2date($myrow["notes_date"]));
        $user_info = get_user($myrow["created_user_id"]);
        $user_name = $user_info["real_name"];
        label_cell($user_name);
        end_row();
    }
    
    end_table(1);
}

//09102017::Ticket#441: Sales Order based project report similar to Dimension Detailed report
function show_purchase_order_details($trans_type, $trans_no)
{
    //$result = get_cust_trans_notes($trans_no, $trans_type);
    $result = get_po_details_against_sales_order($trans_no);
    
    display_heading2(_("Purchase Order Details"));
    
    start_table(TABLESTYLE, "width=80%");
    $th = array(_("Order#"), _("Ref."), _("Supplier"), _("Date"), _("Required By"), _("Location"), _("Item"), _("Qty"), _("Weight"), _("Price"), _("Received"), _("Invoiced"));
    
    table_header($th);
    $k = 0;
    
    while ($myrow = db_fetch($result))
    {
        
        alt_table_row_color($k);
        
        label_cell($myrow["order_no"]);
        label_cell($myrow["reference"]);
        $supplier = get_supplier($myrow["supplier_id"]);
        label_cell($supplier['supp_name']);
        label_cell(sql2date($myrow["ord_date"]));
        label_cell(sql2date($myrow["required_by"]));
        label_cell($myrow["into_stock_location"]);
        label_cell("(" . $myrow["item_code"] . ")" . $myrow["description"]);
        qty_cell($myrow["quantity_ordered"], false, $dec);
        qty_cell($myrow["unit_weight_ordered"], false, $dec);
        qty_cell($myrow["unit_price"], false, $dec);
        qty_cell($myrow["quantity_received"], false, $dec);
        qty_cell($myrow["qty_invoiced"], false, $dec);
        
        $user_info = get_user($myrow["created_user_id"]);
        $user_name = $user_info["real_name"];
        //label_cell($user_name);
        end_row();
    }
    
    end_table(1);
}

//09102017::Ticket#441: Sales Order based project report similar to Dimension Detailed report
//09012018::Ticket#549: Quick view of sales order - Service order details table - wrong supplier column values
//18012018::Ticket#555: Service order - total ordered quantity wrong
function show_service_order_details($trans_type, $trans_no)
{
    //$result = get_cust_trans_notes($trans_no, $trans_type);
    $result = get_so_details_against_sales_order($trans_no);
    
    display_heading2(_("Service Order Details"));
    
    start_table(TABLESTYLE, "width=80%");
    $th = array(_("Order#"), _("Ref."), _("Supplier"), _("Date"), _("Required By"), _("Location"), _("Item"), _("Qty"), _("Weight"), _("Price"), _("Received"), _("Invoiced"));
    
    table_header($th);
    $k = 0;
    
    while ($myrow = db_fetch($result))
    {
        
        alt_table_row_color($k);
        
        label_cell($myrow["order_no"]);
        label_cell($myrow["reference"]);
        $supplier = get_supplier($myrow["supplier_id"]);
        label_cell($supplier['supp_name']);
        label_cell(sql2date($myrow["ord_date"]));
        label_cell(sql2date($myrow["required_by"]));
        label_cell($myrow["into_stock_location"]);
        label_cell("(" . $myrow["item_code"] . ")" . $myrow["description"]);
        qty_cell($myrow["quantity_ordered"], false, $dec);
        qty_cell($myrow["unit_weight_ordered"], false, $dec);
        qty_cell($myrow["unit_price"], false, $dec);
        qty_cell($myrow["quantity_received"], false, $dec);
        qty_cell($myrow["qty_invoiced"], false, $dec);
        
        $user_info = get_user($myrow["created_user_id"]);
        $user_name = $user_info["real_name"];
        //label_cell($user_name);
        end_row();
    }
    
    end_table(1);
}

//09102017::Ticket#441: Sales Order based project report similar to Dimension Detailed report
function show_work_order_details($trans_type, $trans_no)
{
    $result = get_wo_details_for_sales_order($trans_no);
    
    display_heading2(_("Work Order Details"));
    
    start_table(TABLESTYLE, "width=80%");
    $th = array(_("Work Order#"), _("Ref#"), _("Date"), _("Required By"), _("Location"), _("Item"), _("Qty"), _("Units"), _("Produced"));
    
    table_header($th);
    $k = 0;
    
    while ($myrow = db_fetch($result))
    {
        
        alt_table_row_color($k);
        
        label_cell($myrow["woid"]);
        label_cell($myrow["wo_ref"]);
        label_cell(sql2date($myrow["wodate"]));
        label_cell(sql2date($myrow["required_by"]));
        label_cell($myrow["loc_code"]);
        $item_info = get_item($myrow["stock_id"]);
        label_cell("(" . $myrow["stock_id"] . ")" . $item_info["description"]);
        qty_cell($myrow["units_reqd"], false, $dec);
        label_cell($item_info["units"]);
        qty_cell($myrow["produced_quantity"], false, $dec);
        
        end_row();
    }
    
    end_table(1);
}

//13102017::Ticket#865: New Report - Material Requirement Report(MRP) - v2
function show_mrp($trans_type, $trans_no)
{
    display_heading2(_("Material Requirements"));
    global  $datasheet_types;
    $current_item_class = null;
    $current_component = null;
    
    $required_quantity = 0;
    $ordered_quantity = 0;
    $received_quantity = 0;
    
    $required_weight = 0;
    $ordered_weight = 0;
    $received_weight = 0;
    
    $sales_order_requirements = get_sales_order_requirements($trans_no);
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
                        _("Unit")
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
                        //error_log(sprintf(_("Unit Weight:: %s -- total_quantity:: %s -- quantity:: %s"), $item_info['unit_weight'], $datasheet_item['total_quantity'], $datasheet_item['quantity']));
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
            }
        }
        //Print the last component
        print_current_component_details($current_component, $required_quantity, $ordered_quantity, $received_quantity, $required_weight, $ordered_weight, $received_weight);
    }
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
    end_row();
    
}

echo "<center>";
if ($_SESSION['View']->so_type == 1)
	display_note(_("This Sales Order is used as a Template."), 0, 0, "class='currentfg'");
display_heading2(_("Line Details"));

start_table(TABLESTYLE, "colspan=9 width=95%");
$th = array(_("Marks"), _("Item Code"), _("Image"),_("Item Description"), _("Category"), _("SlNo"), _("Package"),_("Package Unit"), _("Quantity"), 
        _("Unit"), _("Total Quantity"), _("Quantity Stuffed"),
	_("Quantity Delivered"));
table_header($th);

$k = 0;  //row colour counter

foreach ($_SESSION['View']->line_items as $stock_item) {

    if ($stock_item->package_quantity != 0) {
    	$line_total = round2($stock_item->quantity * $stock_item->package_quantity * $stock_item->price * (1 - $stock_item->discount_percent),
    	   user_price_dec());
    } else {
        $line_total = round2($stock_item->quantity * $stock_item->price * (1 - $stock_item->discount_percent),
                user_price_dec());
    }

	alt_table_row_color($k);

	//Comment::YIS::Modified::13092014::Added Marks
	label_cell($stock_item->marks);
	label_cell($stock_item->stock_id);
	
	$image = company_path(). "/images/" . item_img_name($stock_item->stock_id) . ".jpg";
	if (file_exists($image))
	{
	    $stock_img_link = "<img id='item_img' alt = '[".$stock_item->stock_id.".jpg".
	            "]' src='".company_path().'/images/'.item_img_name($stock_item->stock_id).
	            ".jpg?nocache=".rand()."'"." height='100' border='0'>";
	    label_cell($stock_img_link);
	} else {
	    label_cell("No Image");
	}
	
	label_cell($stock_item->item_description);
	label_cell($stock_item->category_description);
	label_cell($stock_item->slno);
	$dec = get_qty_dec($stock_item->stock_id);
	
	qty_cell($stock_item->package_quantity, false, $dec);
	label_cell($stock_item->packages);
	
	qty_cell($stock_item->quantity, false, $dec);
	label_cell($stock_item->units);
	
	qty_cell(($stock_item->package_quantity > 0 ? $stock_item->package_quantity * $stock_item->quantity: $stock_item->quantity), false, get_qty_dec($myrow2["stock_id"]));

	qty_cell(($stock_item->package_quantity_stuffed> 0 ? $stock_item->package_quantity_stuffed * $stock_item->qty_stuffed: $stock_item->qty_stuffed), false, get_qty_dec($myrow2["stock_id"]));
	
	qty_cell(($stock_item->package_quantity_done > 0 ? $stock_item->package_quantity_done* $stock_item->qty_done: $stock_item->qty_done), false, $dec);
	end_row();
}

end_table(2);

show_purchase_order_details($_GET['trans_type'], $_GET['trans_no']);
show_service_order_details($_GET['trans_type'], $_GET['trans_no']);
show_work_order_details($_GET['trans_type'], $_GET['trans_no']);
show_mrp($_GET['trans_type'], $_GET['trans_no']);

end_page(true, false, false, $_GET['trans_type'], $_GET['trans_no']);

?>
