<?php
/**********************************************************************
    Copyright (C) YIS.
    1.2.1	Ability to modify package count: Invoice against sales delivery
    1.10.2 & 1.11.2 Carry over sales order number to Delivery and Invoice
    13062017::Ticket#301-Handle assortment packages in Sales Orders
    20062017::Ticket#310-Handle assortment packages in Sales Orders - Packing slip Excel
    21062017::Ticket#312-Handle assortment packages in Sales Orders - Assorted order report Excel with item list
    20072017::Ticket#345: Customer credit note - Tax not adding up and displaying
    19102017::Ticket#374: Ability to track Shipments
    18062018::Ticket#336: Ability to generate custom document reference number for transactions
***********************************************************************/
/* Definition of the cart class
this class can hold all the information for:

i)   a sales order
ii)  an invoice
iii) a credit note
iv)  a delivery note
*/

include_once($path_to_root . "/inventory/includes/inventory_db.inc");
//include_once($path_to_root . "/sales/includes/db/stuffing_plan_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

class cart
{
	var $trans_type; // invoice, order, quotation, delivery note ...
	var $trans_no = array();// array (num1=>ver1,..) or 0 for new
	var $so_type = 0;		// for sales order: simple=0 template=1
	var $cart_id;		// used to detect multi-tab edition conflits
	var $line_items;  //array of objects of class line_details

	var $src_docs = array();	// array of arrays(num1=>ver1,...) or 0 for no src
	var $src_date;			// src document date (for info only)

	var $document_date;
	var $due_date;
	var $sales_type; // set to the customer's sales type
	var $sales_type_name; // set to customer's sales type name
	var $tax_included;

	var $customer_currency; // set to the customer's currency
	var $default_discount; // set to the customer's discount %
	var $customer_name;

	//Comment::YIS::Add::12012014
	var $customer_abbr;

	var $customer_id;
	var $Branch;
	var $email;

	var $deliver_to;
	var $delivery_address;
	var $notify_address;
	var $phone;

	var $cust_ref;
	var $reference;
	var $Comments;
	
	//Comment::YIS::Add::08022014::Added to carry LR#,Freight,date,weight during invoice update
	var $Misc;
	
	//YIS::Added::07062016::Service charges
	var $service_charge=0;
	
	var $Location;
	var $location_name;
	var $order_no; 		// the original order number

	var $ship_via;
	var $freight_cost = 0;

	var $tax_group_id;
	var $tax_group_name;
	var $tax_group_array = null; // saves db queries
	var $price_factor;	 // ditto for price calculations

	var	$pos;			// user assigned POS (contains cash accont number/name)
	var $cash_discount;	// not used as of FA 2.1
	var $dimension_id;
	var $dimension2_id;
	var $payment;
	var $payment_terms; // cached payment terms
	var $credit;
	
	/*
	 * Stuffing plan
	 */
	var $container_height;
	var $container_width;
	var $container_depth;
	var $space_availability;
	var $packing_correction;
	var $stuffing_date;
	var $stuffing_correction;
	
	var $delivery_ref;
	

	//-------------------------------------------------------------------------
	//
	//  $trans_no==0 => open new/direct document
	//  $trans_no!=0 && $prep_child==false => update with parent constarints for reedition
	//  $trans_no!=0 && $prep_child==true => prepare for child doc entry
	//
	function Cart($type, $trans_no=0, $prep_child=false) {
		/*Constructor function initialises a new shopping cart */
	    //error_log(sprintf(_("YIS::cart_class.inc::Cart()::Trans#***:: %s "), $trans_no));
		$this->line_items = array();
		$this->sales_type = "";
		if ($type == ST_SALESQUOTE)
			$this->trans_type = $type;
		if ($type == ST_SALESORDER_STUFFING || $type == ST_STUFFING)
			$this->trans_type = $type;
		else
			$this->trans_type = ST_SALESORDER;
		$this->dimension_id = 0;
		$this->dimension2_id = 0;
		$this->pos = get_sales_point(user_pos());
		$this->read($type, $trans_no, $prep_child);
		$this->cart_id = uniqid('');
		//error_log(sprintf(_("YIS::cart_class.inc::Cart()::Trans# after read***:: %s "), $this->order_no));
	}

	/*
		Optional sorting items by stock_id.
	*/
	function _cmp_lines($a, $b)
	{
		return strcmp($a->stock_id, $b->stock_id);
	}

