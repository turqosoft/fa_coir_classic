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
//17072017::Ticket#336: Ability to generate custom document reference number
//21072017::Ticket#346: Custom reference numbering for all transactions
//062092019::Feature#100::Inventory Transfer
//--------------------------------------------------------------------------------------------------

function get_reference($type, $id)
{
	$sql = "SELECT * FROM ".TB_PREF."refs WHERE type=".db_escape($type)." AND id=".db_escape($id);

	$result = db_query($sql, "could not query reference table");
    $row = db_fetch($result);
    return $row['reference'];
}

//--------------------------------------------------------------------------------------------------

function update_reference($type, $id, $reference)
{
    $sql = "REPLACE ".TB_PREF."refs SET reference=".db_escape($reference)
			.", type=".db_escape($type).", id=".db_escape($id);
    db_query($sql, "could not update reference entry");
}

//--------------------------------------------------------------------------------------------------

function delete_reference($type, $id)
{
	$sql = "DELETE FROM ".TB_PREF."refs WHERE type=".db_escape($type)." AND id=".db_escape($id);

	return db_query($sql, "could not delete from reference table");
}

//--------------------------------------------------------------------------------------------------

function find_reference($type, $reference)
{
	// ignore refs references for voided transactions
	$sql = "SELECT r.id FROM ".TB_PREF."refs r LEFT JOIN ".TB_PREF."voided v ON"
		." r.type=v.type AND r.id=v.id"
		." WHERE r.type=".db_escape($type)
		." AND reference=".db_escape($reference)
		." AND ISNULL(`memo_`)";

	$result = db_query($sql, "could not query reference table");

    return (db_num_rows($result) > 0);
}

//--------------------------------------------------------------------------------------------------
//17072017::Ticket#336: Ability to generate custom document reference number
function save_next_reference($type, $reference, $prefix=null, $suffix=null)
{
    $sql = "UPDATE ".TB_PREF."sys_types SET next_reference=" . db_escape(trim($reference));
    
    if ($prefix != null && strlen(trim($prefix)) > 0)
        $sql .= ", prefix =" . db_escape(trim($prefix));
    if ($suffix != null && strlen(trim($suffix)) > 0)
        $sql .= ", suffix=" . db_escape(trim($suffix));
            
    $sql .= " WHERE type_id = ".db_escape($type);

	db_query($sql, "The next transaction ref for $type could not be updated");
}

//--------------------------------------------------------------------------------------------------
//20072017::Ticket#336: Ability to generate custom document reference number
function update_next_reference ($type, $reference, $prefix = null, $suffix = null)
{
    $sql = "UPDATE " . TB_PREF . "sys_types SET next_reference=" .
             db_escape(trim($reference));
    
    if ($prefix != null && strlen(trim($prefix)) > 0)
        $sql .= ", prefix =" . db_escape(trim($prefix));
    else
        $sql .= ", prefix =null";
    if ($suffix != null && strlen(trim($suffix)) > 0)
        $sql .= ", suffix=" . db_escape(trim($suffix));
    else
        $sql .= ", suffix=null";
    
    $sql .= " WHERE type_id = " . db_escape($type);
    error_log(sprintf(_("YIS::referencess_db.inc::save_next_reference()::sql:: %s "), $sql));
    db_query($sql, "The next transaction ref for $type could not be updated");
}


