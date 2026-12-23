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
//YIS::Modified::03062016::Save member number along with supplier details (For members who are suppliers)
//12082019::Feature#2::Material Tracking
function add_supplier($supp_name, $supp_ref, $address, $supp_address, $gst_no,
	$website, $supp_account_no, $bank_account, $credit_limit, $dimension_id, $dimension2_id, 
	$curr_code, $payment_terms, $payable_account, $purchase_account, $payment_discount_account, 
	$notes, $tax_group_id, $tax_included, $supp_member_number,$supp_loc, $member_adjustment_account)
{
	$sql = "INSERT INTO ".TB_PREF."suppliers (supp_name, supp_ref, address, supp_address, gst_no, website,
		supp_account_no, bank_account, credit_limit, dimension_id, dimension2_id, curr_code,
		payment_terms, payable_account, purchase_account, payment_discount_account, notes, 
		tax_group_id, tax_included, supp_member_number,supp_loc, member_adjustment_account)
		VALUES (".db_escape($supp_name). ", "
		.db_escape($supp_ref). ", "
		.db_escape($address) . ", "
		.db_escape($supp_address) . ", "
		.db_escape($gst_no). ", "
		.db_escape($website). ", "
		.db_escape($supp_account_no). ", "
		.db_escape($bank_account). ", "
		.db_escape($credit_limit). ", "
		.db_escape($dimension_id). ", "
		.db_escape($dimension2_id). ", "
		.db_escape($curr_code). ", "
		.db_escape($payment_terms). ", "
		.db_escape($payable_account). ", "
		.db_escape($purchase_account). ", "
		.db_escape($payment_discount_account). ", "
		.db_escape($notes). ", "
		.db_escape($tax_group_id). ", "
		.db_escape($tax_included). ", "
		.db_escape($supp_member_number). ", "
		.db_escape($supp_loc). ", "
		.db_escape($member_adjustment_account). ")";
// error_log("insert query SQL:::::".$sql);
	db_query($sql,"The supplier could not be added");
}

//YIS::Modified::03062016::Save member number along with supplier details (For members who are suppliers)
//12082019::Feature#2::Material Tracking
function update_supplier($supplier_id, $supp_name, $supp_ref, $address, $supp_address, $gst_no, 
	$website, $supp_account_no, $bank_account, $credit_limit, $dimension_id, $dimension2_id, 
	$curr_code, $payment_terms, $payable_account, $purchase_account, $payment_discount_account, 
    $notes, $tax_group_id, $tax_included, $supp_member_number,$supp_loc, $member_adjustment_account)
{
	$sql = "UPDATE ".TB_PREF."suppliers SET supp_name=".db_escape($supp_name) . ",
		supp_ref=".db_escape($supp_ref) . ",
		address=".db_escape($address) . ",
		supp_address=".db_escape($supp_address) . ",
		gst_no=".db_escape($gst_no) . ",
		website=".db_escape($website) . ",
		supp_account_no=".db_escape($supp_account_no) . ",
		bank_account=".db_escape($bank_account) . ",
		credit_limit=".$credit_limit . ",
		dimension_id=".db_escape($dimension_id) . ",
		dimension2_id=".db_escape($dimension2_id) . ",
		curr_code=".db_escape($curr_code).",
		payment_terms=".db_escape($payment_terms) . ",
		payable_account=".db_escape($payable_account) . ",
		purchase_account=".db_escape($purchase_account) . ",
		payment_discount_account=".db_escape($payment_discount_account) . ",
		notes=".db_escape($notes) . ",
		tax_group_id=".db_escape($tax_group_id). ",
		tax_included=".db_escape($tax_included). ",
		supp_member_number=".db_escape($supp_member_number). ",
        supp_loc=".db_escape($supp_loc). ",
		member_adjustment_account=".db_escape($member_adjustment_account)
		." WHERE supplier_id = ".db_escape($supplier_id);

	db_query($sql,"The supplier could not be updated");
}

