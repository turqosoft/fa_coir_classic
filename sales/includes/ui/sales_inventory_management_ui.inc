<?php
/*
 * Created on Dec 7, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */

 function display_inventory_summary($branch_id, $editable_items=false)
{
	global $SysPrefs;

	//display_heading($title);

    div_start('items_table');
	start_table(TABLESTYLE, "colspan=8 width=90%");
	$th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Unit"), _("Sold"), "");

	table_header($th);

	$stock = "";
	$stock = get_customer_stock($branch_id);

//display_warning(sprintf(_("ROSH::sales_inventory_management_ui.inc::display_inventory_summary::branch:: %s "), $branch_id));

//display_warning(sprintf(_("ROSH::sales_inventory_management_ui.inc::display_inventory_summary::stock:: %s "), $stock));
	$k = 0;
	while ($item = db_fetch($stock))
	{
	        alt_table_row_color($k);

	        label_cell($item['sc']);
	        label_cell($item['sd']);

	        $item_result_category = get_item($item['sc']);
	        label_cell($item_result_category['category_description']);
	        //label_cell("TEST");

	        qty_cell($item['sq'], false, get_qty_dec($item['sc']));
	        label_cell($item['su']);
	       // qty_cell("", false, get_qty_dec($item['sc']));
	        text_cells(null,'qty_sold', null, 10, 15);
	        end_row();
	}

	end_table(1);

	submit_center_first('ProcessOrder', "Update",  _('Check entered data and save document'), 'default');

//	$id = find_submit('Edit');
//	$has_marked = false;
//
//	foreach ($order->get_items() as $line_no=>$stock_item)
//	{
//
//		$line_total = round($stock_item->qty_dispatched * $stock_item->price * (1 - $stock_item->discount_percent),
//		   user_price_dec());
//
//		$qoh_msg = '';
//		if (!$editable_items || $id != $line_no)
//		{
//			if (!$SysPrefs->allow_negative_stock() && is_inventory_item($stock_item->stock_id) &&
//				$order->trans_type != ST_SALESORDER && $order->trans_type!=ST_SALESQUOTE) {
//				$qoh = get_qoh_on_date($stock_item->stock_id,
//					$_POST['Location'], $_POST['delivery_date']);
//				if (($stock_item->qty_dispatched -$stock_item->qty_done) > $qoh)
//				{
//					// oops, we don't have enough of one of the component items
//					start_row("class='stockmankobg'");
//					$qoh_msg .= $stock_item->stock_id . " - " . $stock_item->item_description . ": " .
//					_("Quantity On Hand") . " = "
//					. number_format2($qoh, get_qty_dec($stock_item->stock_id)) . '<br>';
//					$has_marked = true;
//				 } else
//					alt_table_row_color($k);
//			} else {
//				alt_table_row_color($k);
//			}
//
//			view_stock_status_cell($stock_item->stock_id);
//
//			label_cell($stock_item->item_description );
//
//
//	//Comment::Rosh::Add::17092013
//			label_cell($stock_item->category_description);
//
//			$dec = get_qty_dec($stock_item->stock_id);
//			qty_cell($stock_item->qty_dispatched, false, $dec);
//
//			if ($order->trans_no!=0)
//				qty_cell($stock_item->qty_done, false, $dec);
//
//			label_cell($stock_item->units);
//
//	//Comment::Rosh::Add::27072013
//			qty_cell($stock_item->package_quantity, false, $dec);
//	//Comment::Rosh::Add::27072013
//			label_cell($stock_item->packages);
//
//			amount_cell($stock_item->price);
//
//			percent_cell($stock_item->discount_percent * 100);
//			amount_cell($line_total);
//
//			if ($editable_items)
//			{
//				edit_button_cell("Edit$line_no", _("Edit"),
//				_('Edit document line'));
//				delete_button_cell("Delete$line_no", _("Delete"),
//				_('Remove line from document'));
//			}
//			end_row();
//		}
//		else
//		{
//			sales_order_item_controls($order, $k,  $line_no);
//		}
//
//		$total += $line_total;
//	}
//
//	if ($id==-1 && $editable_items)
//		sales_order_item_controls($order, $k);
//
//	$colspan = 8;
//	if ($order->trans_no!=0)
//		++$colspan;
//	start_row();
//	label_cell(_("Shipping Charge"), "colspan=$colspan align=right");
//	small_amount_cells(null, 'freight_cost', price_format(get_post('freight_cost',0)));
//	label_cell('', 'colspan=2');
//	end_row();
//	$display_sub_total = price_format($total + input_num('freight_cost'));
//	label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right","align=right", 2);
//	$taxes = $order->get_taxes(input_num('freight_cost'));
//	$tax_total = display_edit_tax_items($taxes, $colspan, $order->tax_included, 2);
//
//	$display_total = price_format(($total + input_num('freight_cost') + $tax_total));
//
//	start_row();
//	label_cells(_("Amount Total"), $display_total, "colspan=$colspan align=right","align=right");
//	submit_cells('update', _("Update"), "colspan=2 align='center'", _("Refresh"), true);
//	end_row();

    div_end();
}

// ------------------------------------------------------------------------------

?>
