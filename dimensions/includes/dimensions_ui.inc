<?php
/**********************************************************************
    Copyright (C) YIS
    13062017::Ticket#302-Format Project inquiry page and provide link to edit order transactions
***********************************************************************/
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/db_pager.inc");

//--------------------------------------------------------------------------------------

function display_dimension_balance($id, $from, $to)
{
	global $path_to_root;

	$result = get_dimension_balance_all($id, $from, $to);

    if (db_num_rows($result) == 0)
    {
    	display_note(_("There are no transactions for this dimension for the selected period."));
    }
    else
    {
		display_heading2(_("Balance for this Dimension"));
		br();
		start_table(TABLESTYLE);
		$th = array(_("Account"), _("Debit"), _("Credit"));
		table_header($th);

        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
			alt_table_row_color($k);

			label_cell($myrow["account"]." ".$myrow['account_name']);
			display_debit_or_credit_cells($myrow["amt"]);
			$total += $myrow["amt"];
			end_row();
		}
		start_row();
		label_cell("<b>"._("Balance")."</b>");
		if ($total >= 0)
		{
			amount_cell($total, true);
			label_cell("");
		}
		else
		{
			label_cell("");
			amount_cell(abs($total), true);
		}
		end_row();

		end_table();
    }
}

function view_link($trans_type, $order_no)
{
    if ($trans_type == ST_SALESORDER || $trans_type == ST_SALESINVOICE || $trans_type == ST_CUSTDELIVERY || $trans_type == ST_CUSTCREDIT
            || $trans_type == ST_CUSTPAYMENT)
        return  get_customer_trans_view_str($trans_type, $order_no);
    else if ($trans_type == ST_PURCHORDER)
        return get_supplier_trans_view_str($trans_type, $order_no);
    else if ($trans_type == ST_SERVICEORDER)
        return get_service_trans_view_str($trans_type, $order_no);
    else if ($trans_type == ST_WORKORDER)
        return get_manufacturing_trans_view_str($trans_type, $order_no);
    
}

function display_checklist($id) {
    $results = get_dimension_checklists($id);
    if (db_num_rows($results) == 0)
    {
        display_note(_("There are no checklists for this project for the selected period."));
    }
    else
    {
        start_table(TABLESTYLE, "width=100% colspan=10");
        $th = array(_("Task"), _("Owner"), _("Start Date"), _("Due Date"), _("Status"), _("Notes"));
        
        table_header($th);
        $k = 0;  //row colour counter
        while ($dim_checklist = db_fetch($results)) {

            start_row();
            label_cell($dim_checklist["checklist"]);
            label_cell($dim_checklist["real_name"]);
            
            label_cell(sql2date($dim_checklist["start_date"]));
            label_cell(sql2date($dim_checklist["due_date"]));
            
            label_cell($dim_checklist["status_item"]);
            label_cell($dim_checklist["checklist_memo"]);
            end_row();
        }
        end_table();
    }
}

function so_edit_link($row)
{
    if (@$_GET['popup'])
        return '';
    $modify = "ModifyOrderNumber";
    return pager_link( _("Edit"),
                "/sales/sales_order_entry.php?$modify=" . $row['order_no'], ICON_EDIT);
}

function display_sales_orders($id, $from='', $to='') {
    $result = get_sales_orders_view_by_project($id, ST_SALESORDER, $from, $to);
    $total_value = 0;
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no sales orders for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Sales Orders"));
        br();
        start_table(TABLESTYLE);
        $th = array(_("Order#"), _("Reference"), _("Date"), _("Customer"), _("Currency"), _("Total"), _(""));
        table_header($th);
    
        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);
    
            //label_cell($myrow["order_no"]);
            label_cell(view_link(ST_SALESORDER, $myrow["order_no"]));
            label_cell($myrow["reference"]);
            label_cell(sql2date($myrow["ord_date"]));
            
            label_cell($myrow["name"]);
            label_cell($myrow["curr_code"]);
            amount_cell($myrow["OrderValue"]);
            label_cell(so_edit_link($myrow));
            $total_value += $myrow["OrderValue"];
            end_row();
        }
        start_row();
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("Total Value");
        amount_cell($total_value);
        end_row();
        end_table();
    }
}


