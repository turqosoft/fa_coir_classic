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
 * YIS::Modified::08062016::Handle service charge
 * YIS::Modified::17102016::#88 - Ability to add notes to sales & Purchase transactions
 * 06032017::Show dimension
 * 25032017::Show item image
 * 13062017::Ticket#301-Handle assortment packages in Sales Orders
 * 19062017::Ticket#307: Show total quantity in View Sales Order
 * 20072017::Ticket#341: Show total quantity in view sales transactions by combining packag qty and qty
 * 07092017::Ticket#397: Associate Work Order with Sales Order - Show PO details/wo details/so details associated with this sales order
 * 01102017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery - Show stuffed quantity in a column.
 * 09102017::Ticket#441: Sales Order based project report similar to Dimension Detailed report
 * 26102017::Ticket#453: New Sales Order status Inquiry
 * 18012018::Ticket#555: Service order - total ordered quantity wrong
 * 13102018::Ticket#865: New Report - Material Requirement Report(MRP) - v2 - New section for MRP for an order
 * 06032019::Ticket#1025: View Sales order not show all PO details
 * 25102019::Feature#101::v3 Enhancement - Packing & Stuffing - Show stuffing order details
 */

$page_security = 'SA_SALESTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

include_once($path_to_root . "/includes/current_user.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/sto_db.inc");

include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");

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

start_table(TABLESTYLE2, "width=98%", 5);

if ($_GET['trans_type'] != ST_SALESQUOTE)
{
	echo "<tr valign=top><td>";
	display_heading2(_("Order Information"));
	echo "</td><td>";
	display_heading2(_("Deliveries"));
	echo "</td><td>";
	display_heading2(_("Invoices/Credits"));
	echo "</td><td>";
	display_heading2(_("PO/WO/SO"));
	echo "</td></tr>";
}

echo "<tr valign=top><td>";

start_table(TABLESTYLE, "width=95%");
label_row(_("Customer Name"), $_SESSION['View']->customer_name, "class='tableheader2'",
	"colspan=3");
start_row();
label_cells(_("Customer Order Ref."), $_SESSION['View']->cust_ref, "class='tableheader2'");
label_cells(_("Deliver To Branch"), $_SESSION['View']->deliver_to, "class='tableheader2'");
end_row();
start_row();
label_cells(_("Ordered On"), $_SESSION['View']->document_date, "class='tableheader2'");
if ($_GET['trans_type'] == ST_SALESQUOTE)
	label_cells(_("Valid until"), $_SESSION['View']->due_date, "class='tableheader2'");
else
	label_cells(_("Requested Delivery"), $_SESSION['View']->due_date, "class='tableheader2'");
end_row();
start_row();
label_cells(_("Order Currency"), $_SESSION['View']->customer_currency, "class='tableheader2'");
label_cells(_("Deliver From Location"), $_SESSION['View']->location_name, "class='tableheader2'");
end_row();

label_row(_("Payment Terms"), $_SESSION['View']->payment_terms['terms'], "class='tableheader2'", "colspan=3");
label_row(_("Delivery Address"), nl2br($_SESSION['View']->delivery_address),
	"class='tableheader2'", "colspan=3");
label_row(_("Reference"), $_SESSION['View']->reference, "class='tableheader2'", "colspan=3");
label_row(_("Telephone"), $_SESSION['View']->phone, "class='tableheader2'", "colspan=3");
label_row(_("E-mail"), "<a href='mailto:" . $_SESSION['View']->email . "'>" . $_SESSION['View']->email . "</a>",
	"class='tableheader2'", "colspan=3");
label_row(_("Comments"), $_SESSION['View']->Comments, "class='tableheader2'", "colspan=3");
$dimension_string = get_dimension_string($_SESSION['View']->dimension_id);
if (!$dimension_string)
    $dimension_string = "NIL";


label_row(_("Project"), $dimension_string, "class='tableheader2'", "colspan=3");
		/*
		 * YIS::Custom fields added for Taj to store transportation details
		 */
label_row(_("Misc"), $_SESSION['View']->Misc, "class='tableheader2'", "colspan=3");
end_table();

