<?php
/**********************************************************************
 Added::30052018::Ticket#737: Packing management
 ***********************************************************************/
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");

//--------------------------------------------------------------------------------

// function add_to_order(&$order, $new_item, $new_item_qty, $standard_cost, $for_item)
// {
//     $order->add_to_cart (count($order->line_items), $new_item, $new_item_qty, 0, $standard_cost,
//             null, 0, 0, $for_item);
// }
function add_to_order(&$order, $new_item, $new_item_qty, $standard_cost)
{
    $order->add_to_cart (count($order->line_items), $new_item, $new_item_qty, 0, $standard_cost,
            null, 0, 0);
}

//--------------------------------------------------------------------------------
function display_pk_order_header($pk_order_no)
{
    $pk_order_info = get_pack_order($pk_order_no);
    
    start_outer_table(TABLESTYLE2, "width=70%"); // outer table
    table_section(1);
    label_row(_("For Sales Order"), get_trans_view_str(ST_SALESORDER, $pk_order_info['sales_order_no']));
    label_row(_("Reference"), $pk_order_info['reference']);
    label_row(_("Project"), $pk_order_info['dimension_id']);
    
    
    table_section(2, "33%");
    label_row(_("Packing Order"), get_trans_view_str(ST_PACKING, $pk_order_info['pk_order_no']));
    label_row(_("Packing Order Date"), sql2date($pk_order_info['pk_order_date']));
    label_row(_("Due Date"), sql2date($pk_order_info['pk_due_date']));
    
    table_section(3, "33%");
    date_row(_("Issue Date:"), 'IssueDate', '', true);
    locations_list_row(_("Location:"), 'StockLocation', null);
    
    yesno_list_row(_("Issue Type:"), 'IssueType', null,
                _("Return Items to Location"), _("Issue Items to Packing order"));
        
    
    end_outer_table(1); // outer table
    
    $comments_result = get_comments(ST_PACKING, $pk_order_info['pk_order_no']);
    while ($comment_myrow = db_fetch($comments_result))
    {
        $comments .= $comment_myrow['memo_'];
    }
    
    if ($comments != "")
    {
        start_outer_table(TABLESTYLE2, "width=70%");
        table_section(1);
        label_row(_("Memo"), $comments);
        end_outer_table(1);
    }
}


function display_pak_order_issue($pk_order_issue_no)
{
    $pk_order_issue = get_pack_order_issue($pk_order_issue_no);
    
    start_outer_table(TABLESTYLE2, "width=70%"); // outer table
    table_section(1);
    label_row(_("Packing Order"), get_trans_view_str(ST_PACKING, $pk_order_issue['pk_order_no']));
    if ($pk_order_issue['dimension_id'] > 0)
        label_row(_("Project"), $pk_order_issue['dimension_id']);
    
    
    table_section(2, "33%");
    label_row(_("Issue#"), get_trans_view_str(ST_PACKING_ISSUE, $pk_order_issue['pk_issue_no']));
    label_row(_("Issue Date"), sql2date($pk_order_issue['pk_issue_date']));
    
    table_section(3, "33%");
    label_row(_("Location"), get_location_name($pk_order_issue['loc_code']));
    label_row(_("Type"), $pk_order_issue['pk_issue_type'] == 0 ? "Issue Items to Packing order":"Return Items to Location");
    
    end_outer_table(1); // outer table
    
    $comments_result = get_comments(ST_PACKING_ISSUE, $pk_order_issue['pk_issue_no']);
    while ($comment_myrow = db_fetch($comments_result))
    {
        $comments .= $comment_myrow['memo_'];
    }
    
    if ($comments != "")
    {
        start_outer_table(TABLESTYLE2, "width=70%");
        table_section(1);
        label_row(_("Memo"), $comments);
        end_outer_table(1);
    }
}