	/*
		Returns items array optionally sorted by item code.
	*/
	function get_items()
	{
		global $sort_sales_items;

		$items = $this->line_items;
		if (@$sort_sales_items)
			uasort($items, array($this, '_cmp_lines'));

		return $items;
	}
	//
	//	Prepare cart to new child document entry, just after initial parent doc read.
	//
	//YIS::Modified::10052016::1.10.2	Delivery against sales Order – Carry over the reference number from Sales order
	//YIS::Modified::10052016::1.11.2	Invoice against sales Delivery – Carry over the reference number from Sales Delivery
	function prepare_child()
	{
		
		global $Refs;
		
		$type = get_child_type($this->trans_type);
		$this->trans_type = $type;
		
		/*
		 * YIS::MOdified::10052016::Do not get new reference number for delivery and invoice. Carry over from sales order
		 * 07032017::Commented the feature
		 */
		//if ($type != ST_CUSTDELIVERY && $type != ST_SALESINVOICE && $type != ST_STUFFING)
		$this->reference = $Refs->get_next($this->trans_type);
		
		if ($type == ST_CUSTCREDIT)
		    $this->src_date = $this->document_date;

		$this->document_date = new_doc_date();

		for($line_no = 0; $line_no < count($this->line_items); $line_no++) {
			$line = &$this->line_items[$line_no];
			$line->src_id = $line->id; // save src line ids for update
			$line->qty_dispatched = $type == ST_CUSTCREDIT ? '0' : $line->quantity - $line->qty_done;
			$line->qty_old = 0;
			
			//YIS::09062015::Added
			$line->package_quantity_dispatched = $type == ST_CUSTCREDIT ? '0' : $line->package_quantity - $line->package_quantity_done;
			$line->package_quantity_old = 0;
				
		}
		unset($line);

		if ($type == ST_CUSTDELIVERY || $type == ST_STUFFING) {
			$this->order_no = key($this->trans_no);
			$cust = get_customer($this->customer_id);
			$this->dimension_id = $cust['dimension_id'];
			$this->dimension2_id = $cust['dimension2_id'];
		}
		if ($type == ST_SALESINVOICE) {
			$this->due_date = get_invoice_duedate($this->payment, $this->document_date);
		}

		$this->src_docs = $this->trans_no;
		$this->trans_no = 0;
	}

	//
	//	Prepares transaction for reedition updating with parent transaction data
	//
	function set_parent_constraints($sodata, $src_no) {

		$srcdetails = get_sales_parent_lines($this->trans_type, $src_no);
		$src_type = get_parent_type($this->trans_type);

		// calculate & save: qtys on other docs and free qtys on src doc
		$line_no = 0; $src_docs = array();
		// Loop speed optimisation below depends on fact
		// that child line_items contains subset of parent lines in _the_same_ order !
		while (($line_no < count($this->line_items)) && ($srcline = db_fetch($srcdetails))) {
			$line = &$this->line_items[$line_no];
			$src_docs[] = $src_type == ST_SALESORDER ?  $srcline['order_no'] : $srcline['debtor_trans_no'];
			if ($srcline['id'] == $line->src_id) {
				if ($this->trans_type == ST_SALESINVOICE)
					$line->src_no = $srcline['debtor_trans_no'];
				$line->qty_old = $line->qty_dispatched = $line->quantity;
				$line->quantity += $srcline['quantity'] -
					($src_type==ST_SALESORDER ? $srcline['qty_sent'] : $srcline['qty_done']); // add free qty on src doc
				
				//YIS::09062015::Added
				$line->package_quantity_old = $line->package_quantity_dispatched = $line->package_quantity;
				$line->package_quantity += $srcline['package_quantity'] -
				($src_type==ST_SALESORDER ? $srcline['package_sent'] : $srcline['package_done']); // add free qty on src doc
				
				
				$line_no++;
			}
		}

		if ($src_type == ST_SALESORDER || $src_type == 0) {
			$this->src_docs = array( $sodata['order_no']=>$sodata['version']);
		} else {
			// get src_data from debtor_trans
			$this->src_docs = get_customer_trans_version($src_type, array_unique($src_docs));
		}
	}
	//-------------------------------------------------------------------------
	// Reading document into cart
	//
	//YIS::MOdified::31052016::Handle stuffing plan
	function read($type, $trans_no=0, $prep_child=false) {
		global $SysPrefs, $Refs;
		$input_trans_type = $type;
		if (!is_array($trans_no)) $trans_no = array($trans_no);

		if ($trans_no[0]) { // read old transaction
			if ($type == ST_SALESORDER || $type == ST_SALESQUOTE || $type == ST_SALESORDER_STUFFING || $type == ST_STUFFING) { // sales order || sales quotation
// 				if ($type == ST_SALESORDER_STUFFING) {
// 					read_sales_order($trans_no[0], $this, ST_SALESORDER);
// 				}
// 				elseif ($type == ST_STUFFING) 
// 				{
// 					read_stuffing_plan($trans_no[0], $this);//YIS::Added::Read stuffing plan
// 				}
			    if ($type == ST_STUFFING) {
			        read_sales_order($trans_no[0], $this, ST_SALESORDER);
			        $this->trans_type = ST_STUFFING;
			    }
				else
					read_sales_order($trans_no[0], $this, $type);
			} else {	// other type of sales transaction
				read_sales_trans($type, $trans_no, $this);
				
					if ($this->order_no) { // free hand credit notes have no order_no
						$sodata = get_sales_order_header($this->order_no, ST_SALESORDER);
						$this->cust_ref = $sodata["customer_ref"];
					// currently currency is hard linked to debtor account
					//	$this->customer_currency = $sodata["curr_code"];
						$this->delivery_to = $sodata["deliver_to"];
						$this->delivery_address = $sodata["delivery_address"];
						$this->notify_address = $sodata["notify_address"];
					// child transaction reedition - update with parent info unless it is freehand
					if (!$prep_child) // this is read for view/reedition
						$this->set_parent_constraints($sodata, $trans_no[0]);
					}
			}
			if ($input_trans_type == ST_SALESORDER_STUFFING)
				$this->trans_type = ST_SALESORDER_STUFFING;
			
			// convert document into child and prepare qtys for entry
			if ($prep_child)
				$this->prepare_child();

		} else { // new document
			$this->trans_type = $type;
				$this->trans_no = 0;
				$this->customer_currency = get_company_currency();
				// set new sales document defaults here
				if (get_global_customer() != ALL_TEXT)
				  $this->customer_id = get_global_customer();
				else
				  $this->customer_id = '';
				$this->document_date = new_doc_date();
				if (!is_date_in_fiscalyear($this->document_date))
					$this->document_date = end_fiscalyear();
				
                //18062018::Ticket#336: Ability to generate custom document reference number for transactions
				//$this->reference = $Refs->get_next($this->trans_type);
				$this->reference = $Refs->get_cust_next($this->trans_type, $this->customer_id);
				
				if ($type != ST_SALESORDER && $type != ST_SALESQUOTE) // Added 2.1 Joe Hunt 2008-11-12
				{
					$dim = get_company_pref('use_dimension');
					if ($dim > 0)
					{
						if ($this->customer_id == '')
							$this->dimension_id = 0;
						else
						{
							$cust = get_customer($this->customer_id);
							$this->dimension_id = $cust['dimension_id'];
						}
						if ($dim > 1)
						{
							if ($this->customer_id == '')
								$this->dimension2_id = 0;
							else
								$this->dimension2_id = $cust['dimension2_id'];
						}
					}
				}
				if ($type == ST_SALESINVOICE) {
					$this->due_date =
						get_invoice_duedate($this->payment, $this->document_date);
				} else
					$this->due_date =
						add_days($this->document_date, $SysPrefs->default_delivery_required_by());
		}
		$this->credit = get_current_cust_credit($this->customer_id);
	}

