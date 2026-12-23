<?php

$path_to_root = "../..";
include_once($path_to_root . "/sales/includes/cart_class.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/dimensions/includes/dimensions_db.inc");


//List of customers
function customer_list($inactive=0)
{
    $sql = "SELECT debtor_no, name FROM ".TB_PREF."debtors_master WHERE 1=1";
    if ($inactive == 0)
        $sql .= " AND inactive = 0";
    $result = db_query($sql, "could not get customer list");
    
    $item_index = 0;
    while ($data = db_fetch($result, "error"))
    {
        $info[$item_index]['debtor_no']					= $data['debtor_no'];
        $info[$item_index]['name']					= $data['name'];
        $item_index++;
    }
    return $info;
}

function sales_get($trans_no, $trans_type) {
    global $systypes_array;
    try {
        $cart											= null;
        $cart											= new Cart($trans_type, $trans_no);
        $info['ref']							= $cart->reference;
        $info['customer_currency']							= $cart->customer_currency;
        $info['comments']					= $cart->Comments;
        $info['order_date']				= $cart->document_date;
        $info['payment']					= $cart->payment;
        $info['payment_terms']		= $cart->payment_terms;
        $info['due_date']					= $cart->due_date;
        $info['phone']						= $cart->phone;
        $info['cust_ref']					= $cart->cust_ref;
        $info['delivery_address']	= $cart->delivery_address;
        $info['ship_via']					= $cart->ship_via;
        $info['deliver_to']				= $cart->deliver_to;
        $info['delivery_date']		= $cart->due_date;
        $info['location']					= $cart->Location;
        $info['freight_cost']			= $cart->freight_cost;
        $info['email']						= $cart->email;
        $info['customer_id']			= $cart->customer_id;
        $info['customer_name']			= $cart->customer_name;
        $info['branch_id']				= $cart->Branch;
        $info['sales_type']				= $cart->sales_type;
        
        if ($cart->dimension_id != null)
            $dimname = get_dimension_string($cart->dimension_id);
        else 
            $dimname = "NIL";
        
            $info['project']			= $dimname;
        $info['dimension_id']			= $cart->dimension_id;
        $info['dimension2_id']		= $cart->dimension2_id;
        $info['trans_type']				= $systypes_array[$cart->trans_type];//$systypes_array[$cart->trans_type],
        
        $item_index = 0;
        foreach($cart->line_items as $item) {
            $info['line_items'][$item_index]['id']					= $item->id;
            $info['line_items'][$item_index]['stock_id']		= $item->stock_id;
            $info['line_items'][$item_index]['qty']					= $item->quantity;
            $info['line_items'][$item_index]['units']				= $item->units;
            
            $info['line_items'][$item_index]['package_quantity']					= $item->package_quantity;
            $info['line_items'][$item_index]['packages']				= $item->packages;
            
               $info['line_items'][$item_index]['total_quantity']				= $item->total_quantity;
                
                $info['line_items'][$item_index]['quantity_delivered']				= $item->total_quantity_done;
            $info['line_items'][$item_index]['price']				= $item->price;
            $info['line_items'][$item_index]['discount']		= $item->discount_percent;
            $info['line_items'][$item_index]['description']	= $item->item_description;
            $item_index++;
        }
        
        $sub_total					= $cart->get_items_total() + $cart->freight_cost;
        $display_sub_total	= price_format($sub_total);
        $display_total			= $cart->get_trans_total();
        
        $info['sub_total']			= $sub_total;
        $info['display_total']	= $display_total;
    } catch (Exception $e) {
        return array('success' => 0, 'msg' => $e->getMessage());
    }
    
    return $info;
}
