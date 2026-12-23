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
/* Definition of the Supplier Transactions class to hold all the information for an accounts payable invoice or credit note
*/

/*
 * YIS::Modified::06082016::#60 - Additional charges
 * YIS::Modified::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice 
 * YIS::Modified::10082016::#67 - Associate quantity dimension with an item
 * 01032017::Removed Landed and Rejected
 * 27072017::Ticket#360: Capture item weight in Purchase transactions
 */
include_once($path_to_root . "/taxes/tax_calc.inc");

class supp_trans 
{

	var $grn_items; /*array of objects of class grn_item using the id as the pointer */
	var $gl_codes; /*array of objects of class gl_codes using a counter as the pointer */
	var $supplier_id;
	var $supplier_name;
	var $terms;
	
	var $tax_description;
	var $tax_group_id;
	var $tax_included;
	
	var $trans_type;	// invoice or credit

	var $Comments;
	var $tran_date;
	var $due_date;

	var $supp_reference;
	var $reference;
	var $ov_amount;
	var $ov_discount;
	var $ov_gst;
	var $gl_codes_counter=0;
	var $credit = 0;
	
	//YIS::Add::10012015::Added to carry any additional charges
	var $Misc;
	
	//YIS::Added::06082016::#60 - Additional charges
	var $service_charge = 0;
	var $passing_charge = 0;
	
	//06032017::Save project information
	var $dimension_id;
	
	
	//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
	var $freight_cost;
	var $roundoff;

	function supp_trans($trans_type)
	{
		$this->trans_type = $trans_type;
		/*Constructor function initialises a new Supplier Transaction object */
		$this->grn_items = array();
		$this->gl_codes = array();
	}

	//YIS::::Modified::15042014
	//YIS::Modified::08082016::#62 - Landed, Passed, Rejected
	//01032017::Removed landed and rejected, Added line comments
	//27072017::Ticket#360: Capture item weight in Purchase transactions
	function add_grn_to_trans($grn_item_id, $po_detail_item, $item_code, $item_description, 
		$qty_recd, $prev_quantity_inv, $this_quantity_inv, $order_price, $chg_price, 
		$std_cost_unit, $gl_code, $pkg_qty_recd, $prev_pkg_quantity_inv=0, $this_pkg_quantity_inv=0, $qty_passed=0, $line_comments='',
	        $unit_weight_received=0, $prev_unit_weight_inv=0, $this_unit_weight_inv=0)
	{
// 	    error_log(sprintf(_("YIS::supp_trans_class.inc::add_grn_to_trans()::unit_weight_received:: %s "), $unit_weight_received));
// 	    error_log(sprintf(_("YIS::supp_trans_class.inc::add_grn_to_trans()::prev_unit_weight_inv:: %s "), $prev_unit_weight_inv));
// 	    error_log(sprintf(_("YIS::supp_trans_class.inc::add_grn_to_trans()::this_unit_weight_inv:: %s "), $this_unit_weight_inv));
	    
		$this->grn_items[$grn_item_id] = new grn_item($grn_item_id, $po_detail_item, 
			$item_code, $item_description, $qty_recd, $prev_quantity_inv, $this_quantity_inv, 
			$order_price, $chg_price, $std_cost_unit, $gl_code, $this->tax_included,
			$pkg_qty_recd, $prev_pkg_quantity_inv, $this_pkg_quantity_inv, $qty_passed, $line_comments,
		        $unit_weight_received, $prev_unit_weight_inv, $this_unit_weight_inv);
		return 1;
	}

	function add_gl_codes_to_trans($gl_code, $gl_act_name, $gl_dim, $gl_dim2, $amount, $memo_)
	{
		$this->gl_codes[$this->gl_codes_counter] = new gl_codes($this->gl_codes_counter, 
			$gl_code, $gl_act_name, $gl_dim, $gl_dim2, $amount, $memo_);
		$this->gl_codes_counter++;
		return 1;
	}

	function remove_grn_from_trans($grn_item_id)
	{
	    unset($this->grn_items[$grn_item_id]);
	}
	function remove_gl_codes_from_trans($gl_code_counter)
	{
	     unset($this->gl_codes[$gl_code_counter]);
	}
	