	//-------------------------------------------------------------------------
	// Writing new/modified sales document to database.
	// Makes parent documents for direct delivery/invoice by recurent call.
	// $policy - 0 or 1:  writeoff/return for IV, back order/cancel for DN
	function write($policy=0) {
		begin_transaction(); // prevents partial database changes in case of direct delivery/invoice
		if ($this->reference != 'auto' && $this->trans_no == 0 && !is_new_reference($this->reference, $this->trans_type))
		{
			commit_transaction();
			return -1;
		}
		if (count($this->src_docs) == 0 && ($this->trans_type == ST_SALESINVOICE || $this->trans_type == ST_CUSTDELIVERY)) {
			// this is direct document - first add parent
			$ref = $this->reference;
			$date = $this->document_date;
			$due_date = $this->due_date;
			$dimension_id = $this->dimension_id;
			$dimension2_id = $this->dimension2_id;
			$this->trans_type = get_parent_type($this->trans_type);

			$this->reference = 'auto';
			$trans_no = $this->write(1);

			// re-read parent document converting it to child
			$this->read($this->trans_type, $trans_no, true);
			$this->document_date = $date;
			$this->reference = $ref;
			$this->due_date = $due_date;
			$this->dimension_id = $dimension_id;
			$this->dimension2_id = $dimension2_id;
		}
		
		$this->reference = @html_entity_decode($this->reference, ENT_QUOTES);
		$this->Comments = @html_entity_decode($this->Comments, ENT_QUOTES);
		
		//Comment::YIS::Add::08022014::Added to carry LR#,Freight,date,weight during invoice update
		$this->Misc = @html_entity_decode($this->Misc, ENT_QUOTES);
		
		foreach($this->line_items as $lineno => $line) {
			$this->line_items[$lineno]->stock_id = @html_entity_decode($line->stock_id, ENT_QUOTES);
			$this->line_items[$lineno]->item_description = @html_entity_decode($line->item_description, ENT_QUOTES);
		}
		
		switch($this->trans_type) {
			case ST_SALESINVOICE:
				$ret = write_sales_invoice($this); break;
			case ST_CUSTCREDIT:
				$ret = write_credit_note($this, $policy); break;
			case ST_CUSTDELIVERY:
				$ret = write_sales_delivery($this, $policy); break;
// 			case ST_STUFFING:
// 				$ret = write_stuffing_plan($this);break;//YIS::Added::25052016::Stuffing plan preparation
			case ST_STUFFING:
			    $ret = write_stuffing($this);break;//YIS::Added::25052016::Stuffing plan preparation
			case ST_SALESORDER:
			case ST_SALESQUOTE:
				if ($this->trans_no==0)	// new document
					$ret = add_sales_order($this);
				else
					$ret = update_sales_order($this);
		}

		commit_transaction();

		return $ret;
	}

