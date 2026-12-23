<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Added::23022017
    24082017::Ticket#389: Ability to create Service Order from Sales Order
    03102017::Ticket#433: Show service tax details in Service Order - Add new member variables 
    13122017::Ticket#484: Service Order Report Enhancement - Material planning details
    30012018::Ticket#553: Ability to modify service order receipts
    21102019::Feature#101::v3 Enhancement - Packing & Stuffing
    19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
***********************************************************************/
/* 
 * Definition of the service_order class to hold all the information for a service order and delivery
 * 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 * 24082017::Ticket#389: Ability to create Service Order from Sales Order
 * 20092017::Ticket#417: Ability to validate and approve/reject a service order issue. - Add new member variable dimension_id
 * 29122017::Ticket#519: Auto-calculate weight for line items in Direct Service Order entry
 * 30012018::Ticket#553: Ability to modify service order receipts
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */
class service_order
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

	var $less_charges;
	var $delivered_by=0;
	var $delivery_notes;
	var $delivery_date;//30012018::Ticket#553: Ability to modify service order receipts
	
	var $Misc;
	var $service_charge;
	var $passing_charge;
	
	var $dimension_id;
	
	var $sales_order=-1;//24082017::Ticket#389: Ability to create Service Order from Sales Order
	var $type;//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
	

	function service_order()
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

	//29072017::Ticket#361:: Capture item weight in Service Order Transactions
	//03102017::Ticket#433: Show service tax details in Service Order
// 	16092019::Feature#101::v3 Enhancement - Packing & Stuffing
	function add_to_order($line_no, $stock_id, $qty, $item_descr, $comments, $price, $uom, $req_del_date,
	        $qty_inv, $qty_recd, $unit_weight=0, $unit_weight_received=0, $unit_weight_invoiced=0
	    , $service_stock_id=0, $service_item_descr='',
	    $pkg_qty = 0, $pkg_qty_inv = 0, $pkg_qty_recd = 0, $pkg_uom = '',
	    $sales_order_no = 0, $sales_order_detail_no = 0, $buyer_order_no = 0, $so_slno = 0)
	{
		if (isset($qty) && $qty != 0)
		{
			$this->line_items[$line_no] = new so_line_details($line_no, $stock_id, $item_descr, $comments, $qty, $price, $uom,
			        $req_del_date, $qty_inv, $qty_recd, $unit_weight,
			    $unit_weight_received, $unit_weight_invoiced,
			    $service_stock_id, $service_item_descr,
			    $pkg_qty, $pkg_qty_inv, $pkg_qty_recd, $pkg_uom,
			    $sales_order_no, $sales_order_detail_no, $so_slno, $buyer_order_no);
			
			$this->lines_on_order++;
			return 1;
		}
		return 0;
	}

	//29072017::Ticket#361:: Capture item weight in Service Order Transactions
	//05102017::Ticket#433: Show service tax details in Service Order
