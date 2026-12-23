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
 * 28052018::Ticket#737: Packing management
 * 12082019::Feature#99:V3 Enhancement - Material Tracking
 * 02092019::Feature#100::Inventory Transfer
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 * 01042020::Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
 * 05052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
 */
//----------------------------------------------------------------------------------
//	FrontAccounting system transaction types
//
define('ST_JOURNAL', 0);

define('ST_BANKPAYMENT', 1);
define('ST_BANKDEPOSIT', 2);
define('ST_BANKTRANSFER', 4);

define('ST_SALESINVOICE', 10);
define('ST_CUSTCREDIT', 11);
define('ST_CUSTPAYMENT', 12);
define('ST_CUSTDELIVERY', 13);

define('ST_ISSUEMATERIAL', 14);
define('ST_ISSUEMATERIAL_RETURN', 15);

define('ST_LOCTRANSFER', 16);

define('ST_LOCSEND', 19);

define('ST_INVADJUST', 17);

define('ST_PURCHORDER', 18);
define('ST_SUPPINVOICE', 20);
define('ST_SUPPCREDIT', 21);
define('ST_SUPPAYMENT', 22);
define('ST_SUPPRECEIVE', 25);

define('ST_WORKORDER', 26);
define('ST_MANUISSUE', 28);
define('ST_MANURECEIVE', 29);


define('ST_SALESORDER', 30);
define('ST_SALESQUOTE', 32);
define('ST_COSTUPDATE', 35);
define('ST_DIMENSION', 40);

//YIS::Added for Export Reports
define('ST_COG', 41);
define('ST_COV_LET', 42);

define('ST_EMPLPAYMENT', 43);

//YIS::Added::Stuffing plan
define('ST_SALESORDER_STUFFING', 44);
define('ST_STUFFING', 45);

//YIS::22062016::Added::Drawback charges
define('ST_DRAWBACK', 46);

//YIS::Added::23022017::Outsourced Manufacture
define('ST_SERVICEORDER', 47);
define('ST_SORECEIVE', 48);
define('ST_SOISSUE', 49);
define('ST_DELIVER', 62);

define('ST_ITEMCODE', 50);//ITEM CODE
define('ST_PURCHORDER_DETAIL', 51);
define('ST_SALESORDER_SUMMARY', 52);//11032017::Sales Order Summary report
define('ST_SALESORDER_DETAIL', 53);//18032017::Sales Order Detailed report with images
define('ST_WORKORDER_DETAIL', 54);//1803207::Work order detailed report with images

//YIS::Added::27082016::Workflow status
// define('ST_WF_OPEN', 53);
// define('ST_WF_CLOSE', 54);
// define('ST_WF_REJECT', 55);
// define('ST_WF_APPROVE', 56);
// define('ST_WF_RETURN', 57);
//27032017::Ticket#222::Added sysnames for workflow status
define('ST_WF_OPEN', 55);
define('ST_WF_CLOSE', 56);
define('ST_WF_REJECT', 57);
define('ST_WF_APPROVE', 58);
define('ST_WF_RETURN', 59);

define('ST_WORKFLOW', 60);

define('ST_LANDING', 61);

define('ST_RETURN', 63);

//28052018::Ticket#737: Packing management
define('ST_PACKING', 64);
define('ST_PACKING_ISSUE', 65);
define('ST_PACKING_RETURN', 66);

define('ST_EMPLPAYSLIP', 67);
//01042020::Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
define('ST_EMPL_ADV_PAYMENT', 68);


define('ST_PURCHASERETURNS', 69);//08072019::Feature#57: Purchase Return & Rejection Return
define('ST_PURCHASEREPLACE', 70);//12102019::Feature#57: Purchase Return & Rejection Return

define('ST_STUFFINGORDER_ISSUE', 71);//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
define('ST_STUFFINGORDER_ISSUE_RETURN', 72);//16092019::Feature#101::v3 Enhancement - Packing & Stuffing

define('ST_SOSETTLEMENT', 73);//05052020::Feature #249 - Phase 3 - Service Order settlement report enhancements

// Don't include these defines in the $systypes_array.
// They are used for documents only.
define ('ST_STATEMENT', 91);
define ('ST_CHEQUE', 92);

// document inheritance
$document_child_types = array(
		ST_SALESQUOTE => ST_SALESORDER,
		ST_SALESORDER => ST_CUSTDELIVERY,
		ST_CUSTDELIVERY => ST_SALESINVOICE,
		ST_SALESINVOICE => ST_CUSTCREDIT,

		ST_PURCHORDER => ST_SUPPRECEIVE,
		ST_SUPPRECEIVE => ST_SUPPINVOICE,
		ST_SUPPINVOICE => ST_SUPPCREDIT,
);

function get_child_type($type)
{
	global $document_child_types;
	return isset($document_child_types[$type]) ? $document_child_types[$type] : 0;
}

function get_parent_type($type)
{
	global $document_child_types;
	$child = array_search($type, $document_child_types);
	return $child ? $child : 0;
}

//----------------------------------------------------------------------------------
//		Bank transaction types
//
define('BT_TRANSFER', 0);
define('BT_CHEQUE', 1);
define('BT_CREDIT', 2);
define('BT_CASH', 3);

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/dimensions/includes/dimensions_db.inc");
//----------------------------------------------------------------------------------
//	Payment types
//
define('PT_MISC', 0);
define('PT_WORKORDER', 1);
define('PT_CUSTOMER', 2);
define('PT_SUPPLIER', 3);
define('PT_QUICKENTRY', 4);
define('PT_DIMESION', 5);