	//Comment::YIS::Modified::12012014
	function set_customer($customer_id, $customer_name, $currency, $discount, $payment, $cdiscount=0)
	{
		$this->customer_name = $customer_name;

		//Comment::YIS::Add::12012014
		$words = explode(" ", $customer_name);
		$acronym = "";
		foreach ($words as $w) {
			$acronym .= $w[0];
		}
		$this->customer_abbr = $acronym;


		$this->customer_id = $customer_id;
		$this->default_discount = $discount;
		$this->customer_currency = $currency;
		$this->payment = $payment;
		$this->payment_terms = get_payment_terms($payment);
		$this->cash_discount = $cdiscount;

		if ($this->payment_terms['cash_sale']) {
			$this->Location = $this->pos['pos_location'];
			$this->location_name = $this->pos['location_name'];
		}
		$this->credit = get_current_cust_credit($customer_id);
	}

	function set_branch($branch_id, $tax_group_id, $tax_group_name, $phone='', $email='')
	{
		$this->Branch = $branch_id;
		$this->phone = $phone;
		$this->email = $email;
		$this->tax_group_id = $tax_group_id;
		$this->tax_group_array = get_tax_group_items_as_array($tax_group_id);
	}

	function set_sales_type($sales_type, $sales_name, $tax_included=0, $factor=0)
	{
	    $this->sales_type = $sales_type;
	    $this->sales_type_name = $sales_name;
	    $this->tax_included = $tax_included;
	    $this->price_factor = $factor;
	}

	function set_location($id, $name)
	{
		$this->Location = $id;
		$this->location_name = $name;
	}

	function set_delivery($shipper, $destination, $address, $freight_cost=null, $notify=null)
	{
		$this->ship_via = $shipper;
		$this->deliver_to = $destination;
		$this->delivery_address = $address;
		if (isset($freight_cost))
			$this->freight_cost = $freight_cost;
		if (isset($notify))
		    $this->notify_address = $notify;
	}

	//Comment::YIS::Modify::01082013
	//Comment::YIS::Modify::11092014::Added marks
	//YIS::Modify::14062015::Added Package quantity sent $pkg_qty_done=0
	//25032017-Ticket#207:Ability to select package in sales transactions
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function add_to_cart($line_no, $stock_id, $qty, $package_qty, $price, $disc, $qty_done=0, 
	        $pkg_qty_done=0, $standard_cost=0, $description=null,$marks=null,$id=0, $src_no=0,
		$src_id=0, $pkg_uom='', $slno=0, $qty_stuffed=0, $package_quantity_stuffed=0)
	{
		$line = new line_details($stock_id, $qty, $package_qty, $price, $disc,
		        $qty_done, $pkg_qty_done, $standard_cost, $description, $marks, $id, $src_no, $src_id, 0, 0, 0, $pkg_uom, $slno, $qty_stuffed, $package_quantity_stuffed);
		
		if ($line->valid) {
			$this->line_items[$line_no] = $line;
			return 1;
		} else
			display_error(_("You have to enter valid stock code or nonempty description"));
		return 0;
	}

	//YIS::Modify::14062015::Added Package quantity sent $pkg_qty_done=0
	function add_to_stuffing_cart($line_no, $stock_id, $qty, $package_qty, $price, $disc, $qty_done=0, 
	        $pkg_qty_done=0, $standard_cost=0, $description=null,$marks=null,$id=0, $src_no=0,
			$src_id=0, $pkg_height=0, $pkg_width=0, $pkg_length=0)
	{
		$line = new line_details($stock_id, $qty, $package_qty, $price, $disc,
				$qty_done, $pkg_qty_done, $standard_cost, $description, $marks, $id, $src_no, $src_id, $pkg_height, $pkg_width, $pkg_length);
		
		//Try printing a value of the newly created line
		
		if ($line->valid) {
			$this->line_items[$line_no] = $line;
			return 1;
		} else
			display_error(_("You have to enter valid stock code or nonempty description"));
		
		return 0;
	}
	
	
	
	
	