	function is_valid_trans_to_post()
	{
		return (count($this->grn_items) > 0 || count($this->gl_codes) > 0 || 
			($this->ov_amount != 0) || ($this->ov_discount > 0));
	}
	
	function clear_items()
	{
		unset($this->grn_items);
		unset($this->gl_codes);
		$this->ov_amount = $this->ov_discount = $this->supplier_id = $this->service_charge = $this->passing_charge = $this->freight_cost = $this->roundoff = 0;
		
		$this->grn_items = array();
		$this->gl_codes = array();
	}
	
    function get_taxes($tax_group_id=null, $shipping_cost=0, $gl_codes=true)
    {
    	$items = array();
    	$prices = array();
    	
        if ($tax_group_id == null)
        	$tax_group_id = $this->tax_group_id;
        	
		// preload the taxgroup !
		$tax_group = get_tax_group_items_as_array($tax_group_id);    	
        
        foreach ($this->grn_items as $ln_itm) 
        {
        	$items[] = $ln_itm->item_code;
//        	$prices[] =round( ($ln_itm->this_quantity_inv * $ln_itm->taxfree_charge_price($tax_group_id, $tax_group)),
        	$prices[] =round( ($ln_itm->this_quantity_inv * $ln_itm->chg_price),
			 user_price_dec());
        }

        if ($tax_group_id == null)
        	$tax_group_id = $this->tax_group_id;
        $taxes = get_tax_for_items($items, $prices, $shipping_cost, $tax_group_id, 
        	$this->tax_included);

///////////////// Joe Hunt 2009.08.18

		if ($gl_codes)
		{
			foreach ($this->gl_codes as $gl_code)
			{
				$index = is_tax_account($gl_code->gl_code);
				if ($index !== false)
				{
					$taxes[$index]['Value'] += $gl_code->amount;
				}	
			}
		}	
////////////////		
        return $taxes;
    }		
	//
	//	Returns total invoice amount without taxes.
	//
    function get_total_taxfree($tax_group_id=null)
    {
    	$total = 0;
    	
		// preload the taxgroup !
		if ($tax_group_id != null)
			$tax_group = get_tax_group_items_as_array($tax_group_id);
		else 		
			$tax_group = null;    	
    	
		foreach ($this->grn_items as $ln_itm)
    		$total += round(($ln_itm->this_quantity_inv * $ln_itm->taxfree_charge_price($tax_group_id, $tax_group)),
			 user_price_dec());

   		foreach ($this->gl_codes as $gl_line)
   		{	//////// 2009-08-18 Joe Hunt
   			if (!is_tax_account($gl_line->gl_code))
   				$total += $gl_line->amount;
   		}	
   		return $total;
    }

	function get_items_total()
	{
		$total = 0;

		foreach ($this->grn_items as $ln_itm)
			$total += round($ln_itm->this_quantity_inv * $ln_itm->chg_price, user_price_dec());

		foreach ($this->gl_codes as $gl_line)
		{   //////// 2010-10-10 Joe Hunt
   			if (!is_tax_account($gl_line->gl_code) || $this->tax_included)
				$total += $gl_line->amount;
		}
		return $total;
	}
} /* end of class defintion */

class grn_item 
{

/* Contains relavent information from the purch_order_details as well to provide in cached form,
all the info to do the necessary entries without looking up ie additional queries of the database again */

	var $id;
	var $po_detail_item;
	var $item_code;
	var $item_description;
	var $qty_recd;
	var $prev_quantity_inv;
	var $this_quantity_inv;
	var $order_price;
	var $chg_price;
	var $std_cost_unit;
	var $gl_code;
	var $tax_included;
	
	//YIS::::Added::15042014
	var $pkg_qty_recd;
	var $prev_pkg_quantity_inv; //Adding for future reference only
	var $this_pkg_quantity_inv; //Adding for future reference only
	
	//YIS::Added::07082016::#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice 
	//var $qty_landed;
	var $qty_passed;
	//var $qty_rejected;
	
