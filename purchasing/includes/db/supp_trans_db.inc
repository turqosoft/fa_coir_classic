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
/*
 * 05102016::Req#84 - Save userid and datetime for save and update
 * 17102016::#88 - Ability to add notes to sales & Purchase transactions
 * 30102016::Req#89 - Less TDS for Supplier payments
 * 30102016::Removed adjustment, service_charge, passing charge
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 21042017::Ticket#263-Show person name in inbox approval screen
 * 12052017::Ticket#272-Ability to search with Reference# and Supplier Reference Number
 * 25052018::Ticket#738: Purchase payments showing wrong total in Project inquiry detail
 * 12102019::Feature#57: Purchase Return & Rejection Return
 */


//-------------------------------------------------------------------------------------------------------------
//
//	FIXME - this should be revised for transaction update case.
//
//YIS::Modified::11062016::Added adjustment
//YIS::MOdified::06082016::#60 - Additional charges
//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
//YIS::Modified::30102016::Req#?? - Less TDS for Supplier payments
//YIS::Modified::30102016::Remove adjustment, service charge, passing charge
//06032017::Add project
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
function write_supp_trans($type, $trans_no, $supplier_id, $date_, $due_date, $reference, $supp_reference,
	$amount, $amount_tax, $discount, $err_msg="", $rate=0, $included=0, $lesstds=0, $dimension_id=0, $dimension2_id=0,
        $service_charge=0, $passing_charge=0, $freight_cost=0, $roundoff=0)
{
	$new = $trans_no==0;
	$date = date2sql($date_);
	if ($due_date == "")
		$due_date = "0000-00-00";
	else
		$due_date = date2sql($due_date);

	if ($new)
		$trans_no = get_next_trans_no($type);

	$curr = get_supplier_currency($supplier_id);
	
	if ($rate == 0)
		$rate = get_exchange_rate_from_home_currency($curr, $date_);
	
	if (strlen($dimension_id) == 0)
	    $dimension_id = 0;


	$sql = "INSERT INTO ".TB_PREF."supp_trans (trans_no, type, supplier_id, tran_date, due_date,
		reference, supp_reference, ov_amount, ov_gst, rate, ov_discount, tax_included, less_tds, dimension_id, dimension2_id, service_charge,
	        passing_charge, freight_cost, roundoff, created_by, created_at) ";
	$sql .= "VALUES (".db_escape($trans_no).", ".db_escape($type)
	.", ".db_escape($supplier_id).", '$date', '$due_date',
		".db_escape($reference).", ".db_escape($supp_reference).", ".db_escape($amount)
		.", ".db_escape($amount_tax).", ".db_escape($rate).", ".db_escape($discount).", ".db_escape($included).", ".db_escape($lesstds). ", 
		        ".db_escape($dimension_id).", ".db_escape($dimension2_id). "," . db_escape($service_charge).", ". db_escape($passing_charge).", " . db_escape($freight_cost).", ". db_escape($roundoff).", ".
                    $_SESSION["wa_current_user"]->user . "," .
                    "now())";
//     error_log(sprintf(_("YIS::supp_trans_db.inc::write_supp_trans()::SQL:: %s "), $sql));

	if ($err_msg == "")
		$err_msg = "Cannot insert a supplier transaction record";

	db_query($sql, $err_msg);
	
	//YIS Modification
	//add_audit_trail($type, $trans_no, $date_);
	add_audit_trail($type, $trans_no, $date_, '', ST_AUDIT_NEW);

	return $trans_no;
}