	//Comment::YIS::Modify::15082013
	//YIS::Modified::14062015::Added package quantity dispatched
	//07032017::Use qty and pkg qty for total qty
	//24032017::Ticket#205-If package quantity is 0, ignore it from calculation
	//25032017-Ticket#207:Ability to select package in sales transactions.
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function update_cart_item($line_no, $qty, $package_qty, $price, $disc, $description="", $category="", $marks="", $pkg_uom="", $slno=0)
	{
		if ($description != "")
			$this->line_items[$line_no]->item_description = $description;
		$this->line_items[$line_no]->quantity = $qty;
		$this->line_items[$line_no]->qty_dispatched = $qty;
		
		$this->line_items[$line_no]->package_quantity = $package_qty;
		$this->line_items[$line_no]->package_quantity_dispatched = $package_qty;
		
		if ($package_qty != 0) {
		    $this->line_items[$line_no]->total_quantity = $qty * $package_qty;
		    $this->line_items[$line_no]->total_quantity_dispatched = $qty * $package_qty;
		} else {
		    $this->line_items[$line_no]->total_quantity = $qty;
		    $this->line_items[$line_no]->total_quantity_dispatched = $qty;
		}
		
		$this->line_items[$line_no]->packages = $pkg_uom;
		
		$this->line_items[$line_no]->slno = $slno;
		
		$this->line_items[$line_no]->price = $price;
		$this->line_items[$line_no]->discount_percent = $disc;

		if ($marks != "" && $marks != null)
			$this->line_items[$line_no]->marks = $marks;
	}

	function update_add_cart_item_qty($line_no, $qty)
	{
		$this->line_items[$line_no]->quantity += $qty;
	}

	function update_add_cart_item_package_qty($line_no, $package_qty)
	{
		$this->line_items[$line_no]->package_quantity += $package_qty;
	}
	
	function remove_from_cart($line_no)
	{
		array_splice($this->line_items, $line_no, 1);
	}

	function clear_items()
	{
		unset($this->line_items);
		$this->line_items = array();
		$this->sales_type = "";
		$this->trans_no = 0;
		$this->customer_id = $this->order_no = 0;
	}

	//07032017::Use pkg and qty both to calculate total quantity
	//24032017::Ticket#205-If package quantity is 0, ignore it from calculation
	function count_items()
	{
		$counter=0;
		foreach ($this->line_items as $line) {
		    if ($line->package_quantity != 0) {
			     if ($line->quantity*$line->package_quantity != $line->qty_done*$line->package_quantity_done) $counter++;
		    } else {
		        if ($line->quantity != $line->qty_done) $counter++;
		    }
		}
		return $counter;
	}