function display_sales_order_items_status($id) {
    $result = get_sales_order_status_view_by_project($id, ST_SALESORDER, $from, $to);
    $total_value = 0;
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no sales orders for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Sales Orders"));
        br();
        start_table(TABLESTYLE);
        //$th = array(_("Order#"), _("Reference"), _("Date"), _("Customer"), _("Currency"), _("Total"));
        $th = array(_("Order#"), _("Item Code"), _("Item"), _("Category"), _("Qty"), _("Units"), _("Pkg. Qty"), _("Units"), _("Total Qty."), _("Available Qty"));
        table_header($th);
    
        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);
    
            //label_cell($myrow["order_no"]);
            label_cell(view_link(ST_SALESORDER, $myrow["order_no"]));
            view_stock_status_cell($myrow["stk_code"]);
            label_cell($myrow["description"]);
            label_cell($myrow["category_description"]);
            amount_cell($myrow["quantity"]);
            label_cell($myrow["units"]);
            amount_cell($myrow["package_quantity"]);
            label_cell($myrow["packages"]);
            amount_cell($myrow["package_quantity"] > 0 ? $myrow["quantity"] * $myrow["package_quantity"] : $myrow["quantity"]);

            $available_quantity = 0;
            //Find the available quantity
            //1. Available in PO delivery
            $po_qty_received_row = get_po_available_quantity($id, $myrow["stk_code"]);
            $available_quantity += $po_qty_received_row["quantity_received"];
            
            //2. Available via Work Order Manufacture
            $wo_qty_produced = get_wo_production_quantity($id, $myrow["stk_code"]);
            $available_quantity += $wo_qty_produced;
            
            //3. Available via Service Order Receive
            $so_qty_received_row = get_so_available_quantity($id, $myrow["stk_code"]);
            $available_quantity += $so_qty_received_row["quantity_received"];
            
            amount_cell($available_quantity);

            end_row();
        }
//         start_row();
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("Total Value");
//         amount_cell($total_value);
//         end_row();
        end_table();
    }
}


function display_sales_transactions($id, $from='', $to='') {
    global $systypes_array;
    
    $result = get_sales_trans_view_by_project($id, ST_SALESORDER, $from, $to);
    $total_value = 0;

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no sales transactions for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Sales Orders"));
        br();
        start_table(TABLESTYLE);
        $th = array(_("Trans#"), _("Reference"), _("Date"), _("Type"), _("Customer"), _("Currency"), _("Total"));
        table_header($th);

        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);

            //label_cell($myrow["order_no"]);
            label_cell(view_link($myrow["type"], $myrow["trans_no"]));
            label_cell($myrow["reference"]);
            label_cell(sql2date($myrow["tran_date"]));
            label_cell($systypes_array[$myrow["type"]]);
            label_cell($myrow["name"]);
            label_cell($myrow["curr_code"]);
            amount_cell($myrow["TotalAmount"]);
            //$total_value += $myrow["TotalAmount"];
            end_row();
        }
//         start_row();
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("Total");
//         amount_cell($total_value);
//         end_row();
        
        end_table();
    }
}

function display_sales_payments($id, $from='', $to='') {
    global $systypes_array;
    $_SESSION["sales_payments"] = 0;
    $result = get_sales_payments_view_by_project($id, ST_CUSTPAYMENT, $from, $to);
    $total_value = 0;

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no sales payments for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Sales Orders"));
        br();
        start_table(TABLESTYLE);
        $th = array(_("Trans#"), _("Reference"), _("Date"), _("Customer"), _("Currency"), _("Total"));
        table_header($th);

        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);

            //label_cell($myrow["order_no"]);
            label_cell(view_link($myrow["type"], $myrow["trans_no"]));
            label_cell($myrow["reference"]);
            label_cell(sql2date($myrow["tran_date"]));
            label_cell($myrow["name"]);
            label_cell($myrow["curr_code"]);
            $_SESSION["curr_code"]=$myrow["curr_code"];
            amount_cell($myrow["TotalAmount"]);
            $total_value += $myrow["TotalAmount"];
            end_row();
        }
                start_row();
                label_cell("");
                label_cell("");
                label_cell("");
                label_cell("");
                label_cell("Total");
                amount_cell($total_value);
                end_row();
        $_SESSION["sales_payments"]=$total_value;
        end_table();
    }
}