// 	16092019::Feature#101::v3 Enhancement - Packing & Stuffing
	function update_order_item($line_no, $qty, $price, $req_del_date, $description="", 
	    $comments="", $unit_weight=0, $service_stock_id=0,$pkg_qty=0)
	{
		if ($description != "")
			$this->line_items[$line_no]->item_description = $description;
		$this->line_items[$line_no]->quantity = $qty;
		$this->line_items[$line_no]->price = $price;
		$this->line_items[$line_no]->req_del_date = $req_del_date;
		$this->line_items[$line_no]->item_description = $description;
		if ($comments != "")
		  $this->line_items[$line_no]->comments = $comments;
        $this->line_items[$line_no]->unit_weight= $unit_weight;
	
        $this->line_items[$line_no]->service_stock_id= $service_stock_id;
        $service_item_row = get_item($service_stock_id);
        
        $this->line_items[$line_no]->service_item_description= $service_item_row["description"];
        
        $this->line_items[$line_no]->pkg_quantity = $pkg_qty;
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

	//29072017::Ticket#361:: Capture item weight in Service Order Transactions
	function order_weight()
	{
	    $order_weight = 0;
	    if (count($this->line_items) > 0)
	    {
	        foreach ($this->line_items as $ordered_items)
	        {
	            $order_weight += $unit_weight;
	        }
	    }
	    return $order_weight;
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
	
	function line_man_quantity($line_no)
	{
	    $size = $this->line_items[$line_no]->length * $this->line_items[$line_no]->width * $this->line_items[$line_no]->quantity;
	    return $size;
	}
	function line_man_size($line_no)
	{
	    $size = $this->line_items[$line_no]->length * $this->line_items[$line_no]->width;
	    return $size;
	}
	
	function get_line_total($line_no)
	{
	    if ($this->line_items[$line_no]->length > 0 && $this->line_items[$line_no]->width > 0 
	            && $this->line_items[$line_no]->units != $this->line_items[$line_no]->m_units)
	    {
	        $line_total = round($this->line_items[$line_no]->length * $this->line_items[$line_no]->width * $this->line_items[$line_no]->quantity * $this->line_items[$line_no]->price,  user_price_dec());
	        return $line_total;
	    } 
	       else 
	    {
	        return round($this->line_items[$line_no]->quantity * $this->line_items[$line_no]->price,  user_price_dec());
	    }
	}
	
	//13122017::Ticket#484: Service Order Report Enhancement - Material planning details
	function get_material_requirements()
	{
	    //Methodology
	    //Use a name value pair array
	    //First construct multi dimensional array of data sheet requirements.
	    //Merge the duplicate items in the array into a unique array
	    $count = 0;
	    
	    $materialslist = array();
	    foreach ($this->line_items as $ln_itm) 
	    {
	        $datasheet_items = get_datasheet_item($ln_itm->stock_id);
	        $item_info = get_item($ln_itm->stock_id);
	        while ($datasheet_item=db_fetch($datasheet_items))
	        {
	            $qty_criteria = $datasheet_item['quantity_criteria'];
	            $wht_criteria = $datasheet_item['weight_criteria'];
	            switch ($qty_criteria)
	            {
	                case 1://Fixed
	                    $part_quantity = $datasheet_item['quantity'];
	                    break;
	                case 2://By Size
	                    $part_quantity = $item_info['m_size'] * $ln_itm->quantity * $datasheet_item['quantity'] / 100;
	                    break;
	                case 3://By Weight
	                    $part_quantity = $item_info['unit_weight'] * $ln_itm->quantity * $datasheet_item['quantity'] / 100;
	                    break;
	                case 4://By Quantity
	                    $part_quantity = $ln_itm->quantity * $datasheet_item['quantity'] / 100;
	                    break;
	            }
	            switch ($wht_criteria)
	            {
	                case 1://Fixed
	                    $part_weight = $datasheet_item['weight'];
	                    break;
	                case 2://By Size
	                    $part_weight = $item_info['m_size'] * $ln_itm->quantity * $datasheet_item['weight'] / 100;
	                    break;
	                case 3://By Weight
	                    $part_weight = $item_info['unit_weight'] * $ln_itm->quantity * $datasheet_item['weight'] / 100;
	                    break;
	                case 4://By Quantity
	                    $part_weight = $ln_itm->quantity * $datasheet_item['weight'] / 100;
	                    break;
	            }
	            $tmpArr = array(
    	                    'parent' => $datasheet_item['parent'],
    	                    'component' => $datasheet_item['component'], 	
    	                    'quantity' => $part_quantity,		
    	                    'weight' => $part_weight, 
	            );
	            $materialslist[] = $tmpArr;
	            
	            $count++;
	        }
	    }
	    
	    //Merge the duplicate elements
	    $out = array();
	    if (sizeof($materialslist) > 1)
	    {
	        foreach ($materialslist as $key => $value){
	            if (array_key_exists($value['component'], $out))
	            {
	                $out[$value['component']]['quantity'] += $value['quantity'];
	                $out[$value['component']]['weight'] += $value['weight'];
	            } else {
	                $out[$value['component']] = array('parent' => $value['parent'], 'component' => $value['component'], 'quantity' => $value['quantity'], 'weight' => $value['weight']);
	            }
	        }
	    } else {
	        $out = $materialslist;
	    }
	    
	    return $out;
	}
	
	//
	//	Returns taxes for PO/GRN.
	//	$receival=true in purchase receive context.
	//
	//03102017::Ticket#433: Show service tax details in Service Order
	function get_taxes($shipping_cost=null, $receival=false)
	{
		$items = array();
		$prices = array();
		if($shipping_cost==null)
			$shipping_cost = 0;//$this->freight_cost;

		foreach ($this->line_items as $ln_itm) {
		    $item_info = get_item($ln_itm->stock_id);
		    $quantity = $receival ? $ln_itm->qty_received : $ln_itm->quantity;
		    
		    $item_info_size = $item_info['m_size'] * $quantity;
			//$items[] = $ln_itm->stock_id;
			$items[] = $ln_itm->service_stock_id;
			$prices[] = round($ln_itm->price * $item_info_size,  user_price_dec());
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

	//21102019::Feature#101::v3 Enhancement - Packing & Stuffing - NEW
	function get_taxes_sto($shipping_cost=null, $receival=false)
	{
	    $items = array();
	    $prices = array();
	    if($shipping_cost==null)
	        $shipping_cost = 0;//$this->freight_cost;
	        
	        foreach ($this->line_items as $ln_itm) {
	            $item_quantity = $ln_itm->pkg_quantity > 0 ? $ln_itm->pkg_quantity * $ln_itm->quantity :  $ln_itm->quantity;
	            $item_qty_received = $ln_itm->pkg_qty_received > 0 ? $ln_itm->pkg_qty_received * $ln_itm->qty_received :  $ln_itm->qty_received;
	            
	            error_log("so_class.inc::item_quantity = " . $item_quantity);
	            error_log("so_class.inc::item_quantity received = " . $item_qty_received);
	            
	            $quantity = $receival ? $item_qty_received : $item_quantity;
	            
	            $items[] = $ln_itm->service_stock_id;
	            $prices[] = round($ln_itm->price * $quantity,  user_price_dec());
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
	//YIS::Modified::04082016::#60 - Handle additional charges
// 	function get_trans_total() {

// 		$total = 0;
// 		$dec = user_price_dec();

// 		foreach ($this->line_items as $ln_itm) {
// 			$items[] = $ln_itm->stock_id;
// 			$value = round($ln_itm->quantity * $ln_itm->price, $dec);
// 			$prices[] =$value;
// 			$total += $value;
// 		}

// 		if (!$this->tax_included ) {
// 			$taxes = get_tax_for_items($items, $prices, 0, $this->tax_group_id,
// 			$this->tax_included,  $this->tax_group_array);

// 			foreach($taxes as $tax)
// 				$total += round($tax['Value'], $dec);
// 		}
		
// 		$total -= $this->service_charge;
// 		$total -= $this->passing_charge;
		
// 		return $total;
// 	}

//23082017::Ticket#387: Use Manufacturing UOM for item in Service Order
//03102017::Ticket#433: Show service tax details in Service Order
//12122017::Ticket#483: Wrong order Total in Outstanding Service Order Inquiry - Commented this function
// function get_trans_total() {
    
//     $total = 0;
//     $dec = user_price_dec();
    
//     foreach ($this->line_items as $ln_itm) {
//         //$items[] = $ln_itm->stock_id;
//         $items[] = $ln_itm->service_stock_id;
//         $size = $ln_itm->length * $ln_itm->width * $ln_itm->quantity;
        
//         if ($size > 0)
//         {
//             $value = round($size* $ln_itm->price, $dec);
//         } else {
//             $value = round($ln_itm->quantity * $ln_itm->price, $dec);//If length and width == 0, then use the actual quantity, for eg. in case of UOM = KG
//         }
        
//         $prices[] =$value;
//         $total += $value;
//     }
    
//     return $total;
// }

//12122017::Ticket#483: Wrong order Total in Outstanding Service Order Inquiry
function get_trans_total() {
    
    $total = 0;
    $dec = user_price_dec();
    
    foreach ($this->line_items as $ln_itm) {
        //$items[] = $ln_itm->stock_id;
        $items[] = $ln_itm->service_stock_id;
        $size = $ln_itm->m_size * $ln_itm->quantity;
        
        //$value = round($ln_itm->quantity * $ln_itm->price, $dec);
        if ($size > 0)
        {
            $value = round($size * $ln_itm->price, $dec);
        } else {
            $value = round($ln_itm->quantity * $ln_itm->price, $dec);//If length and width == 0, then use the actual quantity, for eg. in case of UOM = KG
        }
        
        $prices[] =$value;
        $total += $value;
    }
    
    if (!$this->tax_included ) {
        $taxes = get_tax_for_items($items, $prices, 0, $this->tax_group_id,
                $this->tax_included,  $this->tax_group_array);
        
        foreach($taxes as $tax)
            $total += round($tax['Value'], $dec);
    }
    
    //     $total += $this->freight_cost;
    //     $total -= $this->service_charge;
    //     $total -= $this->passing_charge;
    //     $total += $this->roundoff;
    return $total;
}


} /* end of class defintion */

//YIS::Modified::13042014
//23082017::Ticket#387: Use Manufacturing UOM for item in Service Order
//03102017::Ticket#433: Show service tax details in Service Order
class so_line_details
{

	var $line_no;
	var $po_detail_rec;
	var $grn_item_id;
	
	var $stock_id;
	var $service_stock_id;
	
	var $item_description;
	var $service_item_description;
	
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

	//YIS::Add::13042014::Added packages
	var $pkg_quantity;		// current/entry quantity of PO line
	var $pkg_qty_inv;	// quantity already invoiced against this line
	var $receive_pkg_qty;	// current/entry GRN quantity
	var $pkg_qty_received;	// quantity already received against this line
	var $packages; //Quantity UOM of packages
	
	//YIS::Added::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
	var $qty_landed;
	var $qty_passed;
	var $qty_rejected;
	
	//YIS::Added::10082016::#67 - Associate quantity dimension with an item
	var $qty_dimension;
	
	var $comments;
	
	var $unit_weight;
	var $receive_unit_weight;
	var $unit_weight_received;
	var $unit_weight_invoiced;
	
	var $item_length;
	var $item_width;
	var $dimension_weight;
	var $item_warp;
	var $item_weft;
	var $finishing;
	var $item_unit_weight;
	var $m_units;//Manufacturing UOM
	var $m_size;//Manufacturing size
	var $item_size;
	var $item_color;
	var $item_base;
	
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//Ability to create Stuffing Order from Sales Order
	var $sales_order_no;
	var $sales_order_detail_no;
	var $buyer_order_no;
	var $so_slno;
	//YIS::Modified::13042014::Added pkg
	//YIS::Modified::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
	//29072017::Ticket#361:: Capture item weight in Service Order Transactions
	//03102017::Ticket#433: Show service tax details in Service Order
	//29122017::Ticket#519: Auto-calculate weight for line items in Direct Service Order entry
// 	16092019::Feature#101::v3 Enhancement - Packing & Stuffing
	function so_line_details($line_no, $stock_item, $item_descr, $comments, $qty, $prc, $uom, $req_del_date,
	        $qty_inv, $qty_recd, $unit_weight=0, $unit_weight_received=0, 
	    $unit_weight_invoiced=0, $service_stock_item='', $service_item_descr='',
	    $pkg_qty = 0, $pkg_qty_inv = 0, $pkg_qty_recd = 0, $pkg_uom = '',
	    $sales_order_no=0, $sales_order_detail_no=0, $so_slno=0, $buyer_order_no=0)
	{
		/* Constructor function to add a new LineDetail object with passed params */
		$this->line_no = $line_no;
		$this->stock_id = $stock_item;
		$this->service_stock_id = $service_stock_item;
		
		$item_row = get_item($stock_item);
		if (!$item_row)
			return;

		$this->descr_editable = $item_row["editable"];
		if ($item_descr == null || !$this->descr_editable)
			$this->item_description = $item_row["description"];
		else
			$this->item_description = $item_descr;
		
        $service_item_row = get_item($service_stock_item);
        $this->service_item_description = $service_item_row["description"];
		$this->comments = $comments;
		
		$this->quantity = $qty;
		$this->req_del_date = $req_del_date;
		$this->price = $prc;
//		$this->units = $uom;
		$this->tax_type = $item_row["tax_type_id"];
		$this->tax_type_name = $item_row["tax_type_name"];
		$this->units = $item_row["units"];
		
		$this->item_length = $item_row["item_length"];
		$this->item_width = $item_row["item_width"];
		$this->dimension_weight = $item_row["dimension_weight"];
		$this->item_warp = $item_row["item_warp"];
		$this->item_weft = $item_row["item_weft"];
		$this->item_unit_weight = $item_row["unit_weight"];
		$this->m_units = $item_row["m_units"];
		$this->m_size = $item_row["m_size"];
		$this->item_size = $item_row["item_size"];
		$this->item_color = $item_row["item_color"];
		$this->item_base = $item_row["item_base"];
		
		$this->qty_received = $qty_recd;
		$this->qty_inv = $qty_inv;
		$this->receive_qty = 0;	/*initialise these last two only */
		$this->standard_cost =0;
		$this->grn_item_id = $grn_item_id;
		
		if ($unit_weight == 0)
		{
		    //Calculate the weight using stock master information
		    $unit_weight = $item_row["unit_weight"] * $qty;
		}
		$this->unit_weight= $unit_weight;
		$this->receive_unit_weight= 0;
		$this->unit_weight_received= $unit_weight_received;
		$this->unit_weight_invoiced= $unit_weight_invoiced;
		
		//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
		$this->pkg_quantity = $pkg_qty;
		$this->packages = $pkg_uom;
		$this->pkg_qty_received = $pkg_qty_recd;
		$this->pkg_qty_inv = $pkg_qty_inv;
		$this->receive_pkg_qty = 0;
		
		$this->sales_order_no = $sales_order_no;
		$this->sales_order_detail_no = $sales_order_detail_no;
		$this->buyer_order_no = $buyer_order_no;
		$this->so_slno = $so_slno;
		//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
	}

	//03102017::Ticket#433: Show service tax details in Service Order
	function taxfree_charge_price($po)
	{
		//return get_tax_free_price_for_item($this->stock_id, $this->price, $po->tax_group_id, $po->tax_included, $po->tax_group_array);
	    return get_tax_free_price_for_item($this->service_stock_id, $this->price, $po->tax_group_id, $po->tax_included, $po->tax_group_array);
	}
}

?>