	//24032017::Ticket#205-If package quantity is 0, ignore it from calculation
	//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
	function count_stuffed_items()
	{
		$counter=0;
		foreach ($this->line_items as $line) {
		    
		    if ($line->package_quantity_stuffed != 0) {
		        if ($line->quantity*$line->package_quantity != $line->qty_stuffed*$line->package_quantity_stuffed) $counter++;
		    } else {
		        if ($line->quantity != $line->qty_stuffed) $counter++;
		    }
        }
		return $counter;
	}
	
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function get_max_slno() {
	    $max = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno > $max)
	            $max = $ln_itm->slno;
	    }
	    return $max;
	}
	
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function get_slno_count($slno) {
	    $count = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno)
	            $count++;
	    }
	    return $count;
	}

	//13082017:Ticket#353 - New outstanding sales order inquiry
	function get_item_count($slno) {
	    $count = 0;
	    foreach ($this->line_items as $ln_itm) {
	       $count += ($ln_itm->package_quantity > 0 ? $ln_itm->package_quantity * $ln_itm->quantity : $ln_itm->quantity);
	    }
	    return $count;
	}
	//13082017:Ticket#353 - New outstanding sales order inquiry
	function get_dispatch_item_count()
	{
	    $total = 0;
	    foreach ($this->line_items as $ln_itm) {
	        $total += ($ln_itm->package_quantity_done != 0 ? $ln_itm->qty_done* $ln_itm->package_quantity_done : $ln_itm->qty_done);
	    }
	    return $total;
	}

	//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
	function get_stuffed_item_count()
	{
	    $total = 0;
	    foreach ($this->line_items as $ln_itm) {
	        $total += ($ln_itm->package_quantity_stuffed!= 0 ? $ln_itm->qty_stuffed* $ln_itm->package_quantity_stuffed: $ln_itm->qty_stuffed);
	    }
	    return $total;
	}
	
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function get_slno_item_count($slno) {
	    $count = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            $count += ($ln_itm->package_quantity > 0 ? $ln_itm->package_quantity * $ln_itm->quantity : $ln_itm->quantity);
	        }
	    }
	    return $count;
	}
	//21062017::Ticket#312-Handle assortment packages in Sales Orders - Assorted order report Excel with item list
	function get_slno_item_string($slno) {
	    $item_string = '';
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            if (strlen($item_string) > 0)
	                $item_string .= ":";
	            $item_description = explode(":", $ln_itm->item_description);
	            if (count($item_description) > 1)
	               $item_string .= $item_description[1] . "-" . $ln_itm->quantity . ($ln_itm->quantity > 1 ? strtoupper($ln_itm->units) . "S" :  strtoupper($ln_itm->units));
	            else 
	               $item_string .= $item_description[0] . "-" . $ln_itm->quantity . ($ln_itm->quantity > 1 ? strtoupper($ln_itm->units) . "S" :  strtoupper($ln_itm->units));
	        }
	    }
	    return $item_string;
	}
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function get_slno_unique_pkg_count($slno) {
	    $count = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            $count = $ln_itm->package_quantity;
	        }
	    }
	    return $count;
	}
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function get_slno_total_unique_pkg_count() {
	    $count = 0;
	    $cur_slno = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno != $cur_slno) {
	            $count += $ln_itm->package_quantity;
	            $cur_slno = $ln_itm->slno;
	        }
	    }
	    return $count;
	}
	
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function get_slno_qty_count($slno) {
	    $count = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            $count += $ln_itm->quantity;
	        }
	    }
	    return $count;
	}
	//13062017::Ticket#301-Handle assortment packages in Sales Orders
	function get_slno_item_qty_string($slno) {
	    $qty_string = '';
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            $qty_string .= strlen($qty_string > 0) ? "+" . $ln_itm->quantity : $ln_itm->quantity;
	        }
	    }
	    return $qty_string;
	}
	//20062017::Ticket#310-Handle assortment packages in Sales Orders - Packing slip Excel
	function get_slno_total_unique_net_wt($slno) {
	    $net_wt = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            $marksarray = explode("\n", $ln_itm->marks);
	            foreach ($marksarray as $value) {
	                $printval = explode(":", $value);
	                switch (trim($printval[0])) {
	                    case "Net Weight(Kg)":
	                        if (strlen(trim($printval[1])) > 0) {
	                            $net_wt += trim($printval[1]);
	                        }
	                    break;
	                }
	            }
	        }
	    }
	    return $net_wt;
	}
	//20062017::Ticket#310-Handle assortment packages in Sales Orders - Packing slip Excel
	function get_slno_total_unique_gross_wt($slno) {
	    $gross_wt = 0;
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            $marksarray = explode("\n", $ln_itm->marks);
	            foreach ($marksarray as $value) {
	                $printval = explode(":", $value);
	                switch (trim($printval[0])) {
	                    case "Gross Weight(Kg)":
	                        if (strlen(trim($printval[1])) > 0) {
	                            $gross_wt+= trim($printval[1]);
	                        }
	                        break;
	                }
	            }
	        }
	    }
	    return $gross_wt;
	}
	//20062017::Ticket#310-Handle assortment packages in Sales Orders - Packing slip Excel
	function get_slno_unique_pkg_dimension($slno) {
	    $pkg_dimension = '';
	    foreach ($this->line_items as $ln_itm) {
	        if ($ln_itm->slno == $slno) {
	            $marksarray = explode("\n", $ln_itm->marks);
	            foreach ($marksarray as $value) {
	                $printval = explode(":", $value);
	                switch (trim($printval[0])) {
	                    case "Pkg. Dimension":
	                        if (strlen(trim($printval[1])) > 0) {
	                            $pkg_dimension = trim($printval[1]);
	                        }
	                        break;
	                }
	            }
	        }
	    }
	    return $pkg_dimension;
	}
	
	//07032017::Use pkg and qty both to calculate total quantity
	//23032017::Ticket#205-If package quantity is 0, ignore it from calculation
	function get_items_total()
	{
		$total = 0;

		foreach ($this->line_items as $ln_itm) {
			$price = $ln_itm->line_price();
			if ($ln_itm->package_quantity != 0) {
    			$total += round($ln_itm->quantity * $ln_itm->package_quantity * $price * (1 - $ln_itm->discount_percent),
    			   user_price_dec());
			} else {
			    $total += round($ln_itm->quantity * $price * (1 - $ln_itm->discount_percent),
			            user_price_dec());
			}
		}
		return $total;
	}

	//07032017::Use pkg and qty both to calculate total quantity
	//24032017::Ticket#205-If package quantity is 0, ignore it from calculation
	function get_items_total_dispatch()
	{
		$total = 0;

		foreach ($this->line_items as $ln_itm) {
			$price = $ln_itm->line_price();
			if ($ln_itm->package_quantity_dispatched != 0) {
    			$total += round(($ln_itm->qty_dispatched * $ln_itm->package_quantity_dispatched * $price * (1 - $ln_itm->discount_percent)),
    			   user_price_dec());
			} else {
			    $total += round(($ln_itm->qty_dispatched * $price * (1 - $ln_itm->discount_percent)),
			            user_price_dec());
			}
		}
		return $total;
	}
	
	//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
	function get_items_total_stuffed()
	{
	    $total = 0;
	    
	    foreach ($this->line_items as $ln_itm) {
	        $price = $ln_itm->line_price();
	        if ($ln_itm->package_quantity_stuffed!= 0) {
	            $total += round(($ln_itm->qty_stuffed* $ln_itm->package_quantity_stuffed* $price * (1 - $ln_itm->discount_percent)),
	                    user_price_dec());
	        } else {
	            $total += round(($ln_itm->qty_stuffed* $price * (1 - $ln_itm->discount_percent)),
	                    user_price_dec());
	        }
	    }
	    return $total;
	}
	
	/*
	 * YIS::Added::31052016::Stuffing plan
	 * 
	 */
	//24032017::Ticket#205-If package quantity is 0, ignore it from calculation
	function get_items_volume_stuffing()
	{
		$total = 0;
	
		foreach ($this->line_items as $ln_itm) {
			$price = $ln_itm->line_price();
			$total += round(($ln_itm->package_quantity_dispatched * $ln_itm->package_height * $ln_itm->package_width * $ln_itm->package_length),
					user_price_dec());
		}
		return $total;
	}
	
	function has_items_dispatch()
	{
		foreach ($this->line_items as $ln_itm) {
			if ($ln_itm->qty_dispatched > 0)
				return true;
		}
		return false;
	}
	
	//YIS::Added::05072016::Check if any items have been added for stuffing
	//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
	function has_items_stuffing()
	{
		foreach ($this->line_items as $ln_itm) {
		    if ($ln_itm->qty_stuffed > 0)
				return true;
		}
		return false;
	}
	

	function any_already_delivered()
	{
		/* Checks if there have been any line item processed */

		foreach ($this->line_items as $stock_item) {
			if ($stock_item->qty_done !=0) {
				return 1;
			}
		}

		return 0;

	}

	function some_already_delivered($line_no)
	{
		/* Checks if there have been deliveries of a specific line item */
		if (isset($this->line_items[$line_no]) &&
			$this->line_items[$line_no]->qty_done != 0) {
			return 1;
		}
		return 0;
	}

	//07032017::Use pkg and qty both to calculate total quantity
	//24032017::Ticket#205-If package quantity is 0, ignore it from calculation
	//20072017::Ticket#345: Customer credit note - Tax not adding up and displaying
	function get_taxes($shipping_cost=null)
	{
		$items = array();
		$prices = array();
		if($shipping_cost==null)
			$shipping_cost = $this->freight_cost;

			foreach ($this->line_items as $ln_itm) {
			    $items[] = $ln_itm->stock_id;
			    $quantity = ($ln_itm->package_quantity > 0 ? $ln_itm->package_quantity * $ln_itm->quantity : $ln_itm->quantity);
			    $quantity_dispatched = ($ln_itm->package_quantity_dispatched> 0 ? $ln_itm->package_quantity_dispatched* $ln_itm->qty_dispatched: $ln_itm->qty_dispatched);
			    $prices[] = round(((
			            $this->trans_type==ST_SALESORDER ? 	$quantity: $quantity_dispatched) *
			            $ln_itm->line_price()* (1 - $ln_itm->discount_percent)),  user_price_dec());
			}
			
		$taxes = get_tax_for_items($items, $prices, $shipping_cost,
		  $this->tax_group_id, $this->tax_included,  $this->tax_group_array);

    // Adjustment for swiss franken, we always have 5 rappen = 1/20 franken
    if ($this->customer_currency == 'CHF') {
			$val = $taxes['1']['Value'];
			$val1 = (floatval((intval(round(($val*20),0)))/20));
			$taxes['1']['Value'] = $val1;
		}
		return $taxes;
	}


	function get_tax_free_shipping()
	{

		if ($this->tax_included==0)
			return $this->freight_cost;
		else
			return ($this->freight_cost - $this->get_shipping_tax());
	}

	function get_shipping_tax()
	{

		$tax_items = get_shipping_tax_as_array();
		$tax_rate = 0;
		if ($tax_items != null) {
			foreach ($tax_items as $item_tax) {
				$index = $item_tax['tax_type_id'];
				if (isset($this->tax_group_array[$index]['rate'])) {
					$tax_rate += $item_tax['rate'];
				}
			}
		}
		if($this->tax_included)
			return round($this->freight_cost*$tax_rate/($tax_rate+100),  user_price_dec());
		else
			return round($this->freight_cost*$tax_rate/100,  user_price_dec());
	}
	/*
		Returns transaction value including all taxes
	*/
	function get_trans_total() {

		$total = $this->get_items_total() + $this->freight_cost;
		$dec = user_price_dec();
		if (!$this->tax_included ) {
			$total += $this->get_shipping_tax();
			$taxes = $this->get_taxes();
			foreach($taxes as $tax)
				$total += round($tax['Value'], $dec);
		}

		return $total;
	}
} /* end of class defintion */