function po_edit_link($row)
{
    if (@$_GET['popup'])
        return '';
    if ($row["reference"] == 'auto')
            return '';
        return pager_link( _("Edit"),
                "/purchasing/po_entry_items.php?" . SID
                . "ModifyOrderNumber=" . $row["order_no"], ICON_EDIT);
}

function display_purchase_orders($id, $from='', $to='') {
    $result = get_purchase_orders_view_by_project($id, ST_PURCHORDER, $from, $to);
    $total_value = 0;
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no purchase orders for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Purchase Orders"));
        br();
        start_table(TABLESTYLE);
        //$th = array(_("Order#"), _("Date"), _("Reference"), _("Supplier"), _("Order Value"));
        $th = array(_("Order#"), _("Reference"), _("Date"), _("Supplier"), _("Total"), _(""));
        table_header($th);
    
        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);
    
            //label_cell($myrow["order_no"]);
            label_cell(view_link(ST_PURCHORDER, $myrow["order_no"]));
            label_cell($myrow["reference"]);
            label_cell(sql2date($myrow["ord_date"]));
            
            label_cell($myrow["supp_name"]);
            amount_cell($myrow["total"]);
            label_cell(po_edit_link($myrow));
            $total_value += $myrow["total"];
            end_row();
        }
        start_row();
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("Total Value");
        amount_cell($total_value);
        end_row();
        
        end_table();
    }
}

function display_purchase_deliveries($id, $from='', $to='') {
    global $systypes_array;
    
    $result = get_purchase_trans_view_by_project($id, ST_SUPPRECEIVE, $from, $to);
    $total_value = 0;

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no purchase orders for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Purchase Orders"));
        br();
        start_table(TABLESTYLE);
        //$th = array(_("Trans#"), _("Type"), _("Date"), _("Reference"), _("Supplier"));
        $th = array(_("Trans#"), _("Reference"), _("Date"), _("Supplier"));
        table_header($th);

        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);

            //label_cell($myrow["order_no"]);
            label_cell($myrow["trans_no"]);
            label_cell($myrow["reference"]);
            //label_cell($systypes_array[$myrow["type"]]);
            label_cell(sql2date($myrow["tran_date"]));
            label_cell($myrow["supp_name"]);
            end_row();
        }
        end_table();
    }
}

function display_purchase_invoicecredits($id, $from='', $to='') {
    global $systypes_array;

    //First get the po's associated with this project
    $result = get_purchase_orders_view_by_project($id, ST_PURCHORDER, $from, $to);
    
    br();
    start_table(TABLESTYLE);
    //$th = array(_("Trans#"), _("Type"), _("Date"), _("Reference"), _("Supplier"), _("Order Value"));
    $th = array(_("Trans#"), _("Reference"), _("Type"), _("Date"), _("Supplier"), _("Total"));
    table_header($th);
    
    $total = $k = 0;
    
    //Then get all the transactions associated with those PO's by calling function get_po_invoices_credits($po_number) in invoice_db.inc
    while ($myrow = db_fetch($result)) {
        $po_number = $myrow["order_no"];
        $invoice_credits = get_po_invoices_credits_by_project($po_number);
        
        while ($invoice_row = db_fetch($invoice_credits)) {
            label_cell($invoice_row["trans_no"]);
            label_cell($invoice_row["reference"]);
            label_cell($systypes_array[$invoice_row["type"]]);
            label_cell(sql2date($invoice_row["tran_date"]));
            label_cell($invoice_row["supp_name"]);
            amount_cell($invoice_row["Total"]);
            $total_value += $invoice_row["Total"];
            end_row();
        }
    }
    
            start_row();
            label_cell("");
            label_cell("");
            label_cell("");
            label_cell("");
            label_cell("Total Value");
            amount_cell($total_value);
            end_row();
    
    
    end_table();
    
    
//     $result = get_purchase_trans_view_by_project($id, ST_SUPPINVOICE, $from, $to);
//     $total_value = 0;

//     if (db_num_rows($result) == 0)
//     {
//         display_note(_("There are no purchase orders for this project for the selected period."));
//     }
//     else
//     {
//         //display_heading2(_("Purchase Orders"));
//         br();
//         start_table(TABLESTYLE);
//         //$th = array(_("Trans#"), _("Type"), _("Date"), _("Reference"), _("Supplier"), _("Order Value"));
//         $th = array(_("Trans#"), _("Reference"), _("Type"), _("Date"), _("Supplier"), _("Total"));
//         table_header($th);

//         $total = $k = 0;
//         while ($myrow = db_fetch($result))
//         {
//             alt_table_row_color($k);

//             //label_cell($myrow["order_no"]);
//             label_cell($myrow["trans_no"]);
//             label_cell($myrow["reference"]);
//             label_cell($systypes_array[$myrow["type"]]);
//             label_cell(sql2date($myrow["tran_date"]));
//             label_cell($myrow["supp_name"]);
//             amount_cell($myrow["TotalAmount"]);
//             $total_value += $myrow["TotalAmount"];
//             end_row();
//         }
//         start_row();
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("Total Value");
//         amount_cell($total_value);
//         end_row();

//         end_table();
//     }
}

