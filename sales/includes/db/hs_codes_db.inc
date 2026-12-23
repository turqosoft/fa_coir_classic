<?php
/*
 * YIS::Added::20062016::1.5	(#44)Handle Draw back charges in invoices
 */

function add_hs_code($hscode, $rate, $description)
{
	$sql = "INSERT INTO ".TB_PREF."drawback_rates (hs_code,description,rate) VALUES (".db_escape($hscode).","
			.db_escape($description).",".db_escape($rate).")";
	db_query($sql, "could not add HS Code");
}

function update_hs_code($id, $hscode, $rate, $description)
{

	$sql = "UPDATE ".TB_PREF."drawback_rates SET hs_code = ".db_escape($hscode).",
	description =".db_escape($description).", rate=".db_escape($rate)." WHERE id = ".db_escape($id);

	db_query($sql, "could not update HS Code");
}

function delete_hs_code($id)
{
	$sql="DELETE FROM ".TB_PREF."drawback_rates WHERE id=".db_escape($id);
	db_query($sql,"The HS Code could not be deleted");

}

function get_all_hs_codes($all=false)
{
	$sql = "SELECT * FROM ".TB_PREF."drawback_rates";
	if (!$all)
		$sql .= " WHERE !inactive";

	return db_query($sql, "could not get all drawback rates");
}

function get_hs_code($id)
{
	$sql = "SELECT * FROM ".TB_PREF."drawback_rates WHERE id=".db_escape($id);

	$result = db_query($sql, "could not get hs code");

	return db_fetch($result);
}


//---------------------------------------------------------------------------------------------------------------------
// Drawback payment queries

function get_drawbacks_to_cust_transactions($customer_id, $trans_no=null, $type=null, $branch_id=null)
{
	if ($trans_no != null and $type != null)
	{
		$sql = get_drawbacks_trans_sql("amt", "trans.trans_no = alloc.trans_no_to
			AND trans.type = alloc.trans_type_to
			AND alloc.trans_no_from=".db_escape($trans_no)."
			AND alloc.trans_type_from=".db_escape($type)."
			AND trans.debtor_no=".db_escape($customer_id),
				"".TB_PREF."cust_allocations as alloc");
	}
	else
	{
		$sql = get_drawbacks_trans_sql(null, "round(ov_amount+ov_gst+ov_freight+ov_freight_tax+ov_discount-alloc,6) = 0
			AND trans.type <> " . ST_CUSTPAYMENT . "
			AND trans.type <> " . ST_BANKDEPOSIT . "
			AND trans.type <> " . ST_CUSTCREDIT . "
			AND trans.type <> " . ST_CUSTDELIVERY . "
			AND trans.debtor_no=".db_escape($customer_id) . "
			AND trans.drawback_received = 0");

		if ($branch_id != null)
			$sql .= " AND trans.branch_code=".db_escape($branch_id);

	}
	return db_query($sql." ORDER BY trans_no", "Cannot retreive alloc to transactions");
}

//----------------------------------------------------------------------------------------

function get_drawbacks_trans_sql($extra_fields=null, $extra_conditions=null, $extra_tables=null)
{
	$sql = "SELECT
		trans.type,
		trans.trans_no,
		trans.reference,
		trans.tran_date,
		debtor.name AS DebtorName,
		debtor.curr_code,
		ov_amount+ov_gst+ov_freight+ov_freight_tax+ov_discount AS Total,
		trans.alloc,
		trans.due_date,
		debtor.address,
		trans.version ";

	if ($extra_fields)
		$sql .= ", $extra_fields ";

	$sql .= " FROM ".TB_PREF."debtor_trans as trans, "
			.TB_PREF."debtors_master as debtor";
	if ($extra_tables)
		$sql .= ",$extra_tables ";

	$sql .= " WHERE trans.debtor_no=debtor.debtor_no";

	if ($extra_conditions)
		$sql .= " AND $extra_conditions ";

	return $sql;
}

function update_debtor_trans_drawback($trans_type, $trans_no, $alloc)
{
	$sql = "UPDATE ".TB_PREF."debtor_trans SET drawback_received = drawback_received + $alloc
	WHERE type=".db_escape($trans_type)." AND trans_no = ".db_escape($trans_no);
	
	db_query($sql, "The debtor transaction record could not be modified for the drawback allocation against it");
}

function write_drawback_payment($trans_no, $customer_id, $branch_id, $bank_account,
		$date_, $ref, $amount, $memo_, $rate=0)
{
	global $Refs;

	begin_transaction();

	$company_record = get_company_prefs();
	$drawback_account = $company_record["drawback_act"];

	//Chaitanya : 13_OCT_2011 : Voiding Tasks first
	//Reason : After modifying the customer trans, it was getting voided later
// 	if ($trans_no != 0) {
// 		delete_comments(ST_CUSTPAYMENT, $trans_no);
// 		void_bank_trans(ST_CUSTPAYMENT, $trans_no, true);
// 		void_gl_trans(ST_CUSTPAYMENT, $trans_no, true);
// 		void_cust_allocations(ST_CUSTPAYMENT, $trans_no, $date_);
// 	}

// 	$payment_no = write_customer_trans(ST_CUSTPAYMENT, $trans_no, $customer_id, $branch_id,
// 			$date_, $ref, $amount, $discount, 0, 0, 0, 0, 0, 0, "", 0, $rate);
	 
	$bank_gl_account = get_bank_gl_account($bank_account);

	if ($err_msg == "")
		$err_msg = "The customer GL transaction could not be inserted";
	
	$total = 0;
	/* Bank account entry first */
	$total += add_gl_trans(ST_DRAWBACK, $trans_no, $date_, $bank_gl_account, 0, 0, "", $amount,
		get_customer_currency($customer_id),
		PT_CUSTOMER, $customer_id, $err_msg, $rate);

	if (($amount) != 0)	{
		/* Now Credit Debtors account with receipts + discounts */
		$total += add_gl_trans(ST_DRAWBACK, $trans_no, $date_, $drawback_account, 0, 0, "", -$amount,
				get_customer_currency($customer_id),
				PT_CUSTOMER, $customer_id, $err_msg, $rate);
	}

	/*now enter the bank_trans entry */
	add_bank_trans(ST_DRAWBACK, $trans_no, $bank_account, $ref, $date_, $amount, PT_CUSTOMER, $customer_id, get_customer_currency($customer_id), "", $rate);

	//add_comments(ST_DRAWBACK, $payment_no, $date_, $memo_);
	add_comments(ST_DRAWBACK, $ref, $date_, $memo_);

	//$Refs->save(ST_DRAWBACK, $payment_no, $ref);
	$Refs->save(ST_DRAWBACK, $ref, $ref);

	commit_transaction();

	return $trans_no;
}