class line_details
{
    //13062017::Ticket#301-Handle assortment packages in Sales Orders
    var $slno;
    
    
	var $id;
	var $stock_id;
	var $item_description;
	var $units;

	//Comment::YIS::Add::23072013
	var $packages;

	//Comment::YIS::Add::17092013
	var $category_id;
	var $category_description;
	
	//Comment::YIS::Add::11092014
	var $marks;

	var $mb_flag;
	var $tax_type;
	var $tax_type_name;
	var $src_no;	// number of src doc for this line
	var $src_id;
	var $price;
	var $discount_percent;

	var $standard_cost;
	var $descr_editable;

	var $valid; // validation in constructor
	/*
		YIS::09062015::The same comment below applies for package quantity as well.
			 	
		Line quantity properties in various cart create modes:

		view:
		$quantity - quantity on current document
		$qty_done - quantity processed on all child documents
		$qty_dispatched - not used
		$qty_old - not used

		edit:
		$quantity - free parent quantity including this doc (= max allowed quantity)
		$qty_done - qty processed on child documents (= min allowed qty)
		$qty_dispatched - quantity currently selected to process
		$qty_old - quantity processed on this document before reedition

		new child entry (view parent followed by prepare_child() call):
		$quantity - max allowed quantity (get from parent)
		$qty_done - qty processed on other child documents
		$qty_dispatched - quantity currently selected to process
		$qty_old - 0; not used
	*/
	