	var $line_comments;
	
	//27072017::Ticket#360: Capture item weight in Purchase transactions
	var $unit_weight_received;
	var $prev_unit_weight_inv;
	var $this_unit_weight_inv;
		

	//01032017::Added Line comments
	//27072017::Ticket#360: Capture item weight in Purchase transactions
	function grn_item ($id, $po_detail_item, $item_code, $item_description, $qty_recd, 
		$prev_quantity_inv, $this_quantity_inv, $order_price, $chg_price,
		$std_cost_unit, $gl_code, $tax_included, $pkg_qty_recd, $prev_pkg_quantity_inv=0, $this_pkg_quantity_inv=0, $qty_passed=0, $line_comments='',
	        $unit_weight_received=0, $prev_unit_weight_inv=0, $this_unit_weight_inv=0)
	{
		
		$this->id = $id;
		$this->po_detail_item = $po_detail_item;
		$this->item_code = $item_code;
		$this->item_description = $item_description;
		$this->qty_recd = $qty_recd;
		$this->prev_quantity_inv = $prev_quantity_inv;
		$this->this_quantity_inv = $this_quantity_inv;
		$this->order_price =$order_price;
		$this->chg_price = $chg_price;
		$this->std_cost_unit = $std_cost_unit;
		$this->gl_code = $gl_code;
		$this->tax_included = $tax_included;
		$this->pkg_qty_recd = $pkg_qty_recd;
		$this->prev_pkg_quantity_inv = $prev_pkg_quantity_inv;
		$this->this_pkg_quantity_inv = $this_pkg_quantity_inv;
		
		$this->qty_passed = $qty_passed;
		$this->line_comments = $line_comments;
		
		$this->unit_weight_received = $unit_weight_received;
		$this->prev_unit_weight_inv = $prev_unit_weight_inv;
		$this->this_unit_weight_inv = $this_unit_weight_inv;
		
// 		error_log(sprintf(_("YIS::supp_trans_class.inc::grn_item()::qty_recd:: %s "), $this->qty_recd));
// 		error_log(sprintf(_("YIS::supp_trans_class.inc::grn_item()::prev_quantity_inv:: %s "), $this->prev_quantity_inv));
// 		error_log(sprintf(_("YIS::supp_trans_class.inc::grn_item()::this_quantity_inv:: %s "), $this->this_quantity_inv));
		
		
// 		error_log(sprintf(_("YIS::supp_trans_class.inc::grn_item()::unit_weight_received:: %s "), $this->unit_weight_received));
// 		error_log(sprintf(_("YIS::supp_trans_class.inc::grn_item()::prev_unit_weight_inv:: %s "), $this->prev_unit_weight_inv));
// 		error_log(sprintf(_("YIS::supp_trans_class.inc::grn_item()::this_unit_weight_inv:: %s "), $this->this_unit_weight_inv));
		
	}
	
	function full_charge_price($tax_group_id, $tax_group=null)
	{
		return get_full_price_for_item($this->item_code, 
		  $this->chg_price, $tax_group_id, $this->tax_included, $tax_group);
	}
	
	function taxfree_charge_price($tax_group_id, $tax_group=null)
	{
//		if ($tax_group_id==null)
//			return $this->chg_price;
		return get_tax_free_price_for_item($this->item_code, $this->chg_price, 
		  $tax_group_id, $this->tax_included, $tax_group);
	}
}


class gl_codes 
{

	var $Counter;
	var $gl_code;
	var $gl_act_name;
	var $gl_dim;
	var $gl_dim2;
	var $amount;
	var $memo_;

	function gl_codes ($Counter, $gl_code, $gl_act_name, $gl_dim, $gl_dim2, $amount, $memo_)
	{

	/* Constructor function to add a new gl_codes object with passed params */
		$this->Counter = $Counter;
		$this->gl_code = $gl_code;
		$this->gl_act_name = $gl_act_name;
		$this->gl_dim = $gl_dim;
		$this->gl_dim2 = $gl_dim2;
		$this->amount = $amount;
		$this->memo_= $memo_;
	}
}

?>
