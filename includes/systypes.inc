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
 * YIS::Modified::31052016::Added ST_STUFFING
 * YIS::Modified::23062016::Added ST_DRAWBACK
 * YIS::Modified::25022017::Added ST_SERVICEORDER
 * YIS::Modified::26022017::Added ST_SORECEIVE
 * 16122018::Ticket#984: Certain Trans Types showing type not available error in Void Transaction page
 * 12082019::Feature#99:V3 Enhancement - Material Tracking
 * 02092019::Feature#100::Inventory Transfer
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */

//-----------------------------------------------------------------------------------------
//	Returns next transaction number.
//	Used only for transactions stored in tables without autoincremented key.
//
function get_next_trans_no ($trans_type){

	$st = get_systype_db_info($trans_type);

	if (!($st && $st[0] && $st[2])) {
		// this is in fact internal error condition.
		display_error('Internal error: invalid type passed to get_next_trans_no()');
		return 0;
	}
	$sql = "SELECT MAX(`$st[2]`) FROM $st[0]";

	if ($st[1] != null)
		 $sql .= " WHERE `$st[1]`=".db_escape($trans_type);

    $result = db_query($sql,"The next transaction number for $trans_type could not be retrieved");
    $myrow = db_fetch_row($result);

    return $myrow[0] + 1;
}

//-----------------------------------------------------------------------------
//YIS::MOdified::31052016::Added ST_STUFFING
//YIS::Modified::23062016::Added ST_DRAWBACK
//YIS::Modified::25022017::Added ST_SERVICEORDER
//YIS::Modified::26022017::Added ST_SORECEIVE
//YIS::Modified::28022017::Added ST_SOISSUE
//16122018::Ticket#984: Certain Trans Types showing type not available error in Void Transaction page
//12082019::Feature#99:V3 Enhancement - Material Tracking
//02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
function get_systype_db_info($type)
{
	switch ($type)
	{
        case     ST_JOURNAL      : return array("".TB_PREF."gl_trans", "type", "type_no", null, "tran_date");
        case     ST_BANKPAYMENT  : return array("".TB_PREF."bank_trans", "type", "trans_no", "ref", "trans_date");
        case     ST_BANKDEPOSIT  : return array("".TB_PREF."bank_trans", "type", "trans_no", "ref", "trans_date");
        case     3               : return null;
        case     ST_BANKTRANSFER : return array("".TB_PREF."bank_trans", "type", "trans_no", "ref", "trans_date");
        case     ST_SALESINVOICE : return array("".TB_PREF."debtor_trans", "type", "trans_no", "reference", "tran_date");
        case     ST_CUSTCREDIT   : return array("".TB_PREF."debtor_trans", "type", "trans_no", "reference", "tran_date");
        case     ST_CUSTPAYMENT  : return array("".TB_PREF."debtor_trans", "type", "trans_no", "reference", "tran_date");
        case     ST_CUSTDELIVERY : return array("".TB_PREF."debtor_trans", "type", "trans_no", "reference", "tran_date");
        
        case     ST_SERVICEORDER : return array("".TB_PREF."service_orders", null, "order_no", "reference", "ord_date");
        case     ST_SORECEIVE    : return array("".TB_PREF."so_grn_batch", null, "id", "reference", "delivery_date");
        case     ST_SOISSUE      : return array("".TB_PREF."so_issues", null, "issue_no", "reference", "issue_date");
        
        case     ST_STUFFING : return array("".TB_PREF."debtor_trans", "type", "trans_no", "reference", "tran_date");
        case     ST_DRAWBACK : return array("".TB_PREF."gl_trans", "type", "type_no", null, "tran_date");
        
        //16092019::Feature#101::v3 Enhancement - Packing & Stuffing
        case     ST_SALESORDER_STUFFING : return array("".TB_PREF."stuffing_order_header", "trans_type", "order_no", "reference", "tran_date");
        
        case     ST_ISSUEMATERIAL_RETURN  : return array("".TB_PREF."return_issued_materials", "type","trans_no", "reference", "tran_date");
        case     ST_ISSUEMATERIAL  : return array("".TB_PREF."issued_materials", "type","trans_no", "reference", "tran_date");
        
        //02092019::Feature#100::Inventory Transfer
        case     ST_LOCSEND : return array("".TB_PREF."inv_loc_transfer", "type", "id", "reference", "tran_date");
        case     ST_LOCTRANSFER : return array("".TB_PREF."inv_loc_transfer", "type", "id", "reference", "tran_date");
        
        //case     ST_LOCTRANSFER  : return array("".TB_PREF."stock_moves", "type", "trans_no", "reference", "tran_date");
        case     ST_INVADJUST    : return array("".TB_PREF."stock_moves", "type", "trans_no", "reference", "tran_date");
        case     ST_PURCHORDER   : return array("".TB_PREF."purch_orders", null, "order_no", "reference", "ord_date");
        case     ST_SUPPINVOICE  : return array("".TB_PREF."supp_trans", "type", "trans_no", "reference", "tran_date");
        case     ST_SUPPCREDIT   : return array("".TB_PREF."supp_trans", "type", "trans_no", "reference", "tran_date");
        case     ST_SUPPAYMENT   : return array("".TB_PREF."supp_trans", "type", "trans_no", "reference", "tran_date");
        case     ST_SUPPRECEIVE  : return array("".TB_PREF."grn_batch", null, "id", "reference", "delivery_date");
        case     ST_WORKORDER    : return array("".TB_PREF."workorders", null, "id", "wo_ref", "released_date");
        case     ST_MANUISSUE    : return array("".TB_PREF."wo_issues", null, "issue_no", "reference", "issue_date");
        case     ST_MANURECEIVE  : return array("".TB_PREF."wo_manufacture", null, "id", "reference", "date_");
        case     ST_SALESORDER   : return array("".TB_PREF."sales_orders", "trans_type", "order_no", "reference", "ord_date");
        case     31              : return array("".TB_PREF."service_orders", null, "order_no", "cust_ref", "date");
        case     ST_SALESQUOTE   : return array("".TB_PREF."sales_orders", "trans_type", "order_no", "reference", "ord_date");
        case	 ST_DIMENSION    : return array("".TB_PREF."dimensions", null, "id", "reference", "date_");
        case     ST_COSTUPDATE   : return array("".TB_PREF."gl_trans", "type", "type_no", null, "tran_date");
        case     ST_EMPLPAYMENT	 : return array("".TB_PREF."empl_payslip_payment",null, "id", "reference", "date_paid");
        
        //16092019::Feature#101::v3 Enhancement - Packing & Stuffing
        case     ST_STUFFINGORDER_ISSUE    : return array("".TB_PREF."stuffing_order_issue", null, "issue_no", "reference", "issue_date");
        case     ST_STUFFINGORDER_ISSUE_RETURN   : return array("".TB_PREF."stuffing_order_issue", null, "issue_no", "reference", "issue_date");
        
        case 43                  : return null;
        case 50                  : return null;
        case 61                  : return null;
        case 63                  : return null;
        case 64                  : return null;
        case 65                  : return null;
        case 66                  : return null;
	}

	display_db_error("invalid type ($type) sent to get_systype_db_info", "", true);
}

function get_systypes()
{
	$sql = "SELECT * FROM ".TB_PREF."sys_types";
	$result = db_query($sql, "could not query systypes table");
	return $result;
}

?>