// function display_pk_order_previous_issues($pk_order_no)
// {
//     echo("<br>");
//     display_heading("Issues for Packing");
//     $previous_issues_details = get_pack_order_issues_details($pk_order_no);
    
    
//     div_start('previous_issues_table');
    
//     start_table(TABLESTYLE, "width=80% colspan=6");
//     $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Unit"), _("For Item"));
//     if (db_num_rows($previous_issues_details) == 0 )$th[] = '';
    
//     table_header($th);
//     $k = 0;  //row colour counter
    
//     while ($previous_issues_details_myrow = db_fetch($previous_issues_details))
//     {
//         start_row();
//         label_cell($previous_issues_details_myrow['stock_id']);
//         label_cell($previous_issues_details_myrow['description']);
//         $item_info = get_item($previous_issues_details_myrow['stock_id']);
//         label_cell($item_info['category_description']);
//         label_cell($previous_issues_details_myrow['quantity']);
//         label_cell($previous_issues_details_myrow['units']);
//         label_cell("(".$previous_issues_details_myrow['for_stock_id'].")".$previous_issues_details_myrow['for_description']);
//         end_row();
//     }
    
//     end_table();
//     div_end();
    
// }
function display_pk_order_previous_issues($pk_order_no)
{
    echo("<br>");
    display_heading("Issues for Packing");
    $previous_issues_details = get_pack_order_issues_details($pk_order_no);
    
    
    div_start('previous_issues_table');
    
    start_table(TABLESTYLE, "width=80% colspan=6");
    $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Unit"));
    if (db_num_rows($previous_issues_details) == 0 )$th[] = '';
    
    table_header($th);
    $k = 0;  //row colour counter
    
    while ($previous_issues_details_myrow = db_fetch($previous_issues_details))
    {
        start_row();
        label_cell($previous_issues_details_myrow['stock_id']);
        label_cell($previous_issues_details_myrow['description']);
        $item_info = get_item($previous_issues_details_myrow['stock_id']);
        label_cell($item_info['category_description']);
        label_cell($previous_issues_details_myrow['quantity']);
        label_cell($previous_issues_details_myrow['units']);
        end_row();
    }
    
    end_table();
    div_end();
    
}

// function display_pak_order_issue_details($pk_order_issue_no)
// {
//     echo("<br>");
//     display_heading("Issued Items for Packing");
//     $previous_issues_details = get_pack_order_issue_details($pk_order_issue_no);
    
    
//     div_start('previous_issues_table');
    
//     start_table(TABLESTYLE, "width=80% colspan=6");
//     $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Unit"), _("For Item"));
//     if (db_num_rows($previous_issues_details) == 0 )$th[] = '';
    
//     table_header($th);
//     $k = 0;  //row colour counter
    
//     while ($previous_issues_details_myrow = db_fetch($previous_issues_details))
//     {
//         start_row();
//         label_cell($previous_issues_details_myrow['stock_id']);
//         label_cell($previous_issues_details_myrow['description']);
//         $item_info = get_item($previous_issues_details_myrow['stock_id']);
//         label_cell($item_info['category_description']);
//         label_cell($previous_issues_details_myrow['quantity']);
//         label_cell($previous_issues_details_myrow['units']);
//         label_cell("(".$previous_issues_details_myrow['for_stock_id'].")".$previous_issues_details_myrow['for_description']);
//         end_row();
//     }
    
//     end_table();
//     div_end();
    
// }
function display_pak_order_issue_details($pk_order_issue_no)
{
    echo("<br>");
    display_heading("Issued Items for Packing");
    $previous_issues_details = get_pack_order_issue_details($pk_order_issue_no);
    
    
    div_start('previous_issues_table');
    
    start_table(TABLESTYLE, "width=80% colspan=6");
    $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Unit"));
    if (db_num_rows($previous_issues_details) == 0 )$th[] = '';
    
    table_header($th);
    $k = 0;  //row colour counter
    
    while ($previous_issues_details_myrow = db_fetch($previous_issues_details))
    {
        start_row();
        label_cell($previous_issues_details_myrow['stock_id']);
        label_cell($previous_issues_details_myrow['description']);
        $item_info = get_item($previous_issues_details_myrow['stock_id']);
        label_cell($item_info['category_description']);
        label_cell($previous_issues_details_myrow['quantity']);
        label_cell($previous_issues_details_myrow['units']);
        end_row();
    }
    
    end_table();
    div_end();
    
}