//YIS::Added::02032016::Salary payment for employees
define('PT_EMPLOYEE', 6);


function payment_person_currency($type, $person_id)  {
	switch ($type)
	{
		case PT_MISC :
		case PT_QUICKENTRY :
		case PT_WORKORDER :
			return get_company_currency();

		case PT_CUSTOMER :
			return get_customer_currency($person_id);

		case PT_SUPPLIER :
			return get_supplier_currency($person_id);

		default :
			return get_company_currency();
	}
}

function payment_person_name($type, $person_id, $full=true) {
	global $payment_person_types;

	switch ($type)
	{
		case PT_MISC :
			return $person_id;
		case PT_QUICKENTRY :
			$qe = get_quick_entry($person_id);
			return ($full ? $payment_person_types[$type] . " ":"") . $qe["description"];
		case PT_WORKORDER :
			global $wo_cost_types;
			return $wo_cost_types[$person_id];
		case PT_CUSTOMER :
			return ($full ?$payment_person_types[$type] . " ":"") . get_customer_name($person_id);
		case PT_SUPPLIER :
			return ($full ? $payment_person_types[$type] . " ":"") . get_supplier_name($person_id);
		case PT_EMPLOYEE:
		    return "Employee : " . get_empl_name($person_id);
		default :
			//DisplayDBerror("Invalid type sent to person_name");
			//return;
			return '';
	}
}

function payment_person_has_items($type) {
	switch ($type)
	{
		case PT_MISC :
			return true;
		case PT_QUICKENTRY :
			return db_has_quick_entries();
		case PT_WORKORDER : // 070305 changed to open workorders JH
			return db_has_open_workorders();
		case PT_CUSTOMER :
			return db_has_customers();
		case PT_SUPPLIER :
			return db_has_suppliers();
		case PT_EMPLOYEE :
		    return db_has_employees();
		default :
			display_db_error("Invalid type sent to has_items", "");
			return false;
	}
}
//----------------------------------------------------------------------------------
//	Payment terms categories
//
define('PM_ANY', 0);
define('PM_CASH', 1);
define('PM_CREDIT', 2);

//----------------------------------------------------------------------------------
//	Manufacturing types
//
define('WO_ASSEMBLY', 0);
define('WO_UNASSEMBLY', 1);
define('WO_ADVANCED', 2);

define('WO_LABOUR', 0);
define('WO_OVERHEAD', 1);

//----------------------------------------------------------------------------------
//	GL account classes
//
define('CL_NONE', 0); // for backward compatibility
define('CL_ASSETS', 1);
define('CL_LIABILITIES', 2);
define('CL_EQUITY', 3);
define('CL_INCOME', 4);
define('CL_COGS', 5);
define('CL_EXPENSE', 6);

function get_class_type_convert($ctype)
{
	global $use_oldstyle_convert;
	if (isset($use_oldstyle_convert) && $use_oldstyle_convert == 1)
		return (($ctype >= CL_INCOME || $ctype == CL_NONE) ? -1 : 1);
	else	
		return ((($ctype >= CL_LIABILITIES && $ctype <= CL_INCOME) || $ctype == CL_NONE) ? -1 : 1);
}
//----------------------------------------------------------------------------------
//	Quick entry types
//
define('QE_PAYMENT', '1');
define('QE_DEPOSIT', '2');
define('QE_JOURNAL', '3');
define('QE_SUPPINV', '4');

//----------------------------------------------------------------------------------
//	Special option values for various list selectors.
//
define('ANY_TEXT', '');
define('ANY_NUMERIC', -1);
define('ALL_TEXT', '');
define('ALL_NUMERIC', -1);

//----------------------------------------------------------------------------------
// Special class values for tables (start_table())
define('TABLESTYLE',  1);
define('TABLESTYLE2', 2);
define('TABLESTYLE_NOBORDER', 3);

//----------------------------------------------------------------------------------

define('TAG_ACCOUNT',   1);
define('TAG_DIMENSION', 2);
//----------------------------------------------------------------------------------
// Payment term types

define('PTT_PRE', 1);
define('PTT_CASH', 2);
define('PTT_DAYS', 3);
define('PTT_FOLLOWING', 4);

/*
 * YIS::Included to handle local and foreign report formats
 */
define('LOCAL_CURRENCY', 'Rs');

/*
 * YIS::Added::01012017::Ticket#137-HCM&Payroll
 */
define('TS_NOT_APPROVED', 0);
define('TS_APPROVED', 1);

define('EMP', 0);
define('ORG', 1);

include_once($path_to_root . '/includes/sysnames.inc');

//YIS Additions
define('ST_AUDIT_NEW', 1);
define('ST_AUDIT_MODIFY', 2);
define('ST_AUDIT_DELETE', 3);
define('ST_AUDIT_VOID', 4);

//23012018::Ticket#562: Save Return Reason & Print Service Order Returns
define('RET_RETURN', 1);
define('RET_REJECT', 2);

//23022019::Ticket#948: Payroll Implementation
define('PAY_FREQ_WEEK', 1);
define('PAY_FREQ_MONTH', 2);
define('PAY_FREQ_QTLY', 3);
define('PAY_FREQ_HALY', 4);
define('PAY_FREQ_YRLY', 5);

//23022019::Ticket#948: Payroll Implementation
define('CALC_PERCENTAGE', 1);
define('CALC_FLAT', 2);
define('CALC_SLAB', 3);

?>