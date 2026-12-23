<?php
/**********************************************************************
    20042016::Ability to update package count in Outstanding PO maintenance-->Receive 
    07082016::Ticket#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
    01032017::Removed landed, rejected and added line comments
    13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
    27072017::Ticket#360: Capture item weight in Purchase transactions
    17082017::Ticket#352 - Ability to create Purchase Order from Sales Order
    18092017::Ticket#398: Show tax rate against each row item for Sales and Purchase transactions. - NEW
    10102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size - NEW
***********************************************************************/
/* Definition of the purch_order class to hold all the information for a purchase order and delivery
*/

/*
 * 13042014
 * 10052014::Added charges
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 29122017::Ticket#522: Auto-calculate weight for line items in Direct Purchase Order entry
 */
class purch_order
{

	var $trans_type; // order/grn/invoice (direct)
	var $line_items;
	var $curr_code;
	var $supp_ref;
	var $delivery_address;
	var $Comments;
	var $Location;
	var $supplier_id;
	var $supplier_name;
	var $orig_order_date;
	var $due_date;
	var $order_no; /*Only used for modification of existing orders otherwise only established when order committed */
	var $lines_on_order = 0;
	var $credit;
	var $tax_group_id;
	var $tax_group_array = null; // saves db queries
	var $tax_included; // type of prices
	var $terms;

	var $reference;

	var $less_charges;//YIS::Added::10052014
	var $delivered_by=0;//YIS::Added::10052014
	var $delivery_notes;//YIS::Added::10052014
	
	var $Misc;
	
	//YIS::Added::04082016::#60 - Charges to be deducted
	var $service_charge;
	var $passing_charge;
	
	//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
	var $freight_cost;
	var $roundoff;
	
	//06032017::Save project information
	var $dimension_id;
	
	//01072017::Ticket#325: Purchase Order - Required by should be moved to header
	var $req_del_date;
	
	//17082017::Ticket#352 - Ability to create Purchase Order from Sales Order
	var $sales_order=-1;
	

	function purch_order()
	{
		/*Constructor function initialises a new purchase order object */
		$this->line_items = array();
		$this->lines_on_order = $this->order_no = $this->supplier_id = 0;
	}

	function set_supplier($supplier_id, $supplier_name, $curr_code, $tax_group_id, $tax_included)
	{
		$this->supplier_id = $supplier_id;
		$this->supplier_name = $supplier_name;
		$this->curr_code = $curr_code;
		$this->tax_group_id = $tax_group_id;
		$this->tax_included = $tax_included;
		$this->tax_group_array = get_tax_group_items_as_array($tax_group_id);
	}
	
	//18092017::Ticket#398: Show tax rate against each row item for Sales and Purchase transactions. - NEW
	function get_item_tax_rate($stock_id)
	{
	    $item_taxes = get_taxes_for_item($stock_id, $this->tax_group_array);
	    if ($item_taxes != null)
	    {
	        $tax_multiplier = 0;
	        foreach ($item_taxes as $tax_item)
	        {
	            $tax_multiplier += $tax_item['rate'];
	        }
	    }
	    return $tax_multiplier;
	}
	

	//YIS::Modified::13042014::Added pkg items
	//YIS::Modified::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
	//YIS::Modified::01032017::Removed landed, rejeceted and added line_comments
	//27072017::Ticket#360: Capture item weight in Purchase transactions
	function add_to_order($line_no, $stock_id, $qty, $item_descr, $price, $uom, $req_del_date,
							$qty_inv, $qty_recd, $pkg_qty, $pkg_qty_inv=0, $pkg_qty_recd=0, $qty_passed=0, $qty_dimension=0, $line_comments='',
	        $unit_weight=0, $unit_weight_received=0, $unit_weight_invoiced=0)
	{
		if (isset($qty) && $qty != 0)
		{
		    $item_tax_rate = $this->get_item_tax_rate($stock_id);
		    
			$this->line_items[$line_no] = new po_line_details($line_no, $stock_id, $item_descr, $qty, $price, $uom,
				$req_del_date, $qty_inv, $qty_recd, $pkg_qty, $pkg_qty_inv, $pkg_qty_recd, 0, $qty_passed, $qty_dimension, $line_comments,
			        $unit_weight, $unit_weight_received, $unit_weight_invoiced, $item_tax_rate);
			
			$this->lines_on_order++;
			return 1;
		}
		return 0;
	}