//--------------------------------------------------------------------------------------------------
//17072017::Ticket#336: Ability to generate custom document reference number
function save_supp_next_reference($type, $reference, $supplier_id)
{
    error_log(sprintf(_("YIS::referencess_db.inc::save_supp_next_reference()::Next number:: %s "), $reference));
    //Check if the supplier has custom serial tracking enabled
    if ($type == ST_PURCHORDER) {
        $sql = "SELECT next_po_ref FROM ".TB_PREF."suppliers WHERE supplier_id = ".db_escape($supplier_id);
        $result = db_query($sql,"Supplier's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."suppliers SET next_po_ref=" . db_escape($reference) . " WHERE supplier_id = ".db_escape($supplier_id);
            db_query($sql, "The next transaction ref for $type with supplier id- $supplier_id could not be updated");
        }
    }
    if ($type == ST_SUPPRECEIVE) {
        $sql = "SELECT next_grn_ref FROM ".TB_PREF."suppliers WHERE supplier_id = ".db_escape($supplier_id);
        $result = db_query($sql,"Supplier's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."suppliers SET next_grn_ref=" . db_escape($reference) . " WHERE supplier_id = ".db_escape($supplier_id);
            db_query($sql, "The next transaction ref for $type with supplier id- $supplier_id could not be updated");
        }
    }
    if ($type == ST_SUPPINVOICE) {
        $sql = "SELECT next_inv_ref FROM ".TB_PREF."suppliers WHERE supplier_id = ".db_escape($supplier_id);
        $result = db_query($sql,"Supplier's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."suppliers SET next_inv_ref=" . db_escape($reference) . " WHERE supplier_id = ".db_escape($supplier_id);
            db_query($sql, "The next transaction ref for $type with supplier id- $supplier_id could not be updated");
        }
    }
    if ($type == ST_SUPPCREDIT) {
        $sql = "SELECT next_dn_ref FROM ".TB_PREF."suppliers WHERE supplier_id = ".db_escape($supplier_id);
        $result = db_query($sql,"Supplier's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."suppliers SET next_dn_ref=" . db_escape($reference) . " WHERE supplier_id = ".db_escape($supplier_id);
            db_query($sql, "The next transaction ref for $type with supplier id- $supplier_id could not be updated");
        }
    }
    if ($type == ST_SUPPAYMENT) {
        $sql = "SELECT next_pmt_ref FROM ".TB_PREF."suppliers WHERE supplier_id = ".db_escape($supplier_id);
        $result = db_query($sql,"Supplier's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."suppliers SET next_pmt_ref=" . db_escape($reference) . " WHERE supplier_id = ".db_escape($supplier_id);
            db_query($sql, "The next transaction ref for $type with supplier id- $supplier_id could not be updated");
        }
    }
}
//--------------------------------------------------------------------------------------------------
//20072017::Ticket#336: Ability to generate custom document reference number::Save customer specific sequence number
function save_cust_next_reference($type, $reference, $customer_id)
{
    //Check if the supplier has custom serial tracking enabled
    if ($type == ST_SALESQUOTE) {
        $sql = "SELECT next_quo_ref FROM ".TB_PREF."debtors_master WHERE debtor_no = ".db_escape($customer_id);
        //error_log(sprintf(_("YIS::referencess_db.inc::save_cust_next_reference()::Select sql:: %s "), $sql));
        $result = db_query($sql,"Customer's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."debtors_master SET next_quo_ref=" . db_escape($reference) . " WHERE debtor_no = ".db_escape($customer_id);
            //error_log(sprintf(_("YIS::referencess_db.inc::save_cust_next_reference()::Update sql:: %s "), $sql));
            db_query($sql, "The next transaction ref for $type with customer id- $customer_id could not be updated");
        }
    }
    if ($type == ST_SALESORDER) {
        $sql = "SELECT next_so_ref FROM ".TB_PREF."debtors_master WHERE debtor_no = ".db_escape($customer_id);
        $result = db_query($sql,"Customer's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."debtors_master SET next_so_ref=" . db_escape($reference) . " WHERE debtor_no = ".db_escape($customer_id);
            db_query($sql, "The next transaction ref for $type with customer id- $customer_id could not be updated");
        }
    }
    if ($type == ST_CUSTDELIVERY) {
        $sql = "SELECT next_del_ref FROM ".TB_PREF."debtors_master WHERE debtor_no = ".db_escape($customer_id);
        $result = db_query($sql,"Customer's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."debtors_master SET next_del_ref=" . db_escape($reference) . " WHERE debtor_no = ".db_escape($customer_id);
            db_query($sql, "The next transaction ref for $type with customer id- $customer_id could not be updated");
        }
    }
    if ($type == ST_SALESINVOICE) {
        $sql = "SELECT next_inv_ref FROM ".TB_PREF."debtors_master WHERE debtor_no = ".db_escape($customer_id);
        $result = db_query($sql,"Customer's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."debtors_master SET next_inv_ref=" . db_escape($reference) . " WHERE debtor_no = ".db_escape($customer_id);
            db_query($sql, "The next transaction ref for $type with customer id- $customer_id could not be updated");
        }
    }
    if ($type == ST_CUSTPAYMENT) {
        $sql = "SELECT next_rcpt_ref FROM ".TB_PREF."debtors_master WHERE debtor_no = ".db_escape($customer_id);
        $result = db_query($sql,"Customer's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."debtors_master SET next_rcpt_ref=" . db_escape($reference) . " WHERE debtor_no = ".db_escape($customer_id);
            db_query($sql, "The next transaction ref for $type with customer id- $customer_id could not be updated");
        }
    }
    if ($type == ST_CUSTCREDIT) {
        $sql = "SELECT next_cn_ref FROM ".TB_PREF."debtors_master WHERE debtor_no = ".db_escape($customer_id);
        $result = db_query($sql,"Customer's next ref could not be retreived");
        $row = db_fetch_row($result);
        if ($row[0] > 0) {//If enabled increment the value
            $sql = "UPDATE ".TB_PREF."debtors_master SET next_cn_ref=" . db_escape($reference) . " WHERE debtor_no = ".db_escape($customer_id);
            db_query($sql, "The next transaction ref for $type with customer id- $customer_id could not be updated");
        }
    }
}
//--------------------------------------------------------------------------------------------------
//21072017::Ticket#346: Custom reference numbering for dimensions
//062092019::Feature#100::Inventory Transfer
//12102019::Feature#57: Purchase Return & Rejection Return
function get_next_reference($type)
{
    $sql = "SELECT next_reference, prefix, suffix FROM ".TB_PREF."sys_types WHERE type_id = ".db_escape($type);

    $result = db_query($sql,"The last transaction ref for $type could not be retreived");

    $row = db_fetch_row($result);
    if ($type == ST_DIMENSION || $type == ST_SERVICEORDER || $type == ST_WORKORDER || $type == ST_BANKPAYMENT || $type == ST_BANKDEPOSIT
        || $type == ST_BANKTRANSFER || $type == ST_JOURNAL || $type == ST_LOCTRANSFER || $type == ST_INVADJUST || $type == ST_LOCSEND
        || $type == ST_SORECEIVE || $type == ST_MANURECEIVE || $type == ST_SOISSUE || $type == ST_EMPLPAYMENT || $type == ST_PURCHASERETURNS
        || $type == ST_PURCHASEREPLACE)
        return $row[1] . $row[0] . $row[2];
    else 
        return $row[0];
}