if ($_GET['trans_type'] != ST_SALESQUOTE)
{
	echo "</td><td valign='top'>";

	start_table(TABLESTYLE);
	display_heading2(_("Delivery Notes"));


	$th = array(_("#"), _("Ref"), _("Date"), _("Total"));
	table_header($th);

	$dn_numbers = array();
	$delivery_total = 0;

	if ($result = get_sales_child_documents(ST_SALESORDER, $_GET['trans_no'])) {

		$k = 0;
		while ($del_row = db_fetch($result))
		{

			alt_table_row_color($k);
			$dn_numbers[] = $del_row["trans_no"];
			$this_total = $del_row["ov_freight"]+ $del_row["ov_amount"] + $del_row["ov_freight_tax"]  + $del_row["ov_gst"] ;
			$delivery_total += $this_total;

			label_cell(get_customer_trans_view_str($del_row["type"], $del_row["trans_no"]));
			label_cell($del_row["reference"]);
			label_cell(sql2date($del_row["tran_date"]));
			amount_cell($this_total);
			end_row();
		}
	}

	label_row(null, price_format($delivery_total), " ", "colspan=4 align=right");

	end_table();
	echo "</td><td valign='top'>";

	start_table(TABLESTYLE);
	display_heading2(_("Sales Invoices"));

	$th = array(_("#"), _("Ref"), _("Date"), _("Total"));
	table_header($th);

	$inv_numbers = array();
	$invoices_total = 0;

	if ($result = get_sales_child_documents(ST_CUSTDELIVERY, $dn_numbers)) {

		$k = 0;

		while ($inv_row = db_fetch($result))
		{
			alt_table_row_color($k);

			$this_total = $inv_row["ov_freight"] + $inv_row["ov_freight_tax"]  + $inv_row["ov_gst"] + $inv_row["ov_amount"];
			$invoices_total += $this_total;

			$inv_numbers[] = $inv_row["trans_no"];
			label_cell(get_customer_trans_view_str($inv_row["type"], $inv_row["trans_no"]));
			label_cell($inv_row["reference"]);
			label_cell(sql2date($inv_row["tran_date"]));
			amount_cell($this_total);
			end_row();
		}
	}
	label_row(null, price_format($invoices_total), " ", "colspan=4 align=right");

	end_table();

	display_heading2(_("Credit Notes"));

	start_table(TABLESTYLE);
	$th = array(_("#"), _("Ref"), _("Date"), _("Total"));
	table_header($th);

	$credits_total = 0;

	if ($result = get_sales_child_documents(ST_SALESINVOICE, $inv_numbers)) {
		$k = 0;

		while ($credits_row = db_fetch($result))
		{

			alt_table_row_color($k);

			$this_total = $credits_row["ov_freight"] + $credits_row["ov_freight_tax"]  + $credits_row["ov_gst"] + $credits_row["ov_amount"];
			$credits_total += $this_total;

			label_cell(get_customer_trans_view_str($credits_row["type"], $credits_row["trans_no"]));
			label_cell($credits_row["reference"]);
			label_cell(sql2date($credits_row["tran_date"]));
			amount_cell(-$this_total);
			end_row();

		}

	}
	
	label_row(null, price_format($credits_total), " ", "colspan=4 align=right");

	end_table();
	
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

//26102017::Ticket#453: New Sales Order status Inquiry
function show_sales_order_item_status($trans_no)
{
    $result = get_sales_order_item_status($trans_no);
    
    display_heading2(_("Order Item Status"));
    
    start_table(TABLESTYLE, "width=80%");
    $th = array(_("Item"), _("Order Qty."), _("Shipped Qty."), _("On Order"), _("Received"));
    
    table_header($th);
    $k = 0;
    
    while ($myrow = db_fetch($result))
    {
        $on_order = 0;
        $received = 0;
        
        alt_table_row_color($k);
        
        view_stock_status_cell($myrow["stk_code"], "(" . $myrow["stk_code"] . ")" . $myrow["description"]);
        
        //label_cell("(" . $myrow["stk_code"] . ")" . $myrow["description"]);
        qty_cell($myrow["order_quantity"], false, $dec);
        qty_cell($myrow["shipped_quantity"], false, $dec);
        
        //Get the service order details
        $so_details = get_so_details_for_sales_order($trans_no, $myrow["stk_code"]);
        if (db_num_rows($so_details) > 0)
        {
            $so_details_row = db_fetch($so_details);
            $on_order += $so_details_row['ord_qty'];
            $received += $so_details_row['rcv_qty'];
        }
        
        //Get the purchase order details
        $po_details = get_po_details_for_sales_order($trans_no, $myrow["stk_code"]);
        if (db_num_rows($po_details) > 0)
        {
            $po_details_row = db_fetch($po_details);
            $on_order += $po_details_row['ord_qty'];
            $received += $po_details_row['rcv_qty'];
        }
        
        qty_cell($on_order, false, $dec);
        qty_cell($received, false, $dec);

        end_row();
    }
    end_table(1);
}

//09102017::Ticket#441: Sales Order based project report similar to Dimension Detailed report
//06032019::Ticket#1025: View Sales order not show all PO details
function show_purchase_order_details($trans_type, $trans_no)
{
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

//25102019::Feature#101::v3 Enhancement - Packing & Stuffing
function show_stuffing_order_details($trans_no)
{
    $sql = get_sql_for_stuffing_order($trans_no);
//     error_log("@@@@@@@@@@@view_sales_order.php::show_stuffing_order_detials()::SQL::: ". $sql);
    $result = db_query($sql, "Could not get stuffing order details for sales order.");
    display_heading2(_("Stuffing Order Details"));
    
    start_table(TABLESTYLE, "width=80%");
    $th = array(_("STO#"), _("Ref#"), _("Date"), _("Required By"), _("Supplier"), _("Item"), 
        _("Qty"), _("Stuffed Qty"), _("Units"), _("Pkg. Qty."), _("Stuffed Pkg. Qty"), _("Pkg. Units"));
    
    table_header($th);
    $k = 0;
    
    while ($myrow = db_fetch($result))
    {
        
        alt_table_row_color($k);
        
        label_cell($myrow["order_no"]);
        label_cell($myrow["reference"]);
        label_cell(sql2date($myrow["tran_date"]));
        label_cell(sql2date($myrow["required_by"]));
        
        $supplier = get_supplier($myrow["supplier_id"]);
        label_cell($supplier['supp_name']);
        $item_info = get_item($myrow["stk_code"]);
        label_cell("(" . $myrow["stk_code"] . ")" . $item_info["description"]);
        qty_cell($myrow["quantity"], false, $dec);
        qty_cell($myrow["quantity_stuffed"], false, $dec);
        label_cell($myrow["units"]);
        qty_cell($myrow["package_quantity"], false, $dec);
        qty_cell($myrow["package_quantity_stuffed"], false, $dec);
        label_cell($myrow["packages"]);
        
        end_row();
    }
    
    end_table(1);
}

//13102017::Ticket#865: New Report - Material Requirement Report(MRP) - v2
//27112018::Ticket#???: Show Wastage column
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
                        _("Wastage"),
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

//27112018::Ticket#???: Show Wastage column
function print_current_component_details($current_component, $required_quantity=0, $ordered_quantity=0, $received_quantity=0, $required_weight=0, $ordered_weight=0, $received_weight=0)
{
    // Print row details
    alt_table_row_color($k);
    view_stock_status_cell($current_component);
    $item_details = get_item($current_component);
    
    label_cell($item_details['description']);
    label_cell($item_details['category_description']);
    qty_cell($required_quantity, $dec);
    
    //Get the setting for default wastage %
    $dflt_wastage = get_company_prefs($this->company['dflt_wastage']);
    qty_cell($required_quantity * $dflt_wastage * .01, $dec);
    
    
    label_cell($item_details["units"]);
    end_row();
    
}


echo "<center>";
if ($_SESSION['View']->so_type == 1)
	display_note(_("This Sales Order is used as a Template."), 0, 0, "class='currentfg'");
display_heading2(_("Line Details"));

start_table(TABLESTYLE, "colspan=11 width=95%");
$th = array(_("Marks"), _("Item Code"), _("Image"),_("Customer Item"),_("Our Item"), _("Category"), _("SlNo"), _("Package"),_("Package Unit"), _("Quantity"), _("Unit"), _("Total Quantity"),
        _("Price"), _("Discount"), _("Total"), _("Qty. Stuffed"), _("Qty. Delivered"));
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
	
	$item = get_item($stock_item->stock_id);
	label_cell($item['description']);
	
	label_cell($stock_item->category_description);
	label_cell($stock_item->slno);
	$dec = get_qty_dec($stock_item->stock_id);
	
	qty_cell($stock_item->package_quantity, false, $dec);
	label_cell($stock_item->packages);
	
	qty_cell($stock_item->quantity, false, $dec);
	label_cell($stock_item->units);
	
	qty_cell(($stock_item->package_quantity > 0 ? $stock_item->package_quantity * $stock_item->quantity: $stock_item->quantity), false, get_qty_dec($myrow2["stock_id"]));

	amount_cell($stock_item->price);
	amount_cell($stock_item->discount_percent * 100);
	amount_cell($line_total);

	qty_cell(($stock_item->package_quantity_stuffed > 0 ? $stock_item->package_quantity_stuffed * $stock_item->qty_stuffed: $stock_item->qty_stuffed), false, $dec);
	qty_cell(($stock_item->package_quantity_done > 0 ? $stock_item->package_quantity_done * $stock_item->qty_done: $stock_item->qty_done), false, $dec);
	end_row();
}

label_row(_("Freight"), price_format($_SESSION['View']->freight_cost),
	"align=right colspan=14", "nowrap align=right", 1);


label_row(_("Service Charge"), price_format($_SESSION['View']->service_charge),
"align=right colspan=14", "nowrap align=right", 1);


$sub_tot = $_SESSION['View']->get_items_total() + $_SESSION['View']->freight_cost + $_SESSION['View']->service_charge;

$display_sub_tot = price_format($sub_tot);

label_row(_("Sub Total"), $display_sub_tot, "align=right colspan=14", "nowrap align=right", 1);

$taxes = $_SESSION['View']->get_taxes();

//YIS::12082015::Modified 8 to 10
//$tax_total = display_edit_tax_items($taxes, 8, $_SESSION['View']->tax_included,2);
$tax_total = display_edit_tax_items($taxes, 10, $_SESSION['View']->tax_included,2);

$display_total = price_format($sub_tot + $tax_total);

start_row();
//Comment::YIS::Modified::28032014::Changed colspan=8 to colspan=9
//Comment::YIS::Modified::13092014::Changed colspan=9 to colspan=10 after adding marks
label_cells(_("Amount Total"), $display_total, "colspan=14 align='right'","align='right'");
label_cell('', "colspan=2");
end_row();
end_table(2);

// echo "<center>";
// echo "<br><table cellspacing=7>";
// echo "<tr valign=top><td>";
show_notes($_GET['trans_type'], $_GET['trans_no']);
// echo "</td></tr></table>";
// echo "<br></center>";

//26102017::Ticket#453: New Sales Order status Inquiry
/*
 * Show sales order status of items
 */
if ($_GET['trans_type'] == ST_SALESORDER)
{
    show_sales_order_item_status($_GET['trans_no']);
}

/*
 * Show details of transactions associated with this Sales Order
 */
// echo "<center>";
// echo "<br><table cellspacing=7>";
// echo "<tr valign=top><td>";
show_purchase_order_details($_GET['trans_type'], $_GET['trans_no']);
// echo "</td></tr></table>";
// echo "<br></center>";

show_service_order_details($_GET['trans_type'], $_GET['trans_no']);
show_work_order_details($_GET['trans_type'], $_GET['trans_no']);

show_stuffing_order_details($_GET['trans_no']);

show_mrp($_GET['trans_type'], $_GET['trans_no']);

end_page(true, false, false, $_GET['trans_type'], $_GET['trans_no']);

?>