//---------------------------------------------------------------------------------

// function display_pack_order_issue_items($title, &$order, $pk_order_no=0)
// {
// 	global $path_to_root;

// 	display_heading($title);
//     div_start('items_table');
// 	start_table(TABLESTYLE, "width=90%");
// 	$th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"),
// 	        _("Unit"), _("Unit Cost"), _("For Item"), "");
// 	if ( count($order->line_items)) $th[] = '';

// 	table_header($th);
// 	$total = 0;
// 	$k = 0;  //row colour counter

// 	$id = find_submit('Edit');
// 	foreach ($order->line_items as $line_no=>$stock_item)
// 	{
// 		if ($id != $line_no)
// 		{
//     		alt_table_row_color($k);

// 			view_stock_status_cell($stock_item->stock_id);
// 			label_cell($stock_item->item_description);

// 			$item_result = get_item($stock_item->stock_id);
// 			$category_description = $item_result['category_description'];
// 			label_cell($category_description);
			
// 			qty_cell($stock_item->quantity, false, get_qty_dec($stock_item->stock_id));
// 			label_cell($stock_item->units);
// 			amount_decimal_cell($stock_item->standard_cost);
// 			//amount_cell($stock_item->standard_cost * $stock_item->quantity);
			
// 			$item_result = get_item($stock_item->for_stock_id);
// 			label_cell("(".$stock_item->for_stock_id.")".$item_result['description']);
			

// 			edit_button_cell("Edit$line_no", _("Edit"),
// 				_('Edit document line'));
// 			delete_button_cell("Delete$line_no", _("Delete"),
// 				_('Remove line from document'));
// 			end_row();
// 		}
// 		else
// 		{
// 		    pack_order_issue_edit_item_controls($order, $line_no, $pk_order_no);
// 		}
// 	}

// 	if ($id == -1)
// 	    pack_order_issue_edit_item_controls($order, -1, $pk_order_no);

//     end_table();
// 	div_end();
// }
function display_pack_order_issue_items($title, &$order, $pk_order_no=0)
{
    global $path_to_root;
    
    display_heading($title);
    div_start('items_table');
    start_table(TABLESTYLE, "width=90%");
    $th = array(_("Packing Item"), _("Category"), _("Quantity"), _("Unit"), _("Unit Cost"),"");
    if ( count($order->line_items)) $th[] = '';
    
    table_header($th);
    $total = 0;
    $k = 0;  //row colour counter
    
    $id = find_submit('Edit');
    foreach ($order->line_items as $line_no=>$stock_item)
    {
        if ($id != $line_no)
        {
            alt_table_row_color($k);
            
            view_stock_status_cell($stock_item->stock_id, $stock_item->item_description);
            //label_cell($stock_item->item_description);
            
            $item_result = get_item($stock_item->stock_id);
            $category_description = $item_result['category_description'];
            label_cell($category_description);
            
            qty_cell($stock_item->quantity, false, get_qty_dec($stock_item->stock_id));
            label_cell($stock_item->units);
            amount_decimal_cell($stock_item->standard_cost);
            
            edit_button_cell("Edit$line_no", _("Edit"),
                    _('Edit document line'));
            delete_button_cell("Delete$line_no", _("Delete"),
                    _('Remove line from document'));
            end_row();
        }
        else
        {
            pack_order_issue_edit_item_controls($order, $line_no, $pk_order_no);
        }
    }
    
    if ($id == -1)
        pack_order_issue_edit_item_controls($order, -1, $pk_order_no);
        
        end_table();
        div_end();
}