//--------------------------------------------------------------------------------------------------
//17072017::Ticket#336: Ability to generate custom document reference number
function get_prefix($type)
{
    $sql = "SELECT prefix FROM ".TB_PREF."sys_types WHERE type_id = ".db_escape($type);
    
    $result = db_query($sql,"The prefix for $type could not be retreived");
    
    $row = db_fetch_row($result);
    return $row[0];
}
//--------------------------------------------------------------------------------------------------
//17072017::Ticket#336: Ability to generate custom document reference number
function get_suffix($type)
{
    $sql = "SELECT suffix FROM ".TB_PREF."sys_types WHERE type_id = ".db_escape($type);
    
    $result = db_query($sql,"The prefix for $type could not be retreived");
    
    $row = db_fetch_row($result);
    return $row[0];
}

//17072017::Ticket#336: Ability to generate custom document reference number
function get_supplier_reference($type, $supplier_id=null) {
    $next_reference = get_next_reference($type);
    $suffix = get_suffix($type);
    $prefix = get_prefix($type);
    if ($supplier_id != null)
        $supp_suffix = get_next_supp_ref($type, $supplier_id);
    else 
        $supp_suffix = '';
    if (strlen($supp_suffix) > 0 && $supp_suffix > 0) $supp_suffix = "/" . $supp_suffix;
    else $supp_suffix = '';
    
    $reference = $prefix . $next_reference . $supp_suffix . $suffix;
    return $reference;
}

//17072017::Ticket#336: Ability to generate custom document reference number
function get_customer_reference($type, $customer_id=null) {
    $next_reference = get_next_reference($type);
    $suffix = get_suffix($type);
    $prefix = get_prefix($type);
    if ($customer_id!= null)
        $cust_suffix = get_next_cust_ref($type, $customer_id);
    else
        $cust_suffix = '';
    if (strlen($cust_suffix) > 0 && $cust_suffix> 0) $cust_suffix= "/" . $cust_suffix;
    else $cust_suffix= '';
            
    $reference = $prefix . $next_reference. $cust_suffix . $suffix;
    return $reference;
}

?>