function delete_supplier($supplier_id)
{
	$sql="DELETE FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
	db_query($sql,"check failed");
}

function get_supplier_details($supplier_id, $to=null, $all=true)
{

	if ($to == null)
		$todate = date("Y-m-d");
	else
		$todate = date2sql($to);
	$past1 = get_company_pref('past_due_days');
	$past2 = 2 * $past1;
	// removed - supp_trans.alloc from all summations

	if ($all)
    	$value = "(trans.ov_amount + trans.ov_gst + trans.ov_discount)";
    else	
    	$value = "IF (trans.type=".ST_SUPPINVOICE." OR trans.type=".ST_BANKDEPOSIT.",
    		(trans.ov_amount + trans.ov_gst + trans.ov_discount - trans.alloc),
    		(trans.ov_amount + trans.ov_gst + trans.ov_discount + trans.alloc))";
	$due = "IF (trans.type=".ST_SUPPINVOICE." OR trans.type=".ST_SUPPCREDIT.",trans.due_date,trans.tran_date)";
    $sql = "SELECT supp.supp_name, supp.curr_code, ".TB_PREF."payment_terms.terms,

		Sum(IFNULL($value,0)) AS Balance,

		Sum(IF ((TO_DAYS('$todate') - TO_DAYS($due)) >= 0,$value,0)) AS Due,
		Sum(IF ((TO_DAYS('$todate') - TO_DAYS($due)) >= $past1,$value,0)) AS Overdue1,
		Sum(IF ((TO_DAYS('$todate') - TO_DAYS($due)) >= $past2,$value,0)) AS Overdue2,
		supp.credit_limit - Sum(IFNULL(IF(trans.type=".ST_SUPPCREDIT.", -1, 1) 
			* (ov_amount + ov_gst + ov_discount),0)) as cur_credit,
		supp.tax_group_id

		FROM ".TB_PREF."suppliers supp
			 LEFT JOIN ".TB_PREF."supp_trans trans ON supp.supplier_id = trans.supplier_id AND trans.tran_date <= '$todate',
			 ".TB_PREF."payment_terms

		WHERE
			 supp.payment_terms = ".TB_PREF."payment_terms.terms_indicator
			 AND supp.supplier_id = $supplier_id ";
	if (!$all)
		$sql .= "AND ABS(trans.ov_amount + trans.ov_gst + trans.ov_discount) - trans.alloc > ".FLOAT_COMP_DELTA." ";  
	$sql .= "GROUP BY
			  supp.supp_name,
			  ".TB_PREF."payment_terms.terms,
			  ".TB_PREF."payment_terms.days_before_due,
			  ".TB_PREF."payment_terms.day_in_following_month";

    $result = db_query($sql,"The customer details could not be retrieved");
    $supp = db_fetch($result);

    return $supp;
}

//YIS::Added::03062016::Save member number along with supplier details (For members who are suppliers)
function get_member_suppliers()
{
	$sql = "SELECT * FROM ".TB_PREF."suppliers WHERE supp_member_number <> null";

	return db_query($sql, "could not get member suppliers");
}


function get_supplier($supplier_id)
{
	$sql = "SELECT * FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
// 	error_log(sprintf(_("YIS::suppliers_db.inc::get_supplier()::SQL***:: %s "), $sql));
	$result = db_query($sql, "could not get supplier");

	return db_fetch($result);
}

//YIS::Added::03062016::Save member number along with supplier details (For members who are suppliers)
function get_member_supplier($supp_member_number)
{
	$sql = "SELECT * FROM ".TB_PREF."suppliers WHERE supp_member_number=".db_escape($supp_member_number);

	$result = db_query($sql, "could not get supplier");

	return db_fetch($result);
}


function get_supplier_name($supplier_id)
{
	$sql = "SELECT supp_name AS name FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);

	$result = db_query($sql, "could not get supplier");

	$row = db_fetch_row($result);

	return $row[0];
}

