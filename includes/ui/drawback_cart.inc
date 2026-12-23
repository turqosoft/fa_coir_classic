<?php
/**********************************************************************
	YIS::Added::20062016::1.5	(#44)Handle Draw back charges in invoices
***********************************************************************/
/*
	Class for customer drawback payment
*/
//-----------------------------------------------------------------------------------

class drawback 
{

	var $trans_no; 
	var $type;
	var $person_id = '';
	var $person_name = '';
	var $person_type;	// true - supplier, otherwise customer
	var $date_;
	var $amount = 0; /*Total amount of the transaction in FX */
	
	var $drawbacks; /*array of transactions allocated to */	

	function drawback($type, $trans_no)
	{
		$this->drawbacks = array();
		
		$this->trans_no = $trans_no;
		$this->type = $type;
		$this->read(); // read payment or credit
	}

	function add_item($type, $type_no, $date_, $due_date, $amount, $amount_drawback, 
		$current_drawback, $ref)
	{
		if ($amount > 0)
		{
			$this->drawbacks[count($this->drawbacks)] = new drawback_item($type, $type_no, 
				$date_, $due_date, $amount, $amount_drawback, $current_drawback, $ref);
			return true;
		} 
		else 
		{
			return false;
		}
	}
	
	function update_item($index, $type, $type_no, $date_, $due_date, 
		$amount, $amount_drawback, $current_drawback, $ref)
	{
		if ($amount > 0)
		{
			$this->drawbacks[$index] = new drawback_item($type, $type_no, 
				$date_, $due_date, $amount, $amount_drawback, $current_drawback, $ref);
			return true;
		} 
		else 
		{
			return false;
		}
	}	
	
	function add_or_update_item($type, $type_no, $date_, $due_date, 
		$amount, $amount_drawback, $current_drawback, $ref)
	{
		for ($i = 0; $i < count($this->drawbacks); $i++) 
		{
			$item = $this->drawbacks[$i];
			if (($item->type == $type) && ($item->type_no == $type_no)) 
			{
				return $this->update_item($i, $type, $type_no, $date_, $due_date, 
					$amount, $amount_drawback, $current_drawback, $ref);
			}  
		}
        return $this->add_item($type, $type_no, $date_, $due_date, 
        	$amount, $amount_drawback, $current_drawback, $ref);
	}

	function read($type = null, $trans_no = 0) 
	{
		if ($type == null) {	// re-read
			$type = $this->type;
			$trans_no = $this->trans_no;
		}
		$bank_trans = db_fetch(get_bank_trans($type, $trans_no));
		$this->person_type = $bank_trans['person_type_id'] == PT_SUPPLIER;
		
		$this->drawbacks = array();


		$this->person_id = get_post('customer_id');
		$this->date_ = get_post('DateBanked', Today());
		
		
		//error_log(sprintf(_("4- YIS::drawback_cart.inc::read()::person_id=%s, person_name= %s, amount= %s, date_= %s "), $this->person_id, $this->person_name, $this->amount, $this->date_));
		//$trans_items = get_allocatable_to_cust_transactions($this->person_id);
		$trans_items = get_drawbacks_to_cust_transactions($this->person_id);
		 	
		while ($myrow = db_fetch($trans_items))
		{
			$this->add_item($myrow["type"], $myrow["trans_no"],
				sql2date($myrow["tran_date"]),
				sql2date($myrow["due_date"]),
				$myrow["Total"], // trans total
				$myrow["alloc"], // trans total allocated
				0,
				$myrow["reference"]); // this drawback
		}
		if ($trans_no == 0) return; // this is new payment

	/* Now get trans that might have previously been allocated to by this trans
	NB existing entries where still some of the trans outstanding entered from
	above logic will be overwritten with the prev alloc detail below */
		

		while ($myrow = db_fetch($trans_items))
		{
			$this->add_or_update_item ($myrow["type"], $myrow["trans_no"],
				sql2date($myrow["tran_date"]),
				sql2date($myrow["due_date"]),
				$myrow["Total"],
				$myrow["alloc"] - $myrow["amt"], $myrow["amt"], $myrow["reference"]);
		}
	}
	//
	//	Update allocations in database.
	//
	function write()
	{
		begin_transaction();

		$total_allocated = 0;
		foreach ($this->drawbacks as $drawback_item)
		{
			if ($drawback_item->current_drawback > 0)
			{
				//update_debtor_trans_allocation($drawback_item->type, $drawback_item->type_no, $drawback_item->current_drawback);
				update_debtor_trans_drawback($drawback_item->type, $drawback_item->type_no, $drawback_item->current_drawback);
// 				add_supp_allocation($drawback_item->current_drawback,
// 				$this->type, $this->trans_no,
// 				$drawback_item->type, $drawback_item->type_no, $this->date_);
				//////////////////////////////////////////////////////////////
				$total_allocated += $drawback_item->current_drawback;
			}

		} 
		$this->amount = $total_allocated;

		commit_transaction();

	}

} 