//-------------------------------------------------------------------------------------------------------------
//YIS::Modified::11062016::Added adjustment
//YIS::Modified::30102016::Removed adjustment
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
function get_supp_trans($trans_no, $trans_type=-1)
{
	$sql = "SELECT ".TB_PREF."supp_trans.*, (".TB_PREF."supp_trans.ov_amount+".TB_PREF."supp_trans.ov_gst+".TB_PREF."supp_trans.ov_discount
	        -".TB_PREF."supp_trans.service_charge-".TB_PREF."supp_trans.passing_charge+".TB_PREF."supp_trans.freight_cost+".TB_PREF."supp_trans.roundoff) AS Total,
		".TB_PREF."suppliers.supp_name AS supplier_name, ".TB_PREF."suppliers.curr_code AS SupplierCurrCode ";

	if ($trans_type == ST_SUPPAYMENT)
	{
		// it's a payment so also get the bank account
		$sql .= ", ".TB_PREF."bank_accounts.bank_name, ".TB_PREF."bank_accounts.bank_account_name, ".TB_PREF."bank_accounts.bank_curr_code,
			".TB_PREF."bank_accounts.account_type AS BankTransType, ".TB_PREF."bank_trans.amount AS BankAmount,
			".TB_PREF."bank_trans.ref ";
	}

	$sql .= " FROM ".TB_PREF."supp_trans, ".TB_PREF."suppliers ";

	if ($trans_type == ST_SUPPAYMENT)
	{
		// it's a payment so also get the bank account
		$sql .= ", ".TB_PREF."bank_trans, ".TB_PREF."bank_accounts";
	}

	$sql .= " WHERE ".TB_PREF."supp_trans.trans_no=".db_escape($trans_no)."
		AND ".TB_PREF."supp_trans.supplier_id=".TB_PREF."suppliers.supplier_id";

	if ($trans_type > 0)
		$sql .= " AND ".TB_PREF."supp_trans.type=".db_escape($trans_type);

	if ($trans_type == ST_SUPPAYMENT)
	{
		// it's a payment so also get the bank account
		$sql .= " AND ".TB_PREF."bank_trans.trans_no =".db_escape($trans_no)."
			AND ".TB_PREF."bank_trans.type=".db_escape($trans_type)."
			AND ".TB_PREF."bank_accounts.id=".TB_PREF."bank_trans.bank_act ";
	}
// 	error_log(sprintf(_("YIS::supp_trans_db.inc::get_supp_trans()::SQL:: %s "), $sql));
	$result = db_query($sql, "Cannot retreive a supplier transaction");

    if (db_num_rows($result) == 0)
    {
       // can't return nothing
       display_db_error("no supplier trans found for given params", $sql, true);
       exit;
    }

    if (db_num_rows($result) > 1)
    {
       // can't return multiple
       display_db_error("duplicate supplier transactions found for given params", $sql, true);
       exit;
    }

    return db_fetch($result);
}

//----------------------------------------------------------------------------------------

function exists_supp_trans($type, $type_no)
{
	if ($type == ST_SUPPRECEIVE)
		return exists_grn($type_no);

	$sql = "SELECT trans_no FROM ".TB_PREF."supp_trans WHERE type=".db_escape($type)."
		AND trans_no=".db_escape($type_no);
	$result = db_query($sql, "Cannot retreive a supplier transaction");

    return (db_num_rows($result) > 0);
}

//----------------------------------------------------------------------------------------

//YIS::MOdified::11062016::Added adjustment
//YIS::MOdified::06082016::#60 - Additional charges
//YIS::Modified::30102016::Added TDS, Removed adjustment and less charges
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
function void_supp_trans($type, $type_no)
{
	$sql = "UPDATE ".TB_PREF."supp_trans SET ov_amount=0, ov_discount=0, ov_gst=0, less_tds=0,  service_charge=0,  passing_charge=0,  freight_cost=0,  roundoff=0, 
		alloc=0 WHERE type=".db_escape($type)." AND trans_no=".db_escape($type_no);

	db_query($sql, "could not void supp transactions for type=$type and trans_no=$type_no");
}

//----------------------------------------------------------------------------------------

function clear_supp_trans($type, $type_no)
{
	$sql = "DELETE FROM ".TB_PREF."supp_trans 
			WHERE type=".db_escape($type)." AND trans_no=".db_escape($type_no);

	db_query($sql, "could not clear supp transactions for type=$type and trans_no=$type_no");
}
//----------------------------------------------------------------------------------------

function post_void_supp_trans($type, $type_no)
{
	if ($type == ST_SUPPAYMENT)
	{
		void_supp_payment($type, $type_no);
		return true;
	}

	if ($type == ST_SUPPINVOICE || $type == ST_SUPPCREDIT)
	{
	 	void_supp_invoice($type, $type_no);
		return true;
	}

	if ($type == ST_SUPPRECEIVE)
	{
	 	return void_grn($type_no);
	}

	return false;
}