	//YIS::Modified::13042014::Added pkg items
	//YIS::Modified::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
	//YIS::Modified::01032017::Removed landed, rejeceted and added line_comments
	//27072017::Ticket#360: Capture item weight in Purchase transactions
	function update_order_item($line_no, $qty, $price, $req_del_date, $description="", $pkg_qty, $qty_passed=0, $qty_dimension=0, $line_comments='',
	        $unit_weight=0, $unit_weight_received=0, $unit_weight_invoiced=0)
	{
		if ($description != "")
			$this->line_items[$line_no]->item_description = $description;
		$this->line_items[$line_no]->quantity = $qty;
		$this->line_items[$line_no]->price = $price;
		$this->line_items[$line_no]->req_del_date = $req_del_date;
		$this->line_items[$line_no]->item_description = $description;
		$this->line_items[$line_no]->pkg_quantity = $pkg_qty;//YIS::Added

		$this->line_items[$line_no]->qty_passed = $qty_passed;
		
		$this->line_items[$line_no]->qty_dimension = $qty_dimension;
		$this->line_items[$line_no]->line_comments = $line_comments;
		
		$this->line_items[$line_no]->unit_weight= $unit_weight;
		$this->line_items[$line_no]->unit_weight_received= $unit_weight_received;
		$this->line_items[$line_no]->unit_weight_invoiced= $unit_weight_invoiced;
	}

	function remove_from_order($line_no)
	{
		array_splice($this->line_items, $line_no, 1);
	}

	function order_has_items()
	{
		return count($this->line_items) != 0;
	}

	function clear_items()
	{
    	unset($this->line_items);
		$this->line_items = array();

		$this->lines_on_order = 0;
		$this->order_no = 0;
	}

	//10102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
	function order_has_item($stock_code)
	{
	    $has_item  = false;
	    if (count($this->line_items) > 0)
	    {
	        foreach ($this->line_items as $ordered_items)
	        {
	            if ($ordered_items->stock_id == $stock_code)
	                return true;
	        }
	    }
	    return $has_item;
	}

	function any_already_received()
	{
		/* Checks if there have been deliveries or invoiced entered against any of the line items */
		if (count($this->line_items) > 0)
		{
		   	foreach ($this->line_items as $ordered_items)
		   	{
				if ($ordered_items->qty_received != 0 || $ordered_items->qty_inv != 0)
				{
					return 1;
				}
		   	}
		}
		return 0;
	}

	function some_already_received($line_no)
	{
		/* Checks if there have been deliveries or amounts invoiced against a specific line item */
		if (count($this->line_items) > 0)
		{
		   	if ($this->line_items[$line_no]->qty_received != 0 ||
		   		$this->line_items[$line_no]->qty_inv != 0)
		 	{
				return 1;
		   	}
		}
		return 0;
	}

	function some_in_grn()
	{
	    /* Checks if there have been deliveries or invoiced entered against any of the line items */
	    if (count($this->line_items) > 0)
	    {
	        foreach ($this->line_items as $ordered_items)
	        {
	            if ($ordered_items->receive_qty != 0)
	            {
	                return 1;
	            }
	        }
	    }
	    return 0;
	}
	
	//
	//	Returns taxes for PO/GRN.
	//	$receival=true in purchase receive context.
	//
	function get_taxes($shipping_cost=null, $receival=false)
	{
		$items = array();
		$prices = array();
		if($shipping_cost==null)
			$shipping_cost = 0;//$this->freight_cost;

		foreach ($this->line_items as $ln_itm) {
			$items[] = $ln_itm->stock_id;
			$prices[] = round($ln_itm->price * ($receival ? $ln_itm->receive_qty : $ln_itm->quantity),  user_price_dec());
		}
		$taxes = get_tax_for_items($items, $prices, $shipping_cost,
		  $this->tax_group_id, $this->tax_included,  $this->tax_group_array);

    	// Adjustment for swiss franken, we always have 5 rappen = 1/20 franken
	    if ($this->curr_code == 'CHF') {
			$val = $taxes['1']['Value'];
			$val1 = (floatval((intval(round(($val*20),0)))/20));
			$taxes['1']['Value'] = $val1;
		}
		return $taxes;
	}