//YIS::Added::03062016::Save member number along with supplier details (For members who are suppliers)
function get_member_supplier_name($supp_member_number)
{
	$sql = "SELECT supp_name AS name FROM ".TB_PREF."suppliers WHERE supp_member_number=".db_escape($supp_member_number);

	$result = db_query($sql, "could not get member");

	$row = db_fetch_row($result);

	return $row[0];
}

//YIS::Added::11062016::Get the customer id of the member from supplier id
function get_member_custid_from_supplier_id($supplier_id)
{
	//First get the member number using supplier id
	$sql = "SELECT * FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
	$result = db_query($sql, "could not get supplier");
	$myrow = db_fetch($result);
	$member_number = $myrow["supp_member_number"];
	
	//Check if the member number is not null
	if (strlen($member_number) > 0)
	{
		//Get the customer id of this supplier member
		$sql = "SELECT debtor_no FROM ".TB_PREF."debtors_master WHERE cust_member_number=".db_escape($member_number);
		$result = db_query($sql, "could not get customer");
		$myrow = db_fetch($result);
		$cust_id = $myrow["debtor_no"];
		if ($cust_id > 0)
			return $cust_id;
		else
			return "";
	} else {
		return "";
	}
}


//YIS::Modified::11062016::Added member_adjustment_account
function get_supplier_accounts($supplier_id)
{
	$sql = "SELECT payable_account,purchase_account,payment_discount_account, member_adjustment_account FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);

	$result = db_query($sql, "could not get supplier");

	return db_fetch($result);
}

function get_supplier_contacts($supplier_id, $action=null)
{
	$results = array();
	$res = get_crm_persons('supplier', $action, $supplier_id);
	while($contact = db_fetch($res))
		$results[] = $contact;

	return $results;
}

function get_current_supp_credit($supplier_id)
{
	$suppdet = get_supplier_details($supplier_id);
	return $suppdet['cur_credit'];

}

//17072017::Ticket#336: Ability to generate custom document reference number
function get_next_supp_ref($type, $supplier_id)
{
    if ($type == ST_PURCHORDER)
        return get_next_po_ref($supplier_id);
    else if ($type == ST_SUPPRECEIVE)
        return get_next_grn_ref($supplier_id);
    else if ($type == ST_SUPPINVOICE)
        return get_next_grn_ref($supplier_id);
    else if ($type == ST_SUPPCREDIT)
        return get_next_dn_ref($supplier_id);
    
    else 
        return '';
}

//17072017::Ticket#336: Ability to generate custom document reference number
function get_next_po_ref($supplier_id)
{
    $sql = "SELECT next_po_ref FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
    $result = db_query($sql, "could not get supplier");
    
    $row = db_fetch_row($result);
    return $row[0];
}
//17072017::Ticket#336: Ability to generate custom document reference number
function get_next_grn_ref($supplier_id)
{
    $sql = "SELECT next_grn_ref FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
    error_log("supplier db::::get_next_po_ref()::SQL:::::".$sql);
    
    $result = db_query($sql, "could not get supplier");
    
    $row = db_fetch_row($result);
    
    return $row[0];
}
//17072017::Ticket#336: Ability to generate custom document reference number
function get_next_inv_ref($supplier_id)
{
    $sql = "SELECT next_inv_ref FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
    
    $result = db_query($sql, "could not get supplier");
    
    $row = db_fetch_row($result);
    
    return $row[0];
}
//17072017::Ticket#336: Ability to generate custom document reference number
function get_next_dn_ref($supplier_id)
{
    $sql = "SELECT next_dn_ref FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
    
    $result = db_query($sql, "could not get supplier");
    
    $row = db_fetch_row($result);
    
    return $row[0];
}

function is_new_supplier($id)
{
	$tables = array('supp_trans', 'grn_batch', 'purch_orders', 'purch_data');

	return !key_in_foreign_table($id, $tables, 'supplier_id');
}
?>