//31032017::Added::Ticket#196
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
//25052018::Ticket#738: Purchase payments showing wrong total in Project inquiry detail
function get_purchase_trans_view_by_project($project_id, $trans_type='', $from='', $to='')
{
    $sql = "SELECT trans.type,
		trans.trans_no,
		trans.reference,
            trans.dimension_id,
		supplier.supp_name,
		trans.supp_reference,
    	trans.tran_date,
		trans.due_date,
		supplier.curr_code,
    	(trans.ov_amount + trans.ov_gst  + trans.ov_discount - trans.service_charge - trans.passing_charge + trans.freight_cost + trans.roundoff ) AS TotalAmount,
		trans.alloc AS Allocated,
		((trans.type = ".ST_SUPPINVOICE." OR trans.type = ".ST_SUPPCREDIT.") AND trans.due_date < '" . date2sql(Today()) . "') AS OverDue,
    	(ABS(trans.ov_amount + trans.ov_gst  + trans.ov_discount - trans.service_charge - trans.passing_charge + trans.freight_cost + trans.roundoff ) - trans.alloc <= ".FLOAT_COMP_DELTA.") AS Settled
    	FROM ".TB_PREF."supp_trans as trans, ".TB_PREF."suppliers as supplier
        	WHERE supplier.supplier_id = trans.supplier_id
        	AND trans.ov_amount != 0 AND trans.dimension_id = ".db_escape($project_id);	// exclude voided transactions
    
    $sql2 = "SELECT ".ST_SUPPRECEIVE." as type,
		trans.id as trans_no,
		trans.reference,
	        0 as dimension_id,
		supplier.supp_name,
		'' as supp_reference,
    	delivery_date as tran_date,
		'' as due_date,
		supplier.curr_code,
    	'' AS TotalAmount,
		'' AS Allocated,
		0 as OverDue,
    	1 as Settled, purch_order_no, po.dimension_id
    	FROM ".TB_PREF."grn_batch as trans, ".TB_PREF."suppliers as supplier, ".TB_PREF."purch_orders as po
        	WHERE supplier.supplier_id = trans.supplier_id AND po.order_no = trans.purch_order_no AND po.dimension_id = ".db_escape($project_id);
    
    if (isset($from) && strlen($from) > 0) {
        $data_after = date2sql($from);
        $sql .= " AND trans.tran_date >= '$data_after'";
        $sql2 .= " AND trans.delivery_date >= '$data_after'";
    }
    if (isset($to) && strlen($to)) {
        $date_before = date2sql($to);
        $sql .= " AND trans.tran_date <= '$date_before'";
        $sql2 .= " AND trans.delivery_date <= '$date_before'";
    }
    
    if (($trans_type == ST_SUPPRECEIVE))
    {
        $sql = $sql2;
    } 
//     else {
//         $sql .= " AND trans.type = " . $trans_type;
//     }
    
    
    if (!isset($trans_type)) {
        $sql = "SELECT * FROM (($sql) UNION ($sql2)) as tr";
    }
    if (($trans_type == ST_SUPPAYMENT))
    {
        $sql .= " AND trans.type = " . ST_SUPPAYMENT;;
    }
    
    //error_log(sprintf(_("!!!!!!!!!YIS::supp_trans_db.inc::get_purchase_trans_view_by_project()::SQL:: %s "), $sql));
    $result = db_query($sql, "The order cannot be retrieved");
    return $result;
}
//----------------------------------------------------------------------------------------
//YIS::Modified::11062016::Added adjustment
//YIS::MOdified::06082016::#60 - Additional charges
//YIS::Modified::30102016::Removed adjustent, passing charge, service charge
//12052017::Ticket#272-Ability to search with Reference# and Supplier Reference Number
//12102019::Feature#57: Purchase Return & Rejection Return
function get_sql_for_supplier_inquiry($filter, $after_date, $to_date, $supplier_id=ALL_TEXT, $trans_number=null, $trans_ref=null, $supp_ref=null, $dimension='')
{
    $date_after = date2sql($after_date);
    $date_to = date2sql($to_date);

    $sql = "SELECT trans.type, 
		trans.trans_no,
		trans.reference, 
            trans.dimension_id,
		supplier.supp_name, 
		trans.supp_reference,
    	trans.tran_date, 
		trans.due_date,
		supplier.curr_code, 
    	(trans.ov_amount + trans.ov_gst  + trans.ov_discount - trans.service_charge - trans.passing_charge + trans.freight_cost + trans.roundoff ) AS TotalAmount, 
		trans.alloc AS Allocated,
		((trans.type = ".ST_SUPPINVOICE." OR trans.type = ".ST_SUPPCREDIT.") AND trans.due_date < '" . date2sql(Today()) . "') AS OverDue,
    	(ABS(trans.ov_amount + trans.ov_gst  + trans.ov_discount - trans.service_charge - trans.passing_charge + trans.freight_cost + trans.roundoff ) - trans.alloc <= ".FLOAT_COMP_DELTA.") AS Settled
    	FROM ".TB_PREF."supp_trans as trans, ".TB_PREF."suppliers as supplier";
    
    //12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    if (isset($dimension) && strlen($dimension) > 0) {
        $sql .= "," .TB_PREF."dimensions as dim ";
    }
    
    $sql .=	" WHERE supplier.supplier_id = trans.supplier_id
		AND trans.ov_amount != 0";	// exclude voided transactions
    
    if (strlen($trans_number) == 0 && strlen($trans_ref) == 0 && strlen($supp_ref) == 0) {
        $sql .= " AND trans.tran_date >= '$date_after'
    	AND trans.tran_date <= '$date_to'";
    } else {
        if (strlen($trans_number) > 0)
            $sql .= " AND trans.trans_no = ".db_escape($trans_number);
        if (strlen($trans_ref) > 0)
            $sql .= " AND trans.reference = ".db_escape($trans_ref);
        if (strlen($supp_ref) > 0)
            $sql .= " AND trans.supp_reference = ".db_escape($supp_ref);
    }
    
    //12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    if (isset($dimension) && strlen($dimension) > 0) {
        $sql .= " AND dim.id = trans.dimension_id AND dim.name LIKE ".db_escape('%' . $dimension. '%');
    }
    

	$sql2 = "SELECT ".ST_SUPPRECEIVE." as type, 
		trans.id as trans_no,
		trans.reference, 
	        0 as dimension_id,
		supplier.supp_name, 
		'' as supp_reference,
    	delivery_date as tran_date, 
		'' as due_date,
		supplier.curr_code, 
    	'' AS TotalAmount,
		'' AS Allocated,
		0 as OverDue,
    	1 as Settled
    	FROM ".TB_PREF."grn_batch as trans, ".TB_PREF."suppliers as supplier";

	$sql3 = "SELECT ".ST_PURCHASERETURNS." as type,
		trans.id as trans_no,
		trans.reference,
	        0 as dimension_id,
		supplier.supp_name,
		'' as supp_reference,
    	delivery_date as tran_date,
		'' as due_date,
		supplier.curr_code,
    	'' AS TotalAmount,
		'' AS Allocated,
		0 as OverDue,
    	1 as Settled
    	FROM ".TB_PREF."grn_qc as trans, ".TB_PREF."suppliers as supplier";

	$sql4 = "SELECT ".ST_PURCHASEREPLACE." as type,
		trans.id as trans_no,
		trans.reference,
	        0 as dimension_id,
		supplier.supp_name,
		'' as supp_reference,
    	delivery_date as tran_date,
		'' as due_date,
		supplier.curr_code,
    	'' AS TotalAmount,
		'' AS Allocated,
		0 as OverDue,
    	1 as Settled
    	FROM ".TB_PREF."grn_qc as trans, ".TB_PREF."suppliers as supplier";
	
    //12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    if (isset($dimension) && strlen($dimension) > 0) {
        $sql2.= "," .TB_PREF."purch_orders as po," .TB_PREF."dimensions as dim ";
        $sql3.= "," .TB_PREF."purch_orders as po," .TB_PREF."dimensions as dim ";
        $sql4.= "," .TB_PREF."purch_orders as po," .TB_PREF."dimensions as dim ";
    }
    
    $sql2.=	" WHERE supplier.supplier_id = trans.supplier_id";
    $sql3.=	" WHERE supplier.supplier_id = trans.supplier_id AND trans.type = " . ST_PURCHASERETURNS;
    $sql4.=	" WHERE supplier.supplier_id = trans.supplier_id AND trans.type = " . ST_PURCHASEREPLACE;
	
	if (strlen($trans_number) == 0 && strlen($trans_ref) == 0 && strlen($supp_ref) == 0) {
	    $sql2.= " AND trans.delivery_date >= '$date_after' AND trans.delivery_date <= '$date_to'";
	    $sql3.= " AND trans.delivery_date >= '$date_after' AND trans.delivery_date <= '$date_to'";
	    $sql4.= " AND trans.delivery_date >= '$date_after' AND trans.delivery_date <= '$date_to'";
	} else {
	    if (strlen($trans_number) > 0) {
	        $sql2.= " AND trans.id = ".db_escape($trans_number);
	        $sql3.= " AND trans.id = ".db_escape($trans_number);
	        $sql4.= " AND trans.id = ".db_escape($trans_number);
	    }
	    if (strlen($trans_ref) > 0) {
	        $sql2.= " AND trans.reference = ".db_escape($trans_ref);
	        $sql3.= " AND trans.reference = ".db_escape($trans_ref);
	        $sql4.= " AND trans.reference = ".db_escape($trans_ref);
	    }
	}
	
	//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
	if (isset($dimension) && strlen($dimension) > 0) {
	    $sql2.= " AND po.order_no = trans.purch_order_no AND dim.id = po.dimension_id AND dim.name LIKE ".db_escape('%' . $dimension. '%');
	    $sql3.= " AND po.order_no = trans.purch_order_no AND dim.id = po.dimension_id AND dim.name LIKE ".db_escape('%' . $dimension. '%');
	    $sql4.= " AND po.order_no = trans.purch_order_no AND dim.id = po.dimension_id AND dim.name LIKE ".db_escape('%' . $dimension. '%');
	}
	
   	if ($supplier_id != ALL_TEXT) {
   		$sql .= " AND trans.supplier_id = ".db_escape($supplier_id);
   		$sql2 .= " AND trans.supplier_id = ".db_escape($supplier_id);
   		$sql3 .= " AND trans.supplier_id = ".db_escape($supplier_id);
   		$sql4 .= " AND trans.supplier_id = ".db_escape($supplier_id);
	}
	if ($filter == '6') 
	{
			$sql = $sql2;
	}  else if ($filter == '7') {
	    $sql = $sql3;
	    $sql .= " AND trans.type = " . ST_PURCHASERETURNS;
	} else if ($filter == '8') {
	    $sql = $sql4;
	    $sql .= " AND trans.type = " . ST_PURCHASEREPLACE;
	}
	elseif (!isset($filter) || $filter == ALL_TEXT || $filter == '6') {
		$sql = "SELECT * FROM (($sql) UNION ($sql2) UNION ($sql3) UNION ($sql4)) as tr";
   	}

   	if (isset($filter) && $filter != ALL_TEXT)
   	{
   		if (($filter == '1')) 
   		{
   			$sql .= " AND (trans.type = ".ST_SUPPINVOICE." OR trans.type = ".ST_BANKDEPOSIT.")";
   		} 
   		elseif (($filter == '2')) 
   		{
   			$sql .= " AND trans.type = ".ST_SUPPINVOICE." ";
   		} 
   		elseif ($filter == '3') 
   		{
			$sql .= " AND (trans.type = ".ST_SUPPAYMENT." OR trans.type = ".ST_BANKPAYMENT.") ";
   		} 
   		elseif (($filter == '4') || ($filter == '5')) 
   		{
			$sql .= " AND trans.type = ".ST_SUPPCREDIT."  ";
   		}

   		if (($filter == '2') || ($filter == '5')) 
   		{
   			$today =  date2sql(Today());
			$sql .= " AND trans.due_date < '$today' ";
   		}
   	}