//-----------------------------------------------------------------------------------

class drawback_item 
{

	var $type;
	var $type_no;
	
	var $date_;
	var $due_date;
	
	var $amount_drawback;
	var $amount;
	var $ref;
	
	var $current_drawback;
	
	function drawback_item ($type, $type_no, $date_, $due_date, $amount, 
		$amount_drawback, $current_drawback, $ref)
	{

		$this->type = $type;
		$this->type_no = $type_no;

		$this->ref = $ref;

		$this->date_ = $date_;
		$this->due_date = $due_date;
		
		$this->amount = $amount;
		$this->amount_drawback = $amount_drawback;
		$this->current_drawback = $current_drawback;
	}
}

//--------------------------------------------------------------------------------

function show_drawback($show_totals) {

	global $systypes_array;
	
    $k = $counter = $total_allocated = 0;

	if (count($_SESSION['drawback']->drawbacks)) 
	{
		start_table(TABLESTYLE, "width=60%");
//    		$th = array(_("Transaction Type"), _("#"), _("Ref"), _("Date"), _("Due Date"), _("Amount"),
//    			_("Payments"), _("Balance"), _("Drawback"),'','');
   		$th = array(_("Transaction Type"), _("#"), _("Ref"), _("Date"), _("Due Date"), _("Amount"), _("Drawback"));
   		table_header($th);

		foreach ($_SESSION['drawback']->drawbacks as $drawback_item)
	    {
			alt_table_row_color($k);
    		label_cell($systypes_array[$drawback_item->type]);
	   		label_cell(get_trans_view_str($drawback_item->type, $drawback_item->type_no));
	   		label_cell($drawback_item->ref);
    		label_cell($drawback_item->date_, "align=right");
    		label_cell($drawback_item->due_date, "align=right");
    		
	    	//amount_cell($drawback_item->amount);
	    	amount_cell($drawback_item->amount, false,'', 'maxval'.$counter);
	    	
// 			amount_cell($drawback_item->amount_drawback);

// 	    	$un_allocated = round($drawback_item->amount, 6);
//     		amount_cell($un_allocated, false,'', 'maxval'.$counter);

    		$_POST['amount' . $counter] = price_format($drawback_item->current_drawback);
    		amount_cells(null, "amount" . $counter, price_format('amount' . $counter));
    		
			end_row();

   	    	$total_allocated += input_num('amount' . $counter);
	   	    $counter++;
	   	}
	   	 
		end_table(1);
	}
	hidden('TotalNumberOfAllocs', $counter);
}
//--------------------------------------------------------------------------------

function check_drawbacks()
{
	global $SysPrefs;

	$total_allocated = 0;
	

	for ($counter = 0; $counter < $_POST["TotalNumberOfAllocs"]; $counter++)
	{
		if (!check_num('amount' . $counter, 0))
		{
			display_error(_("The entry for one or more amounts is invalid or negative."));
			set_focus('amount'.$counter);
			return false;
		 }

		 $_SESSION['drawback']->drawbacks[$counter]->current_drawback = input_num('amount' . $counter);

		 $total_allocated += input_num('amount' . $counter);
	}

	$_SESSION['drawback']->amount = $total_allocated;
	
	return true;
}

?>
