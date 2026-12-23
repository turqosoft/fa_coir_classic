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

//27032017::Ticket#222::Added sysnames for workflow status
//14082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
//16102017::Ticket#436: Reference setup for Stuffing from sales order
//23012018::Ticket#562: Save Return Reason & Print Service Order Returns
//28052018::Ticket#737: Packing management
//19022019::Ticket#948: Payroll Implementation
//12082019::Feature#99:V3 Enhancement - Material Tracking
//02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//01042020::Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
//26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery

//----------------------------------------------------------------------------------
//	FrontAccounting global system names. They have to be stored separate from
//	sys types defines to enable inclusion after every language change
//	(which happens for multilanguage bulk reports)
//
global $systypes_array, $bank_account_types, $bank_transfer_types, 
	$payment_person_types, $wo_types_array, $wo_cost_types, $class_types,
	$quick_actions, $quick_entry_types, $stock_types, $tag_types, $wf_status_array, 
    $datasheet_criteria,$ts_units_array,$pr_types_array;

    global $payout_frequency, $calculation_type;

//YIS::Modified::28022017::Added ST_SERVICEORDER, ST_SORECEIVE, ST_MANUISSUE
//01032017::Added ST_DRAWBACK
//16102017::Ticket#436: Reference setup for Stuffing from sales order
//23012018::Ticket#562: Save Return Reason & Print Service Order Returns
////02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//01042020::Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
$systypes_array = array (
	ST_JOURNAL => _("Journal Entry"),
	ST_BANKPAYMENT => _("Bank Payment"),
	ST_BANKDEPOSIT => _("Bank Deposit"),
	ST_BANKTRANSFER => _("Funds Transfer"),
	ST_SALESINVOICE => _("Sales Invoice"),
	ST_CUSTCREDIT => _("Customer Credit Note"),
	ST_CUSTPAYMENT => _("Customer Payment"),
	ST_CUSTDELIVERY => _("Delivery Note"),
	ST_LOCTRANSFER => _("Receive at Location"),
	ST_INVADJUST => _("Inventory Adjustment"),
	ST_PURCHORDER => _("Purchase Order"),
	ST_SUPPINVOICE => _("Supplier Invoice"),
	ST_SUPPCREDIT => _("Supplier Credit Note"),
	ST_SUPPAYMENT => _("Supplier Payment"),
	ST_SUPPRECEIVE => _("Purchase Order Delivery"),
	ST_WORKORDER => _("Work Order"),
	ST_MANUISSUE => _("Work Order Issue"),
	ST_MANURECEIVE => _("Work Order Production"),
	ST_SALESORDER => _("Sales Order"),
	ST_SALESQUOTE => _("Sales Quotation"),
	ST_COSTUPDATE => _("Cost Update"),
	ST_DIMENSION => _("Dimension"),
	ST_EMPLPAYMENT => _("Employee Payment"),
    ST_EMPL_ADV_PAYMENT => _("Employee Advance Payment"),
        ST_DRAWBACK => _("Drawback Payment"),
        ST_SERVICEORDER => _("Service Order"),
        ST_SORECEIVE => _("Receive Service Order Items"),
        ST_SOISSUE => _("Service Order Issue"),
    ST_DELIVER => _("Service Order Delivery"),
        ST_LANDING=> _("Landing"),
        ST_ITEMCODE => _("Item Code"),
        ST_STUFFING => _("Stuffing"),
        ST_RETURN => _("Return Landed Items"),
    //12082019::Feature#99:V3 Enhancement - Material Tracking
    ST_ISSUEMATERIAL => _("Issue Material"),
    ST_ISSUEMATERIAL_RETURN => _("Return Issue Material "),
    //02092019::Feature#100::Inventory Transfer
    ST_LOCSEND => _("Send To Location"),
    //28052018::Ticket#737: Packing management
    ST_PACKING => _("Packing"),
    ST_PACKING_ISSUE => _("Issue to Packing"),
    ST_PACKING_RETURN => _("Return from Packing"),
    //16092019::Feature#101::v3 Enhancement - Packing & Stuffing
    ST_SALESORDER_STUFFING => _("Sales Order Stuffing"),
    ST_STUFFINGORDER_ISSUE =>_("Stuffing Order Issue"),
    ST_STUFFINGORDER_ISSUE_RETURN =>_("Stuffing Order Issue Return"),
    //12102019::Feature#57: Purchase Return & Rejection Return
    ST_PURCHASERETURNS =>_("Purchase Return"),
    ST_PURCHASEREPLACE =>_("Purchase Replace")
);