//    	error_log(sprintf(_("YIS::supp_trans_db.inc::get_sql_for_supplier_inquiry()::SQL:: %s "), $sql));
   	return $sql;
}


//YIS::Added::17102016::Ability to add notes for each transaction types by any user
function get_supp_trans_notes($trans_no, $trans_type)
{
//     $sql = "SELECT tn.*, u.real_name FROM " .TB_PREF."supp_transaction_notes tn, " .TB_PREF."users u WHERE trans_type = " . $trans_type . "
//             AND trans_no = " . $trans_no . " AND u.id = tn.created_user_id";
//     //error_log(sprintf(_("YIS::cust_trans_db.inc::get_trans_notes()::SQL:: %s "), $sql));
//     $result = db_query($sql, "could not get customer transaction notes");
//     return $result;
    return get_trans_notes($trans_no, $trans_type);
}
//YIS::Added::17102016::Ability to add notes for each transaction types by any user
function add_supp_trans_notes($trans_no, $trans_type, $notes)
{
    add_trans_notes($trans_no, $trans_type, $notes);
//     $current_user = $_SESSION["wa_current_user"]->user;
//     $sql = "INSERT INTO " .TB_PREF."supp_transaction_notes (trans_type, trans_no, notes_date, created_user_id, notes) VALUES ( $trans_type , $trans_no, now(), $current_user," . db_escape($notes) . ")";
//     //error_log(sprintf(_("YIS::cust_trans_db.inc::update_trans_notes()::SQL:: %s "), $sql));
//     db_query($sql, "Could not update customer transaction notes");
}

//21042017::Ticket#263-Show person name in inbox approval screen
function get_supplier_details_from_trans($type, $type_no)
{
    $sql = "SELECT ".TB_PREF."suppliers.supp_name
		FROM ".TB_PREF."suppliers,".TB_PREF."supp_trans
		WHERE ".TB_PREF."supp_trans.type=".db_escape($type)." AND ".TB_PREF."supp_trans.trans_no=".db_escape($type_no)."
		AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."supp_trans.supplier_id";
//     error_log(sprintf(_("YIS::sales_order_db.inc::get_supplier_details_from_trans()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not get supplier details from trans");
    return db_fetch($result);
}

?>