//---------------------------------------------------------------------------------

// function pack_order_issue_edit_item_controls(&$order, $line_no=-1, $pk_order_no=0)
// {
// 	global $Ajax;
// 	start_row();

// 	$dec2 = 0;
// 	$id = find_submit('Edit');
// 	if ($line_no != -1 && $line_no == $id)
// 	{
// 		$_POST['stock_id'] = $order->line_items[$id]->stock_id;
// 		$_POST['qty'] = qty_format($order->line_items[$id]->quantity, $order->line_items[$id]->stock_id, $dec);
// 		//$_POST['std_cost'] = price_format($order->line_items[$id]->standard_cost);
// 		$_POST['std_cost'] = price_decimal_format($order->line_items[$id]->standard_cost, $dec2);
// 		$_POST['units'] = $order->line_items[$id]->units;

// 		$item_result = get_item($order->line_items[$id]->stock_id);
// 		$category_description = $item_result['category_description'];
// 		$_POST['category'] = $category_description;
		
// 		$_POST['for_stock_id'] = $order->line_items[$id]->for_stock_id;
		
// 		hidden('stock_id', $_POST['stock_id']);
// 		label_cell($_POST['stock_id']);
// 		label_cell($order->line_items[$id]->item_description, 'nowrap');
// 	    $Ajax->activate('items_table');
// 	}
// 	else
// 	{
//     	stock_costable_items_list_cells(null, 'stock_id', null, false, true);
// 		if (list_updated('stock_id')) {
// 			    $Ajax->activate('units');
// 			    $Ajax->activate('qty');
// 			    $Ajax->activate('std_cost');
// 			    $Ajax->activate('category');
// 		}

//     	$item_info = get_item_edit_info($_POST['stock_id']);
// 		$dec = $item_info['decimals'];

// 		$item_result = get_item($_POST['stock_id']);
// 		$category_description = $item_result['category_description'];
// 		$_POST['category'] = $category_description;
		
// 		$_POST['qty'] = number_format2(0, $dec);
// 		//$_POST['std_cost'] = price_format($item_info["standard_cost"]);
// 		$_POST['std_cost'] = price_decimal_format($item_info["standard_cost"], $dec2);
// 		$_POST['units'] = $item_info["units"];
// 	}

// 	label_cell($_POST['category'], '', 'category');
	
// 	qty_cells(null, 'qty', $_POST['qty'], null, null, $dec);
// 	label_cell($_POST['units'], '', 'units');

// 	amount_cells(null, 'std_cost', $_POST['std_cost'], null, null, $dec2);
// 	pack_order_item_list_cells(null, 'for_stock_id', null, false, true, $pk_order_no);
// 	//label_cell("&nbsp;");

// 	if ($id != -1)
// 	{
// 		button_cell('UpdateItem', _("Update"),
// 				_('Confirm changes'), ICON_UPDATE);
// 		button_cell('CancelItemChanges', _("Cancel"),
// 				_('Cancel changes'), ICON_CANCEL);
// 		hidden('LineNo', $line_no);
//  		set_focus('qty');
// 	}
// 	else
// 	{
// 		submit_cells('AddItem', _("Add Item"), "colspan=2",
// 		    _('Add new item to document'), true);
// 	}

// 	end_row();
// }

