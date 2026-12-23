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

// YIS Modification
// function add_audit_trail($trans_type, $trans_no, $trans_date, $descr='')
// {
// 	$sql = "INSERT INTO ".TB_PREF."audit_trail"
// 		. " (type, trans_no, user, fiscal_year, gl_date, description, gl_seq)
// 			VALUES(".db_escape($trans_type).", ".db_escape($trans_no).","
// 			. $_SESSION["wa_current_user"]->user. ","
// 			. get_company_pref('f_year') .","
// 			. "'". date2sql($trans_date) ."',"
// 			. db_escape($descr). ", 0)";

// 	db_query($sql, "Cannot add audit info");
	
// 	// all audit records beside latest one should have gl_seq set to NULL
// 	// to avoid need for subqueries (not existing in MySQL 3) all over the code
// 	$sql = "UPDATE ".TB_PREF."audit_trail SET gl_seq = NULL"
// 		. " WHERE type=".db_escape($trans_type)." AND trans_no="
// 		.db_escape($trans_no)." AND id!=".db_insert_id();

// 	db_query($sql, "Cannot update audit gl_seq");
// }
function add_audit_trail($trans_type, $trans_no, $trans_date, $descr='', $action=0)
{
	$sql = "INSERT INTO ".TB_PREF."audit_trail"
		. " (type, trans_no, user, fiscal_year, gl_date, description, gl_seq, action)
			VALUES(".db_escape($trans_type).", ".db_escape($trans_no).","
			. $_SESSION["wa_current_user"]->user. ","
			. get_company_pref('f_year') .","
			. "'". date2sql($trans_date) ."',"
			. db_escape($descr). ", 0," . db_escape($action) . ")";

	db_query($sql, "Cannot add audit info");

	// all audit records beside latest one should have gl_seq set to NULL
	// to avoid need for subqueries (not existing in MySQL 3) all over the code
	$sql = "UPDATE ".TB_PREF."audit_trail SET gl_seq = NULL"
		. " WHERE type=".db_escape($trans_type)." AND trans_no="
		.db_escape($trans_no)." AND id!=".db_insert_id();

	db_query($sql, "Cannot update audit gl_seq");
}

function get_audit_trail_all($trans_type, $trans_no)
{
	$sql = "SELECT * FROM ".TB_PREF."audit_trail"
		." WHERE type=".db_escape($trans_type)." AND trans_no="
		.db_escape($trans_no);

	return db_query($sql, "Cannot get all audit info for transaction");
}

function get_audit_trail_last($trans_type, $trans_no)
{
	$sql = "SELECT * FROM ".TB_PREF."audit_trail"
		." WHERE type=".db_escape($trans_type).
			" AND trans_no=".db_escape($trans_no)." AND NOT ISNULL(gl_seq)";

	$res = db_query($sql, "Cannot get last audit info for transaction");
	if ($res)
		$row = db_fetch($res);

	return $row;
}

/*
	Confirm and close for edition all transactions up to date $todate, 
	and reindex	journal.
*/
function close_transactions($todate) {
	$errors = 0;
	$sql = "SELECT DISTINCT a.id, a.gl_date, a.fiscal_year"
		." FROM ".TB_PREF."gl_trans gl"
		." LEFT JOIN ". TB_PREF."audit_trail a ON 
			(gl.type=a.type AND gl.type_no=a.trans_no)"
		. " WHERE gl_date<='". date2sql($todate) ."'"
		. " AND NOT ISNULL(gl_seq)"
		. " ORDER BY a.fiscal_year, a.gl_date, a.id";

	$result = db_query($sql, "Cannot select transactions for closing");

	if (db_num_rows($result)) {
		$last_year = 0;

		while ($row = db_fetch($result)) {
			if ($row['fiscal_year'] == null) {
				$errors = 1; continue;
			}
			if ($last_year != $row['fiscal_year']) {
				$last_year = $row['fiscal_year'];
				$counter = 1; // reset counter on fiscal year change
			} else
				$counter++;
			$sql2 = "UPDATE ".TB_PREF."audit_trail SET"
				. " gl_seq=$counter"
				. " WHERE id=".$row['id'];
											
			db_query($sql2, "Cannot reindex journal");
		}
	}
	
	if ($errors) 
		display_warning(_("Some transactions journal GL postings were not indexed due to lack of audit trail record."));
}

/*
	Reopen all transactions for edition up from date $fromdate
*/
function open_transactions($fromdate) {

	$sql = "SELECT a.id, a.gl_date, a.fiscal_year"
		." FROM ".TB_PREF."gl_trans gl"
		." LEFT JOIN ". TB_PREF."audit_trail a ON 
			(gl.type=a.type AND gl.type_no=a.trans_no)"
		. " WHERE gl_date>='". date2sql($fromdate) ."'"
		. " AND !ISNULL(gl_seq)"
		. " ORDER BY a.fiscal_year, a.gl_date, a.id";

	$result = db_query($sql, "Cannot select transactions for openning");

	if (db_num_rows($result)) {
		$last_year = 0;

		while ($row = db_fetch($result)) {
			if ($row['fiscal_year'] == null) {
				continue;
			}
			$sql2 = "UPDATE ".TB_PREF."audit_trail SET"
				. " gl_seq=0"
				. " WHERE id=".$row['id'];
											
			db_query($sql2, "Cannot clear journal order");
		}
	}
}
/*
	Closed transactions have gl_seq number assigned.
*/
function is_closed_trans($type, $trans_no) {
	$sql = "SELECT	gl_seq  FROM ".TB_PREF."audit_trail"
		. " WHERE type=".db_escape($type)
		." AND trans_no=".db_escape($trans_no)
		." AND gl_seq>0";

	$res = db_query($sql, "Cannot check transaction");

	return db_num_rows($res);
}

//YIS Additions
function get_sql_for_audit_trail ()
{
    $loggedinuser = $_SESSION["wa_current_user"]->username;
    $userrole = $_SESSION["wa_current_user"]->access;
    
    $sql = "SELECT at.* ";
    
    // $sql .= ", CASE
    // WHEN at.type=" . ST_SALESORDER. " THEN so.dimension_id
    // END AS dimension_id ";
    // $sql .= ", CASE
    // WHEN at.type=" . ST_SALESORDER. " THEN so.dimension_id
    // WHEN at.type=" . ST_SALESINVOICE. " THEN dt.dimension_id
    // WHEN at.type=" . ST_CUSTCREDIT. " THEN dt.dimension_id
    // WHEN at.type=" . ST_CUSTPAYMENT. " THEN dt.dimension_id
    // WHEN at.type=" . ST_CUSTDELIVERY. " THEN dt.dimension_id
    // WHEN at.type=" . ST_PURCHORDER. " THEN po.dimension_id
    // WHEN at.type=" . ST_SUPPRECEIVE. " THEN grn.dimension_id
    // WHEN at.type=" . ST_SUPPAYMENT. " THEN st.dimension_id
    // WHEN at.type=" . ST_SUPPCREDIT. " THEN st.dimension_id
    // WHEN at.type=" . ST_SUPPINVOICE. " THEN st.dimension_id
    // END AS dimension_id ";
    
    // $sql .= ", CASE
    // WHEN at.type=" . ST_PURCHORDER . " THEN po.sales_order
    // WHEN at.type=" . ST_WORKORDER. " THEN wo.sales_order
    // END AS sales_order ";
    
    // $sql .= " FROM ".TB_PREF."audit_trail at
    // LEFT JOIN ".TB_PREF."sales_orders so ON so.order_no = at.trans_no
    // LEFT JOIN ".TB_PREF."debtor_trans dt ON dt.trans_no = at.trans_no
    // LEFT JOIN ".TB_PREF."purch_orders po ON po.order_no = at.trans_no
    // LEFT JOIN ".TB_PREF."grn_batch grn ON grn.id = at.trans_no
    // LEFT JOIN ".TB_PREF."supp_trans st ON st.trans_no = at.trans_no
    // LEFT JOIN ".TB_PREF."workorders wo ON wo.id = at.trans_no";
    
    $sql .= " FROM " . TB_PREF . "audit_trail at";
    
    // if ($_POST['dimension'] == ALL_TEXT && isset($_POST['dimension_str']) &&
    // strlen($_POST['dimension_str']) > 0) {
    // $sql .= "," .TB_PREF."dimensions as dim ";
    // }
    
    $sql .= " WHERE 1=1 ";
    
    if (isset($_POST['transypes']) && $_POST['transypes'] != ALL_TEXT &&
             $_POST['transypes'] != - 1) {
        $sql .= " AND at.type= " . db_escape($_POST['transypes']);
    }
    
    if (isset($_POST['user']) && $_POST['user'] != ALL_TEXT) {
        $sql .= " AND at.user= " . db_escape($_POST['user']);
    }
    
    if (isset($_POST['tran_action']) && $_POST['tran_action'] != ALL_NUMERIC)
    {
        $sql .= " AND at.action= " . db_escape($_POST['tran_action']);
    }
    
    // if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT &&
    // $_POST['supplier_id'] != -1)
    // {
    // $sql .= " AND person_id =" . db_escape($_POST['supplier_id']) . " AND
    // type_id IN (" . ST_PURCHORDER. "," . ST_SUPPINVOICE. "," . ST_SUPPCREDIT.
    // "," . ST_SUPPAYMENT. "," . ST_SUPPRECEIVE. "," . ST_SERVICEORDER. ") ";
    // }
    
    // if (isset($_POST['customer_id']) && $_POST['customer_id'] != ALL_TEXT &&
    // $_POST['customer_id'] != -1)
    // {
    // $sql .= " AND person_id =" . db_escape($_POST['customer_id']) . " AND
    // type_id IN (" . ST_SALESQUOTE . "," . ST_SALESORDER . "," .
    // ST_SALESINVOICE . "," . ST_CUSTCREDIT . "," . ST_CUSTPAYMENT. "," .
    // ST_CUSTDELIVERY. ") ";
    // }
    
//     $sql .= " AND at.gl_date >= '" . date2sql($_POST['TransAfterDate']) . "'";
//     $sql .= " AND at.gl_date <= '" . date2sql($_POST['TransToDate']) . "'";
    $sql .= " AND stamp >= '".date2sql($_POST['TransAfterDate'])."'";
    $sql .= " AND stamp <= '".date2sql($_POST['TransToDate'])."'";
    
    // if (isset($_POST['dimension']) && $_POST['dimension'] != ALL_TEXT &&
    // $_POST['dimension'] != -1)
    // {
    // $sql .= " AND at.dimension_id= " . db_escape($_POST['dimension']);
    // }else if (isset($_POST['dimension_str']) &&
    // strlen($_POST['dimension_str']) > 0){
    // $sql .= " AND dim.id = at.dimension_id AND dim.name LIKE ".db_escape('%'
    // . $_POST['dimension_str']. '%');
    // }
    
    error_log(sprintf(_("YIS::audit_trail_db.inc::get_sql_for_audit_trail()::SQL***:: %s "), $sql));
    return $sql;
}
                
                