	/*
		Returns order value including all taxes
	*/
	//04082016::Ticket#60 - Handle additional charges
	//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
	function get_trans_total() {

		$total = 0;
		$dec = user_price_dec();

		foreach ($this->line_items as $ln_itm) {
			$items[] = $ln_itm->stock_id;
			$value = round($ln_itm->quantity * $ln_itm->price, $dec);
			$prices[] =$value;
			$total += $value;
		}

		if (!$this->tax_included ) {
			$taxes = get_tax_for_items($items, $prices, 0, $this->tax_group_id,
			$this->tax_included,  $this->tax_group_array);

			foreach($taxes as $tax)
				$total += round($tax['Value'], $dec);
		}
		
		$total += $this->freight_cost;
		
		$total -= $this->service_charge;
		$total -= $this->passing_charge;
		
		$total += $this->roundoff;
		
		return $total;
	}

} /* end of class defintion */

//YIS::Modified::13042014
class po_line_details
{

	var $line_no;
	var $po_detail_rec;
	var $grn_item_id;
	var $stock_id;
	var $item_description;
	var $price;
	var $units;
	var $req_del_date;
	var $tax_type;
	var $tax_type_name;

	var $quantity;		// current/entry quantity of PO line
	var $qty_inv;	// quantity already invoiced against this line
	var $receive_qty;	// current/entry GRN quantity
	var $qty_received;	// quantity already received against this line

	var $standard_cost;
	var $descr_editable;

	var $pkg_quantity;		// current/entry quantity of PO line
	var $pkg_qty_inv;	// quantity already invoiced against this line
	var $receive_pkg_qty;	// current/entry GRN quantity
	var $pkg_qty_received;	// quantity already received against this line
	var $packages; //Quantity of packages
	
	//YIS::Added::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
	var $qty_passed;
	
	//YIS::Added::10082016::#67 - Associate quantity dimension with an item
	var $qty_dimension;
	
	var $line_comments;
	
	
	var $unit_weight;
	var $receive_unit_weight;
	var $unit_weight_received;
	var $unit_weight_invoiced;
	
	var $tax_rate;

	//YIS::Modified::13042014::Added pkg
	//YIS::Modified::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
	//YIS::Modified::01032017::Added line_comments
	//27072017::Ticket#360: Capture item weight in Purchase transactions
	//29122017::Ticket#522: Auto-calculate weight for line items in Direct Purchase Order entry
	function po_line_details($line_no, $stock_item, $item_descr, $qty, $prc, $uom, $req_del_date,
		$qty_inv, $qty_recd, $pkg_qty, $pkg_qty_inv=0, $pkg_qty_recd=0, $grn_item_id=0, $qty_passed=0, $qty_dimension=0, $line_comments='', 
	        $unit_weight=0, $unit_weight_received=0, $unit_weight_invoiced=0, $tax_rate=0)
	{
	    
		/* Constructor function to add a new LineDetail object with passed params */
		$this->line_no = $line_no;
		$this->stock_id = $stock_item;
		$item_row = get_item($stock_item);
		if (!$item_row)
			return;

		$this->descr_editable = $item_row["editable"];
		if ($item_descr == null || !$this->descr_editable)
			$this->item_description = $item_row["description"];
		else
			$this->item_description = $item_descr;
		$this->quantity = $qty;
		$this->req_del_date = $req_del_date;
		$this->price = $prc;
//		$this->units = $uom;
		$this->tax_type = $item_row["tax_type_id"];
		$this->tax_type_name = $item_row["tax_type_name"];
		$this->units = $item_row["units"];
		$this->qty_received = $qty_recd;
		$this->qty_inv = $qty_inv;
		$this->receive_qty = 0;	/*initialise these last two only */
		$this->standard_cost =0;
		$this->grn_item_id = $grn_item_id;

		$this->pkg_quantity = $pkg_qty;
		$this->pkg_qty_inv = $pkg_qty_inv;
		$this->receive_pkg_qty = 0;
		$this->pkg_qty_received = $pkg_qty_recd;

		$this->packages = $item_row["packages"];
		
		$this->qty_passed =$qty_passed;
		
		$this->qty_dimension = $qty_dimension;
		
		$this->line_comments = $line_comments;
		
		if ($unit_weight == 0)
		{
		    //Calculate the weight using stock master information
		    $unit_weight = $item_row["unit_weight"] * $qty;
		}
		
		$this->unit_weight= $unit_weight;
		$this->receive_unit_weight= 0;
		$this->unit_weight_received= $unit_weight_received;
		$this->unit_weight_invoiced= $unit_weight_invoiced;
		
		$this->tax_rate = $tax_rate;
	}

	function taxfree_charge_price($po)
	{
		return get_tax_free_price_for_item($this->stock_id, $this->price,
		  $po->tax_group_id, $po->tax_included, $po->tax_group_array);
	}
}

?>