function display_purchase_payments($id, $from='', $to='') {
    global $systypes_array;
    $_SESSION["purchase_payments"]=0;
    $result = get_purchase_trans_view_by_project($id, ST_SUPPAYMENT, $from, $to);
    $total_value = 0;

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no purchase payments for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Purchase Orders"));
        br();
        start_table(TABLESTYLE);
        //$th = array(_("Trans#"), _("Type"), _("Date"), _("Reference"), _("Supplier"), _("Order Value"));
        $th = array(_("Trans#"), _("Reference"), _("Date"), _("Supplier"), _("Total"));
        table_header($th);

        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);

            //label_cell($myrow["order_no"]);
            label_cell($myrow["trans_no"]);
            label_cell($myrow["reference"]);
            //label_cell($systypes_array[$myrow["type"]]);
            label_cell(sql2date($myrow["tran_date"]));
            
            label_cell($myrow["supp_name"]);
            amount_cell(abs($myrow["TotalAmount"]));
            $total_value += abs($myrow["TotalAmount"]);
            end_row();
        }
        start_row();
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("Total Value");
        amount_cell($total_value);
        end_row();
        $_SESSION["purchase_payments"]=$total_value;

        end_table();
    }
}


function seo_edit_link($row)
{
        if (@$_GET['popup'])
                return '';
    
    return  $row['isclosed'] ? '<i>'._('Closed').'</i>' :
    pager_link(_("Edit"),
            "/manufacturing/service_order_entry.php?" . "ModifyOrderNumber=" . $row["order_no"], ICON_EDIT);
}

function display_service_orders($id, $from='', $to='') {
    $result = get_service_orders_view_by_project($id, ST_SERVICEORDER, $from, $to);
    $total_value = 0;

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no service orders for this project for the selected period."));
    }
    else
    {
        //display_heading2(_("Purchase Orders"));
        br();
        start_table(TABLESTYLE);
        $th = array(_("Order#"), _("Reference"), _("Date"), _("Supplier"), _("Total"), _(""));
        table_header($th);

        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);

            //label_cell($myrow["order_no"]);
            label_cell(view_link(ST_SERVICEORDER, $myrow["order_no"]));
            label_cell($myrow["reference"]);
            label_cell(sql2date($myrow["ord_date"]));
            
            label_cell($myrow["supp_name"]);
            //label_cell($myrow["OrderValue"]);
            amount_cell($myrow["OrderValue"]);
            label_cell(seo_edit_link($myrow));
            $total_value += $myrow["OrderValue"];
            end_row();
        }
        start_row();
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("Total Value");
        amount_cell($total_value);
        end_row();
        
        end_table();
    }
}