//27032017::Ticket#222::Added sysnames for workflow status
$wf_status_array = array (
        ST_WF_OPEN => _("Open"),
        ST_WF_CLOSE => _("Closed"),
        ST_WF_REJECT => _("Rejected"),
        ST_WF_RETURN => _("Returned"),
        ST_WF_APPROVE => _("Approved")
);


$type_shortcuts = array(
	ST_JOURNAL => _("GJ"), // general journal
	ST_BANKPAYMENT => _("BP"),
	ST_BANKDEPOSIT => _("BD"),
	ST_BANKTRANSFER => _("BT"),
	ST_SALESINVOICE => _("SI"),
	ST_CUSTCREDIT => _("CN"),
	ST_CUSTPAYMENT => _("CP"),
	ST_CUSTDELIVERY => _("DN"),
	ST_LOCTRANSFER => _("IT"), // inventory transfer
	ST_INVADJUST => _("IA"),
	ST_PURCHORDER => _("PO"),
	ST_SUPPINVOICE => _("PI"), // purchase invoice
	ST_SUPPCREDIT => _("PC"),
	ST_SUPPAYMENT => _("SP"),
	ST_SUPPRECEIVE => _("GRN"),
	ST_WORKORDER => _("WO"),
	ST_MANUISSUE => _("WI"),
	ST_MANURECEIVE => _("WP"),
	ST_SALESORDER => _("SO"),
	ST_SALESQUOTE => _("SQ"),
	ST_COSTUPDATE => _("CU"),
	ST_DIMENSION => _("Dim"),
	ST_EMPLPAYMENT => _("EPay")
);


//----------------------------------------------------------------------------------
//		Bank transaction types
//
$bank_account_types = array (
	BT_TRANSFER => _("Savings Account"),
		_("Chequing Account"),
		_("Credit Account"),
		_("Cash Account"),
        _("Current Account")
	);

$bank_transfer_types = array(
	BT_TRANSFER => _("Transfer"),
			_("Cheque"),
			_("Credit"),
			_("Cash")
	);

//----------------------------------------------------------------------------------
//	Payment types
//

$payment_person_types = array (
	PT_MISC => _("Miscellaneous"),
				_("Work Order"),
				_("Customer"),
				_("Supplier"),
				_("Quick Entry")
	);

//----------------------------------------------------------------------------------
//	Manufacturing types
//
$wo_types_array = array (
	WO_ASSEMBLY => _("Assemble"),
	WO_UNASSEMBLY => _("Unassemble"),
	WO_ADVANCED => _("Advanced Manufacture")
	);

$wo_cost_types = array(
	WO_LABOUR => _("Labour Cost"),
	WO_OVERHEAD => _("Overhead Cost"),
);

//----------------------------------------------------------------------------------
//	GL account classes
//
$class_types = array(
	CL_ASSETS => _("Assets"),
	CL_LIABILITIES => _("Liabilities"),
	CL_EQUITY => _("Equity"),
	CL_INCOME => _("Income"),
	CL_COGS => _("Cost of Goods Sold"),
	CL_EXPENSE => _("Expense"),
);

//----------------------------------------------------------------------------------
//	Quick entry types
//
$quick_actions = array(
	'=' => _('Remainder'), // post current base amount to GL account
	'a' => _('Amount'), // post amount to GL account
	'a+' => _('Amount, increase base'), // post amount to GL account and increase base
	'a-' => _('Amount, reduce base'), // post amount to GL account and reduce base
	'%' => _('% amount of base'),	// store acc*amount% to GL account
	'%+' => _('% amount of base, increase base'),	// ditto & increase base amount
	'%-' => _('% amount of base, reduce base'),	// ditto & reduce base amount
	'T' => _('Taxes added'), // post taxes calculated on base amount
	'T+' => _('Taxes added, increase base'), // ditto & increase base amount
	'T-' => _('Taxes added, reduce base'), // ditto & reduce base amount
	't' => _('Taxes included'), // post taxes calculated on base amount
	't+' => _('Taxes included, increase base'), // ditto & increase base amount
	't-' => _('Taxes included, reduce base') // ditto & reduce base amount
);