function pack_order_issue_edit_item_controls(&$order, $line_no=-1, $pk_order_no=0)
{
    global $Ajax;
    start_row();
    
    $dec2 = 0;
    $id = find_submit('Edit');
    if ($line_no != -1 && $line_no == $id)
    {
        $_POST['stock_id'] = $order->line_items[$id]->stock_id;
        $_POST['qty'] = qty_format($order->line_items[$id]->quantity, $order->line_items[$id]->stock_id, $dec);
        //$_POST['std_cost'] = price_format($order->line_items[$id]->standard_cost);
        $_POST['std_cost'] = price_decimal_format($order->line_items[$id]->standard_cost, $dec2);
        $_POST['units'] = $order->line_items[$id]->units;
        
        $item_result = get_item($order->line_items[$id]->stock_id);
        $category_description = $item_result['category_description'];
        $_POST['category'] = $category_description;
        
        hidden('stock_id', $_POST['stock_id']);
        //label_cell($_POST['stock_id']);
        label_cell("(".$_POST['stock_id'].")".$order->line_items[$id]->item_description, 'nowrap');
        $Ajax->activate('items_table');
    }
    else
    {
        $pk_order_info = get_pack_order($pk_order_no);
        
        
        //$order_id
        //stock_costable_items_list_cells(null, 'stock_id', null, false, true);
        packing_materials_list_cells(null, 'stock_id', null, false, true, $pk_order_info['sales_order_no'], true);
        if (list_updated('stock_id')) {
            $Ajax->activate('units');
            $Ajax->activate('qty');
            $Ajax->activate('std_cost');
            $Ajax->activate('category');
        }
        
        $item_info = get_item_edit_info($_POST['stock_id']);
        $dec = $item_info['decimals'];
        
        $item_result = get_item($_POST['stock_id']);
        $category_description = $item_result['category_description'];
        $_POST['category'] = $category_description;
        
        //Get the total quantity of the selected item required to meet the entire order requirement
        $sales_order_requirements = get_sales_order_requirements($pk_order_info['sales_order_no'], 'P', $_POST['stock_id']);
        //$sales_order_requirement = db_fetch($sales_order_requirements);
        $total_component_quantity = 0;
        while ($sales_order_requirement_row = db_fetch($sales_order_requirements))
        {
            $parent_total_quantity =  $sales_order_requirement_row['total_quantity'];
            //error_log("#######Parent total quantity = " . $parent_total_quantity);
            $component_quantity_part = $sales_order_requirement_row['quantity'];
            //error_log("#######Component quantity part = " . $component_quantity_part);
            $quantity_criteria = $sales_order_requirement_row['quantity_criteria'];
            //error_log("#######quantity criteria= " . $quantity_criteria);
            $component_quantity = $parent_total_quantity * ($component_quantity_part/100);
            //error_log("#######component quantity = " . $component_quantity);
            //$total_component_quantity += ($parent_total_quantity * $component_quantity_part - $parent_total_quantity * $component_quantity_part / 100);
            $total_component_quantity += $component_quantity;
        }
        
        //$_POST['qty'] = number_format2(0, $dec);
        //$_POST['qty'] = number_format2($sales_order_requirement['quantity'], $dec);
        $_POST['qty'] = number_format2($total_component_quantity, $dec);
        
        //$_POST['std_cost'] = price_format($item_info["standard_cost"]);
        $_POST['std_cost'] = price_decimal_format($item_info["standard_cost"], $dec2);
        $_POST['units'] = $item_info["units"];
    }
    
    label_cell($_POST['category'], '', 'category');
    
    qty_cells(null, 'qty', $_POST['qty'], null, null, $dec);
    label_cell($_POST['units'], '', 'units');
    
    amount_cells(null, 'std_cost', $_POST['std_cost'], null, null, $dec2);
    
    if ($id != -1)
    {
        button_cell('UpdateItem', _("Update"),
                _('Confirm changes'), ICON_UPDATE);
        button_cell('CancelItemChanges', _("Cancel"),
                _('Cancel changes'), ICON_CANCEL);
        hidden('LineNo', $line_no);
        set_focus('qty');
    }
    else
    {
        submit_cells('AddItem', _("Add Item"), "colspan=2",
                _('Add new item to document'), true);
    }
    
    end_row();
}


//---------------------------------------------------------------------------------

function pack_order_issue_options_controls()
{
	  echo "<br>";
	  start_table();

	  textarea_row(_("Memo"), 'memo_', null, 50, 3);

	  end_table(1);
}


//---------------------------------------------------------------------------------

?>