	var $total_quantity;
	var $total_quantity_done;
	var $total_quantity_dispatched;
	var $total_quantity_old = 0;
	
	var $quantity;

	var $qty_done;
	var $qty_dispatched;
	var $qty_old = 0;

	
	//Comment::YIS::Add::23072013::Package quantity on current document
	var $package_quantity;
	//Comment::YIS::Add::09062015::Package quantity already delivered
	var $package_quantity_done;
	var $package_quantity_dispatched;
	var $package_quantity_old = 0;
	
	var $qty_stuffed;
	var $package_quantity_stuffed;
	
	/*
	 * YIS::Added::24052016::Stuffing plan
	 */
	var $package_height;
	var $package_width;
	var $package_length;
	
	/*
	 * YIS::Added::05072016::Stuffing
	 */
	var $this_stuffing;//Package quantity part of the current stuffing.
	
	var $hsn;
	
	//YIS::Modified::23072013
	//YIS::Modified::11092014::Added marks
	//YIS::Modified::09062015::Added package_qty_donee
	//1.2.1	Ability to modify package count: Invoice against sales delivery
	//07032017::Use qty and pkg qty to calculate total quantity
	//24032017::Ticket#205-If package quantity is 0, ignore it from calculation
	//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
	function line_details ($stock_id, $qty, $package_qty, $prc, $disc_percent,
		$qty_done, $package_qty_done, $standard_cost, $description,$marks, $id=0, $src_no=0, 
	        $src_id=0, $pkg_height=0, $pkg_width=0, $pkg_length=0, $pkg_uom='', $slno=0, $qty_stuffed=0, $package_quantity_stuffed=0)
	{
	/* Constructor function to add a new LineDetail object with passed params */
		$this->id = $id;
		$this->src_no = $src_no;
		$this->src_id = $src_id;
		$item_row = get_item($stock_id);

		if (!$item_row)
			return;

		$this->mb_flag = $item_row["mb_flag"];
		$this->units = $item_row["units"];
		$this->descr_editable = $item_row["editable"];
		if ($description == null || !$this->descr_editable)
			$this->item_description = $item_row["description"];
		else
			$this->item_description = $description;


		//Added by YIS
		$this->category_id = $item_row["category_id"];
		$this->category_description = $item_row["category_description"];
		
		$this->hsn = $item_row["hscode"];

		//$this->standard_cost = $item_row["material_cost"] + $item_row["labour_cost"] + $item_row["overhead_cost"];
		$this->tax_type = $item_row["tax_type_id"];
		$this->tax_type_name = $item_row["tax_type_name"];
		$this->stock_id = $stock_id;
		
		$this->quantity = $qty;
		$this->qty_dispatched = $qty;

		//Added by YIS: 23072013
		$this->package_quantity = $package_qty;
		$this->package_quantity_dispatched = $package_qty;
		
		//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
		$this->qty_stuffed= $qty_stuffed;
		$this->package_quantity_stuffed= $package_quantity_stuffed;
		
		
		$this->packages = $pkg_uom;//25032017-Ticket#207:Ability to select package in sales transactions
		
		$this->slno = $slno;
		
		if ($package_qty != 0) {
		  $this->total_quantity = $qty * $package_qty;
		  $this->total_quantity_dispatched = $qty * $package_qty;
		} else {
		    $this->total_quantity = $qty;
		    $this->total_quantity_dispatched = $qty;
		}
		
		//$this->packages = $item_row["packages"];
		
		//Added by YIS: 11092014
		$this->marks = $marks;

		$this->price = $prc;
		$this->discount_percent = $disc_percent;
		
		$this->qty_done = $qty_done;
		$this->package_quantity_done = $package_qty_done;
		$this->total_quantity_done = $package_qty_done > 0 ? $qty_done * $package_qty_done : $qty_done;
		
		$this->package_height = $pkg_height;
		$this->package_width = $pkg_width;
		$this->package_length = $pkg_length;

		$this->standard_cost = $standard_cost;
		$this->valid = true;
	}

	// get unit price as stated on document
	function line_price()
	{
		return $this->price;
	}
}

?>