$quick_entry_types = array(
	QE_DEPOSIT => _("Bank Deposit"),
	QE_PAYMENT => _("Bank Payment"),
	QE_JOURNAL => _("Journal Entry"),
	QE_SUPPINV => _("Supplier Invoice/Credit")
);

//----------------------------------------------------------------------------------
// Types of stock items
$stock_types = array(
	'M' => _("Manufactured"),
	'B' => _("Purchased"),
	'D' => _("Service")
);

//----------------------------------------------------------------------------------

$tag_types = array (
	TAG_ACCOUNT   => _("Account"),
	TAG_DIMENSION => _("Dimension")
);

//----------------------------------------------------------------------------------
// crm contacts categories
$sys_crm_cats = array (
	'cust_branch' => _("Customer branch"),
	'supplier' => _("Supplier"),
	'shipper' => _("Shipper"),
	'company' => _("Company internal")
);
//----------------------------------------------------------------------------------

$pterm_types = array(
	PTT_PRE => _("Prepayment"),
	PTT_CASH => _("Cash"),
	PTT_DAYS => _("After No. of Days"),
	PTT_FOLLOWING => _("Day In Following Month")
);

//----------------------------------------------------------------------------------
// This month array is for use with the last 3 dateformats. 
$tmonths = array("", _("Jan"),_("Feb"),_("Mar"),_("Apr"),_("May"),_("Jun"),_("Jul"),_("Aug"),_("Sep"),_("Oct"),_("Nov"),_("Dec"));

//----------------------------------------------------------------------------------
//14082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
$datasheet_types = array (
        'F' => _("Finished Good"),
        'S' => _("Semi-Finished"),
        'R' => _("Raw Material"),
        'C' => _("Paint & Chemical"),
        'P' => _("Packing Material"),
        'V' => _("Service"),
        'G' => _("General")
);

//----------------------------------------------------------------------------------
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
$datasheet_criteria = array (
        0 => _("NA"),
        1 => _("Fixed"),//Fixed datasheet item
        2 => _("By Size"),//%value * Length * Width * Total Quantity
        3 => _("By Weight"),//%value * Weight per unit item * Total Quantity
        4 => _("By Quantity")//Same as quantity of the parent item
);

//20082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
$finishing_types = array (
        0 => _("NA"),
        1 => _("Edged Boarder"),
        2 => _("No Boarder"),
        3 => _("Thin Boarder"),
        4 => _("Tucked End")
);

$audit_actions_array = array (
        0 => _("NA"),
        1 => _("NEW"),
        2 => _("MODIFY"),
        3 => _("DELETE"),
        4 => _("VOID")
);

$return_reasons_array = array (
        0 => _("NA"),
        1 => _("Return"),
        2 => _("Reject")
);

$pr_types_array = array (
		1=> _("Cash"),
		2=> _("Cheque"),
		3=> _("Bank")
);


$ts_units_array = array (
        0=> _("NA"),
		1=> _("Pieces"),
		2=> _("Kg"),
		3=> _("Sq. Mtr."),
        4=> _("Cm"),
        5=> _("Mtr."),
        6=> _("Hrs"),
        7=> _("Sq. Ft."),
        8=> _("Ft."),
        9=> _("Bundle"),
        10=> _("Carton")
);

$ea_month_array = array(
        1=>_("1-Jan"),
        2=>_("2-Feb"),
        3=>_("3-Mar"),
        4=>_("4-Apr"),
        5=>_("5-may"),
        6=>_("6-Jun"),
        7=>_("7-Jul"),
        8=>_("8-Aug"),
        9=>_("9-Sep"),
        10=>_("10-Oct"),
        11=>_("11-Nov"),
        12=>_("12-Dec")
);

//19022019::Ticket#948: Payroll Implementation
$payout_frequency = array (
        1=> _("Weekly"),
        2=> _("Monthly"),
        3=> _("Quarterly"),
        4=> _("Half Yearly"),
        5=> _("Annually")
);
//19022019::Ticket#948: Payroll Implementation
// $calculation_type = array (
//         CALC_PERCENTAGE=> _("Percentage"),
//         CALC_FLAT=> _("Flat"),
//         CALC_SLAB=> _("Slab")
// );
$calculation_type = array (
        1=> _("Percentage"),
        2=> _("Flat"),
        3=> _("Slab")
);

?>