function display_work_order_details($id, $from='', $to='') {
    $result = get_work_orders_view_by_project($id, ST_WORKORDER, $from, $to);
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no work orders for this project for the selected period."));
    }
    else
    {
        while ($myrow = db_fetch($result)) {
            $woid = $myrow["id"];
            //First show work order information
            br();
            start_table(TABLESTYLE);
            $th = array(_("Order#"), _("Reference"), _("Date"), _("Item Code"), _("Item"), _("UOM"), _("Units Reqd."), _("Produced"));
            table_header($th);
            start_row();
            //label_cell($myrow["order_no"]);
            label_cell(view_link(ST_WORKORDER, $myrow["id"]));
            label_cell($myrow["wo_ref"]);
            label_cell(sql2date($myrow["date_"]));
            label_cell($myrow["stock_id"]);
            label_cell($myrow["description"]);
            label_cell($myrow["units"]);
            qty_cell($myrow["units_reqd"]);
            qty_cell($myrow["units_issued"]);
            end_row();
            end_table();
            
            if ($myrow["type"] == WO_ADVANCED)
            {
                echo "<br><table cellspacing=7><tr valign=top><td>";
                display_heading2(_("Issues"));
                display_wo_issues($woid);
                echo "</td><td>";
                display_heading2(_("Productions"));
                display_wo_productions($woid);
                echo "</td><td>";
                display_heading2(_("Additional Costs"));
                display_wo_payments($woid);
                echo "</td></tr></table>";
            }
            else
            {
                echo "<br><table cellspacing=7><tr valign=top><td>";
                display_heading2(_("Additional Costs"));
                display_wo_payments($woid);
                echo "</td></tr></table>";
            }
            
        }
    }
}

function wo_edit_link($row)
{
    return  $row['closed'] ? '<i>'._('Closed').'</i>' :
    pager_link(_("Edit"),
            "/manufacturing/work_order_entry.php?trans_no=" . $row["id"], ICON_EDIT);
}

function display_work_orders($id, $from='', $to='') {
    $result = get_work_orders_view_by_project($id, ST_WORKORDER, $from, $to);
    $_SESSION["additional_costs"] = 0;
    $total_units_required = 0;
    $total_units_produced = 0;

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no work orders for this project for the selected period."));
    }
    else
    {
        $net_costs = 0;
        //display_heading2(_("Purchase Orders"));
        br();
        start_table(TABLESTYLE);
        $th = array(_("Order#"), _("Reference"), _("Date"), _("Item Code"), _("Item"), _("UOM"), _("Units Reqd."), _("Produced"), _("Costs"), _(""));
        table_header($th);

        $total = $k = 0;
        while ($myrow = db_fetch($result))
        {
            alt_table_row_color($k);

            //label_cell($myrow["order_no"]);
            label_cell(view_link(ST_WORKORDER, $myrow["id"]));
            label_cell($myrow["wo_ref"]);
            label_cell(sql2date($myrow["date_"]));
            label_cell($myrow["stock_id"]);
            label_cell($myrow["description"]);
            label_cell($myrow["units"]);
            qty_cell($myrow["units_reqd"]);
            $total_units_required += $myrow["units_reqd"];
            qty_cell($myrow["units_issued"]);
            $total_units_produced += $myrow["units_issued"];
            
            $total_costs = 0;
            //Now get the costs associated with this work order
            $costs = get_gl_wo_cost_trans($myrow["id"]);
            if (db_num_rows($costs) > 0) {
                while ($myrow_costs = db_fetch($costs)) {
                    $total_costs += $myrow_costs['amount'];
                }
            }
            amount_cell(abs($total_costs));
            label_cell(wo_edit_link($myrow));
            $net_costs += $total_costs;
            
            end_row();
        }
        $_SESSION["additional_costs"] = abs($net_costs);
        start_row();
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("");
        label_cell("Total");
        amount_cell($total_units_required);
        amount_cell($total_units_produced);
        amount_cell(abs($net_costs));
        end_row();
        
        end_table();
    }
}

function display_receipts_and_payments() {
        //display_heading2(_("Purchase Orders"));
        br();
        start_table(TABLESTYLE);
        $th = array(_("Receipts(") . $_SESSION["curr_code"] . ")", _("Payments(Rs.)"), _("Additional Costs(Rs.)"));
        table_header($th);
        start_row();
        amount_cell($_SESSION["sales_payments"]);
        amount_cell($_SESSION["purchase_payments"]);
        amount_cell($_SESSION["additional_costs"]);
        end_row();

//         start_row();
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("");
//         label_cell("Total");
//         amount_cell($total_units_required);
//         amount_cell($total_units_produced);
//         end_row();

        end_table();
}

//--------------------------------------------------------------------------------------

?>