<?php
/**********************************************************************
    Copyright (C) YIS
    08042016::Modified::Added menu for rep112.php - 2.1	RTGS form after purchase payment
    12062016::Modified::Menu for Member Statement
    26052017::Ticket#280-Export to Excel - Supplier transaction inquiry results
    22092017::Ticket#418: NEW - Landing Summary report
    22092017::Ticket#419: NEW - Issue Summary Report	
    01112017::Ticket#459: Service Order Material Release Report
    05022018::Ticket#572: Stock Master Report
    13032018::Ticket#627: Service order goods receipt report
    13102018::Ticket#869: Handle supplier stock v2
    15102018::Ticket#867: New report - Outstanding payment report for service orders v2
    08042019::Ticket#5-Wages to Bank Report
    30082019::Feature#2::Material Tracking - Material Movement Report
    07092019::Feature#111::Supplier GRN Report
    23102019::Feature#112::Service Order Receipts Excel Report
    14052020::Feature #260 - Phase 3 - . [B12]Supplier Stock report - NEW
***********************************************************************/
$path_to_root="..";
$page_security = 'SA_OPEN';
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/reporting/includes/reports_classes.inc");
$js = "";
if ($use_date_picker)
	$js .= get_js_date_picker();

add_js_file('reports.js');

page(_($help_context = "Reports and Analysis"), false, false, "", $js);

$reports = new BoxReports;

$dim = get_company_pref('use_dimension');

$reports->addReportClass(_('Customer'), RC_CUSTOMER);
$reports->addReport(RC_CUSTOMER, 101, _('Customer &Balances'),
	array(	_('Start Date') => 'DATEBEGIN',
			_('End Date') => 'DATEENDM',
			_('Customer') => 'CUSTOMERS_NO_FILTER',
			_('Show Balance') => 'YES_NO',
			_('Currency Filter') => 'CURRENCY',
			_('Suppress Zeros') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_CUSTOMER, 102, _('&Aged Customer Analysis'),
	array(	_('End Date') => 'DATE',
			_('Customer') => 'CUSTOMERS_NO_FILTER',
			_('Currency Filter') => 'CURRENCY',
			_('Show Also Allocated') => 'YES_NO',
			_('Summary Only') => 'YES_NO',
			_('Suppress Zeros') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_CUSTOMER, 103, _('Customer &Detail Listing'),
	array(	_('Activity Since') => 'DATEBEGIN',
			_('Sales Areas') => 'AREAS',
			_('Sales Folk') => 'SALESMEN',
			_('Activity Greater Than') => 'TEXT',
			_('Activity Less Than') => 'TEXT',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_CUSTOMER, 114, _('Sales &Summary Report'),
	array(	_('Start Date') => 'DATEBEGINTAX',
			_('End Date') => 'DATEENDTAX',
			_('Tax Id Only') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_CUSTOMER, 104, _('&Price Listing'),
	array(	_('Currency Filter') => 'CURRENCY',
			_('Inventory Category') => 'CATEGORIES',
			_('Sales Types') => 'SALESTYPES',
			_('Show Pictures') => 'YES_NO',
			_('Show GP %') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_CUSTOMER, 105, _('&Order Status Listing'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Inventory Category') => 'CATEGORIES',
			_('Stock Location') => 'LOCATIONS',
			_('Back Orders Only') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_CUSTOMER, 106, _('&Salesman Listing'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Summary Only') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_CUSTOMER, 107, _('Print &Invoices'),
	array(	_('From') => 'INVOICE',
			_('To') => 'INVOICE',
			_('Currency Filter') => 'CURRENCY',
			_('email Customers') => 'YES_NO',
			_('Payment Link') => 'PAYMENT_LINK',
			_('Comments') => 'TEXTBOX',
			_('Customer') => 'CUSTOMERS_NO_FILTER',
			_('Orientation') => 'ORIENTATION'
));
$reports->addReport(RC_CUSTOMER, 113, _('Print &Credit Notes'),
	array(	_('From') => 'CREDIT',
			_('To') => 'CREDIT',
			_('Currency Filter') => 'CURRENCY',
			_('email Customers') => 'YES_NO',
			_('Payment Link') => 'PAYMENT_LINK',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));
$reports->addReport(RC_CUSTOMER, 115, _('Print &Packing Slip'),//Comment::YIS::Added::10012015::Added another section to allow printing delivery note as invoice as well.
	array(	_('From') => 'DELIVERY',
			_('To') => 'DELIVERY',
			_('email Customers') => 'YES_NO',
			_('Print as Delivery Note') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));
$reports->addReport(RC_CUSTOMER, 110, _('Print &Deliveries'),//Comment::YIS::Modified::10012015::Modified to allow printing as invoice
	array(	_('From') => 'DELIVERY',
			_('To') => 'DELIVERY',
			_('email Customers') => 'YES_NO',
			//_('Print as Invoice') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));
$reports->addReport(RC_CUSTOMER, 108, _('Print &Statements'),
	array(	_('Customer') => 'CUSTOMERS_NO_FILTER',
			_('Currency Filter') => 'CURRENCY',
			_('Show Also Allocated') => 'YES_NO',
			_('Email Customers') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));
$reports->addReport(RC_CUSTOMER, 109, _('&Print Sales Orders'),
	array(	_('From') => 'ORDERS',
			_('To') => 'ORDERS',
			_('Currency Filter') => 'CURRENCY',
			_('Email Customers') => 'YES_NO',
			//_('Print as Quote') => 'YES_NO',//YIS::Modified::17122014::This is done to meet additional requirement of an INVOICE prior to generation of the actual invoice.
			//_('Print as Invoice') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));

$reports->addReport(RC_CUSTOMER, 111, _('&Print Sales Quotations'),
	array(	_('From') => 'QUOTATIONS',
			_('To') => 'QUOTATIONS',
			_('Currency Filter') => 'CURRENCY',
			_('Email Customers') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));
$reports->addReport(RC_CUSTOMER, 112, _('Print Receipts'),
	array(	_('From') => 'RECEIPT',
			_('To') => 'RECEIPT',
			_('Currency Filter') => 'CURRENCY',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));

/*
 * YIS::25012015::Added for export
 * Export report
 */
$reports->addReportClass(_('Export'), RC_CUSTOMER_EXPORT);

// $reports->addReport(RC_CUSTOMER_EXPORT, 109, _('Sales Order'),//YIS::25012015::Create a new report by copying contents of 109. Print orders as order itself.
// array(	_('Select Sales Order') => 'ORDERS'));//,
//		_('To') => 'ORDERS',
//		_('Currency Filter') => 'CURRENCY',
//		_('Email Customers') => 'YES_NO',
		//_('Print as Quote') => 'YES_NO',//YIS::Modified::17122014::This is done to meet additional requirement of an INVOICE prior to generation of the actual invoice.
//		_('Print as Invoice') => 'YES_NO',
//		_('Comments') => 'TEXTBOX',
//		_('Orientation') => 'ORIENTATION'));


$reports->addReport(RC_CUSTOMER_EXPORT, 109, _('Proforma &Invoice'),
array(	_('Select Sales Order') => 'ORDERS',//,
		_('To') => 'ORDERS'));
//		_('Currency Filter') => 'CURRENCY',
//		_('Email Customers') => 'YES_NO',
		//_('Print as Quote') => 'YES_NO',//YIS::Modified::17122014::This is done to meet additional requirement of an INVOICE prior to generation of the actual invoice.
		//_('Print as Invoice') => 'YES_NO',
//		_('Comments') => 'TEXTBOX',
//		_('Orientation') => 'ORIENTATION'));
		
/*
 * Temporarily commented. Need to build this
 */
// $reports->addReport(RC_CUSTOMER_EXPORT, 2013, _('Sales Contract (Agreement)'),
// array(	_('Select Sales Order') => 'ORDERS'));

$reports->addReport(RC_CUSTOMER_EXPORT, 1101, _('Commercial Invoice'),
array(	_('Select Delivery') => 'DELIVERY'));

// $reports->addReport(RC_CUSTOMER_EXPORT, 110, _('Delivery Note'),
// 	array(	_('Select Delivery Note') => 'DELIVERY'));
		
$reports->addReport(RC_CUSTOMER_EXPORT, 115, _('Packing List/Delivery Note'),
		array(	_('From') => 'DELIVERY',
				_('To') => 'DELIVERY',
				_('email Customers') => 'YES_NO',
				_('Print as Delivery Note') => 'YES_NO'));//,
// 				_('Comments') => 'TEXTBOX',
// 				_('Orientation') => 'ORIENTATION'));
		
/* $reports->addReport(RC_CUSTOMER, 115, _('Print &Packing Slip'),//Comment::YIS::Added::10012015::Added another section to allow printing delivery note as invoice as well.
		array(	_('From') => 'DELIVERY',
				_('To') => 'DELIVERY',
				_('email Customers') => 'YES_NO',
				_('Print as Delivery Note') => 'YES_NO',
				_('Comments') => 'TEXTBOX',
				_('Orientation') => 'ORIENTATION'));
 */

$reports->addReport(RC_CUSTOMER_EXPORT, 107, _('Export Invoice'),
	array(	_('Select Invoice') => 'INVOICE',
			_('To') => 'INVOICE'));//,
		
/*
 * Temporarily commented. Need to build this
 */
// $reports->addReport(RC_CUSTOMER_EXPORT, 2018, _('SDF'),
// 		array(	_('Select Delivery') => 'DELIVERY'));

// $reports->addReport(RC_CUSTOMER_EXPORT, 2019, _('GSP'),
// 		array(	_('Select Delivery') => 'DELIVERY'));

$reports->addReport(RC_CUSTOMER_EXPORT, 2020, _('Certificate of Origin(COG)'),
	array(	_('Select Delivery') => 'DELIVERY'));//,
		
/*
 * Temporarily commented. Need to build this
 */
// $reports->addReport(RC_CUSTOMER_EXPORT, 2021, _('Bill of Exchange'),
// 		array(	_('Select Delivery') => 'DELIVERY'));

// $reports->addReport(RC_CUSTOMER_EXPORT, 2022, _('Bank Covering Letter'),
// 		array(	_('Select Delivery') => 'DELIVERY'));
$reports->addReport(RC_CUSTOMER_EXPORT, 2022, _('Bank Covering Letter'),
		array(	_('Select Invoice') => 'INVOICE',
		_('Orientation') => 'ORIENTATION',
		_('Comments') => 'TEXTBOX'));

/*
 * YIS::Export Reports Ends Here
 */

$reports->addReportClass(_('Supplier'), RC_SUPPLIER);
$reports->addReport(RC_SUPPLIER, 201, _('Supplier &Balances'),
	array(	_('Start Date') => 'DATEBEGIN',
			_('End Date') => 'DATEENDM',
			_('Supplier') => 'SUPPLIERS_NO_FILTER',
			_('Show Balance') => 'YES_NO',
			_('Currency Filter') => 'CURRENCY',
			_('Suppress Zeros') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));

// $reports->addReport(RC_SUPPLIER, 2011, _('&Member Statement'),
// 		array(	_('Start Date') => 'DATEBEGIN',
// 				_('End Date') => 'DATEENDM',
// 				_('Supplier') => 'MEMBERS_NO_FILTER',
// 				_('Show Balance') => 'YES_NO',
// 				_('Currency Filter') => 'CURRENCY',
// 				_('Suppress Zeros') => 'YES_NO',
// 				_('Comments') => 'TEXTBOX',
// 				_('Orientation') => 'ORIENTATION',
// 				_('Destination') => 'DESTINATION'));


$reports->addReport(RC_SUPPLIER, 202, _('&Aged Supplier Analyses'),
	array(	_('End Date') => 'DATE',
			_('Supplier') => 'SUPPLIERS_NO_FILTER',
			_('Currency Filter') => 'CURRENCY',
			_('Show Also Allocated') => 'YES_NO',
			_('Summary Only') => 'YES_NO',
			_('Suppress Zeros') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_SUPPLIER, 203, _('&Payment Report'),
	array(	_('End Date') => 'DATE',
			_('Supplier') => 'SUPPLIERS_NO_FILTER',
			_('Currency Filter') => 'CURRENCY',
			_('Suppress Zeros') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_SUPPLIER, 204, _('Outstanding &GRNs Report'),
	array(	_('Supplier') => 'SUPPLIERS_NO_FILTER',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_SUPPLIER, 205, _('Supplier &Detail Listing'),
	array(	_('Activity Since') => 'DATEBEGIN',
			_('Activity Greater Than') => 'TEXT',
			_('Activity Less Than') => 'TEXT',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_SUPPLIER, 209, _('Print Purchase &Orders'),
	array(	_('From') => 'PO',
			_('To') => 'PO',
			_('Currency Filter') => 'CURRENCY',
			_('Email Customers') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));
$reports->addReport(RC_SUPPLIER, 210, _('Print Remittances'),
	array(	_('From') => 'REMITTANCE',
			_('To') => 'REMITTANCE',
			_('Currency Filter') => 'CURRENCY',
			_('Email Customers') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));

//YIS::Added::08042016::2.1 RTGS form after purchase payment
$reports->addReport(RC_SUPPLIER, 212, _('Print RTGS Form'),
		array(	_('From') => 'REMITTANCE',
				_('To') => 'REMITTANCE',
				_('Currency Filter') => 'CURRENCY',
				_('Email Customers') => 'YES_NO',
				_('Comments') => 'TEXTBOX',
				_('Orientation') => 'ORIENTATION'));



//Comment::YIS::Added::16052014::Purchase delivery Reports
$reports->addReport(RC_SUPPLIER, 211, _('Print Purchase De&livery'),
	array(	_('Start Date') => 'DATEBEGIN',
			_('End Date') => 'DATEENDM',
			_('Supplier') => 'SUPPLIERS_NO_FILTER',
			_('Show Balance') => 'YES_NO',
			_('Currency Filter') => 'CURRENCY',
			_('Suppress Zeros') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));

//26052017::Ticket#280-Export to Excel - Supplier transaction inquiry results
$reports->addReport(RC_SUPPLIER, 2112, _('Print Supplier &Transactions'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Type') => 'SUPP_TRANS',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

//22092017::Ticket#418: NEW - Landing Summary report
$reports->addReport(RC_SUPPLIER, 2112, _('&Landing Detail'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Into Location') => 'LOCATIONS',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

//  07092019::Feature#111::Supplier GRN Report
$reports->addReport(RC_SUPPLIER, 206, _('Purchase Order Detailed &Report'),
    array(	_('Start Date') => 'DATEBEGIN',
        _('End Date') => 'DATEENDM',
        _('Supplier') => 'SUPPLIERS_NO_FILTER',
        _('Into Location') => 'LOCATIONS',
        _('Orientation') => 'ORIENTATION',
        _('Destination') => 'DESTINATION'));

//  07092019::Feature#111::Supplier GRN Report
$reports->addReport(RC_SUPPLIER, 2061, _('GRN Detailed &Report'),
    array(	_('Start Date') => 'DATEBEGIN',
        _('End Date') => 'DATEENDM',
        _('Supplier') => 'SUPPLIERS_NO_FILTER',
        _('Into Location') => 'LOCATIONS',
        _('Orientation') => 'ORIENTATION',
        _('Destination') => 'DESTINATION'));

$reports->addReportClass(_('Inventory'), RC_INVENTORY);
$reports->addReport(RC_INVENTORY,  301, _('Inventory &Valuation Report'),
	array(	_('End Date') => 'DATE',
			_('Inventory Category') => 'CATEGORIES',
			_('Location') => 'LOCATIONS',
			_('Summary Only') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY,  302, _('Inventory &Planning Report'),
	array(	_('Inventory Category') => 'CATEGORIES',
			_('Location') => 'LOCATIONS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY, 303, _('Stock &Check Sheets'),
	array(	_('Inventory Category') => 'CATEGORIES',
			_('Location') => 'LOCATIONS',
			_('Show Pictures') => 'YES_NO',
			_('Inventory Column') => 'YES_NO',
			_('Show Shortage') => 'YES_NO',
			_('Suppress Zeros') => 'YES_NO',
			_('Item Like') => 'TEXT',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
//05022018::Ticket#572: Stock Master Report
$reports->addReport(RC_INVENTORY, 3031, _('Stock &Info Sheets'),
        array(	_('Inventory Category') => 'CATEGORIES',
                _('Show Pictures') => 'YES_NO',
                _('Show Data Sheet') => 'YES_NO',
                _('Item Like') => 'TEXT',
                _('Comments') => 'TEXTBOX',
                _('Orientation') => 'ORIENTATION',
                _('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY, 304, _('Inventory &Sales Report'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Inventory Category') => 'CATEGORIES',
			_('Location') => 'LOCATIONS',
			_('Customer') => 'CUSTOMERS_NO_FILTER',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY, 305, _('&GRN Valuation Report'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY, 306, _('Inventory P&urchasing Report'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Inventory Category') => 'CATEGORIES',
			_('Location') => 'LOCATIONS',
			_('Supplier') => 'SUPPLIERS_NO_FILTER',
			_('Items') => 'ITEMS_P',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY, 307, _('Inventory &Movement Report'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Inventory Category') => 'CATEGORIES',
			_('Location') => 'LOCATIONS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY, 308, _('C&osted Inventory Movement Report'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Inventory Category') => 'CATEGORIES',
			_('Location') => 'LOCATIONS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_INVENTORY, 309,_('Item &Sales Summary Report'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Inventory Category') => 'CATEGORIES',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));

//01112017::Ticket#459: Service Order Material Release Report
$reports->addReport(RC_INVENTORY, 310, _('&Released Service Order Materials'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('To Supplier') => 'SUPPLIERS_NO_FILTER',
                _('From Location') => 'LOCATIONS',
                _('Comments') => 'TEXTBOX'));

//01112017::Ticket#460: Landing against Purchase/Service Order Report
$reports->addReport(RC_INVENTORY, 311, _('&Landing Report'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Into Location') => 'LOCATIONS',
                _('Comments') => 'TEXTBOX'));

//30082019::Feature#2::Material Tracking
$reports->addReport(RC_INVENTORY, 314, _('&Material Movement Detailed Report'),
    array(_('Start Date') => 'DATEBEGIN',
        _('End Date') => 'DATEENDM',
        _('To Supplier') => 'SUPPLIERS_NO_FILTER',
        _('From Location') => 'LOCATIONS',
        _('Comments') => 'TEXTBOX',
        _('Destination') => 'DESTINATION'));


$reports->addReportClass(_('Manufacturing'), RC_MANUFACTURE);
$reports->addReport(RC_MANUFACTURE, 401, _('&Bill of Material Listing'),
	array(	_('From product') => 'ITEMS',
			_('To product') => 'ITEMS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_MANUFACTURE, 409, _('Print &Work Orders'),
	array(	_('From') => 'WORKORDER',
			_('To') => 'WORKORDER',
			_('Email Locations') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION'));

//22092017::Ticket#419: NEW - Issue Summary Report
$reports->addReport(RC_MANUFACTURE, 4092, _('&Issue Details'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('To Supplier') => 'SUPPLIERS_NO_FILTER',
                _('From Location') => 'LOCATIONS',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));
//31012018::Ticket#567: Additional fields in Issue Report
$reports->addReport(RC_MANUFACTURE, 4094, _('&Delivery Details'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('To Supplier') => 'SUPPLIERS_NO_FILTER',
                _('From Location') => 'LOCATIONS',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));
//13032018::Ticket#627: Service order goods receipt report
$reports->addReport(RC_MANUFACTURE, 4095, _('&Receipt Details'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('From Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Into Location') => 'LOCATIONS',
                _('Inventory Category') => 'CATEGORIES',
                _('Show Advance Paid') => 'YES_NO',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

//20122017::Ticket#506: New report with cumulative service order details
$reports->addReport(RC_MANUFACTURE, 4093, _('Service Order &Listing'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('To Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

//13102018::Ticket#869: Handle supplier stock v2
$reports->addReport(RC_MANUFACTURE, 4096, _('Supplier S&tock'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

//14052020::Feature #260 - Phase 3 - . [B12]Supplier Stock report - NEW
$reports->addReport(RC_MANUFACTURE, 40961, _('Supplier St&ock Items'),
    array(	_('Start Date') => 'DATEBEGIN',
        _('End Date') => 'DATEENDM',
        _('Supplier') => 'SUPPLIERS_NO_FILTER',
        _('Inventory Category') => 'CATEGORIES',
        _('Comments') => 'TEXTBOX',
        _('Destination') => 'DESTINATION'));


//15102018::Ticket#867: New report - Outstanding payment report for service orders v2
$reports->addReport(RC_MANUFACTURE, 4097, _('Service Order &Payments'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

//31102018::Ticket#956: Consolidated settlement report - v2
$reports->addReport(RC_MANUFACTURE, 4098, _('Service Order Set&tlement'),
        array(	_('Start Date') => 'DATEBEGIN',
                _('End Date') => 'DATEENDM',
                _('Supplier') => 'SUPPLIERS_NO_FILTER',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

//23102019::Feature#112::Service Order Receipts Excel Report
$reports->addReport(RC_MANUFACTURE, 4114, _('Ser&vice Order Receipt'),
    array(	_('Start Date') => 'DATEBEGIN',
        _('End Date') => 'DATEENDM',
        _('From Supplier') => 'SUPPLIERS_NO_FILTER',
        _('Into Location') => 'LOCATIONS',
        _('Show Advance Paid') => 'YES_NO',
        _('Comments') => 'TEXTBOX',
        _('Destination') => 'DESTINATION'));

$reports->addReportClass(_('Dimensions'), RC_DIMENSIONS);
if ($dim > 0)
{
	$reports->addReport(RC_DIMENSIONS, 501, _('Dimension &Summary'),
	array(	_('From Dimension') => 'DIMENSION',
			_('To Dimension') => 'DIMENSION',
			_('Show Balance') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	//$reports->addReport(_('Dimensions'),502, _('Dimension Details'),
	//array(	_('Dimension'),'DIMENSIONS'),
	//		_('Comments'),'TEXTBOX')));
}
$reports->addReportClass(_('Banking'), RC_BANKING);
	$reports->addReport(RC_BANKING,  601, _('Bank &Statement'),
	array(	_('Bank Accounts') => 'BANK_ACCOUNTS',
			_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Zero values') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));

$reports->addReportClass(_('General Ledger'), RC_GL);
$reports->addReport(RC_GL, 701, _('Chart of &Accounts'),
	array(	_('Show Balances') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_GL, 702, _('List of &Journal Entries'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Type') => 'SYS_TYPES',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
//$reports->addReport(RC_GL, 703, _('GL Account Group Summary'),
//	array(	_('Comments'),'TEXTBOX')));

$reports->addReportClass(_('Statutory Reports'), RC_STATUTORY);
$reports->addReport(RC_STATUTORY, 7011, _('GSTR 1'),
        array(	_('Start Date') => 'DATEBEGINM',
                _('End Date') => 'DATEENDM',
                _('Comments') => 'TEXTBOX',
                _('Orientation') => 'ORIENTATION',
                _('Destination') => 'DESTINATION'));
$reports->addReport(RC_STATUTORY, 70111, _('GSTR 1A'),
        array(	_('Start Date') => 'DATEBEGINM',
                _('End Date') => 'DATEENDM',
                _('Comments') => 'TEXTBOX',
                _('Orientation') => 'ORIENTATION',
                _('Destination') => 'DESTINATION'));
$reports->addReport(RC_STATUTORY, 7012, _('GSTR 2'),
        array(	_('Start Date') => 'DATEBEGINM',
                _('End Date') => 'DATEENDM',
                _('Comments') => 'TEXTBOX',
                _('Orientation') => 'ORIENTATION',
                _('Destination') => 'DESTINATION'));
$reports->addReport(RC_STATUTORY, 70121, _('GSTR 2A'),
        array(	_('Start Date') => 'DATEBEGINM',
                _('End Date') => 'DATEENDM',
                _('Comments') => 'TEXTBOX',
                _('Orientation') => 'ORIENTATION',
                _('Destination') => 'DESTINATION'));
$reports->addReport(RC_STATUTORY, 7013, _('GSTR 3'),
        array(	_('Start Date') => 'DATEBEGINM',
                _('End Date') => 'DATEENDM',
                _('Comments') => 'TEXTBOX',
                _('Orientation') => 'ORIENTATION',
                _('Destination') => 'DESTINATION'));
$reports->addReport(RC_STATUTORY, 70131, _('GSTR 3B'),
        array(	_('Start Date') => 'DATEBEGINM',
                _('End Date') => 'DATEENDM',
                _('Comments') => 'TEXTBOX',
                _('Orientation') => 'ORIENTATION',
                _('Destination') => 'DESTINATION'));


if ($dim == 2)
{
	$reports->addReport(RC_GL, 704, _('GL Account &Transactions'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('From Account') => 'GL_ACCOUNTS',
			_('To Account') => 'GL_ACCOUNTS',
			_('Dimension')." 1" =>  'DIMENSIONS1',
			_('Dimension')." 2" =>  'DIMENSIONS2',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 705, _('Annual &Expense Breakdown'),
	array(	_('Year') => 'TRANS_YEARS',
			_('Dimension')." 1" =>  'DIMENSIONS1',
			_('Dimension')." 2" =>  'DIMENSIONS2',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 706, _('&Balance Sheet'),
	array(	_('Start Date') => 'DATEBEGIN',
			_('End Date') => 'DATEENDM',
			_('Dimension')." 1" => 'DIMENSIONS1',
			_('Dimension')." 2" => 'DIMENSIONS2',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Decimal values') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 707, _('&Profit and Loss Statement'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Compare to') => 'COMPARE',
			_('Dimension')." 1" =>  'DIMENSIONS1',
			_('Dimension')." 2" =>  'DIMENSIONS2',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Decimal values') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 708, _('Trial &Balance'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Zero values') => 'YES_NO',
			_('Only balances') => 'YES_NO',
			_('Dimension')." 1" =>  'DIMENSIONS1',
			_('Dimension')." 2" =>  'DIMENSIONS2',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
}
else if ($dim == 1)
{
	$reports->addReport(RC_GL, 704, _('GL Account &Transactions'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('From Account') => 'GL_ACCOUNTS',
			_('To Account') => 'GL_ACCOUNTS',
			_('Dimension') =>  'DIMENSIONS1',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 705, _('Annual &Expense Breakdown'),
	array(	_('Year') => 'TRANS_YEARS',
			_('Dimension') =>  'DIMENSIONS1',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 706, _('&Balance Sheet'),
	array(	_('Start Date') => 'DATEBEGIN',
			_('End Date') => 'DATEENDM',
			_('Dimension') => 'DIMENSIONS1',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Decimal values') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 707, _('&Profit and Loss Statement'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Compare to') => 'COMPARE',
			_('Dimension') => 'DIMENSIONS1',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Decimal values') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 708, _('Trial &Balance'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Zero values') => 'YES_NO',
			_('Only balances') => 'YES_NO',
			_('Dimension') => 'DIMENSIONS1',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
}
else
{
	$reports->addReport(RC_GL, 704, _('GL Account &Transactions'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('From Account') => 'GL_ACCOUNTS',
			_('To Account') => 'GL_ACCOUNTS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 705, _('Annual &Expense Breakdown'),
	array(	_('Year') => 'TRANS_YEARS',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 706, _('&Balance Sheet'),
	array(	_('Start Date') => 'DATEBEGIN',
			_('End Date') => 'DATEENDM',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Decimal values') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 707, _('&Profit and Loss Statement'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Compare to') => 'COMPARE',
			_('Account Tags') =>  'ACCOUNTTAGS',
			_('Decimal values') => 'YES_NO',
			_('Graphics') => 'GRAPHIC',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
	$reports->addReport(RC_GL, 708, _('Trial &Balance'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Zero values') => 'YES_NO',
			_('Only balances') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
}
$reports->addReport(RC_GL, 709, _('Ta&x Report'),
	array(	_('Start Date') => 'DATEBEGINTAX',
			_('End Date') => 'DATEENDTAX',
			_('Summary Only') => 'YES_NO',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));
$reports->addReport(RC_GL, 710, _('Audit Trail'),
	array(	_('Start Date') => 'DATEBEGINM',
			_('End Date') => 'DATEENDM',
			_('Type') => 'SYS_TYPES_ALL',
			_('User') => 'USERS',
			_('Comments') => 'TEXTBOX',
			_('Orientation') => 'ORIENTATION',
			_('Destination') => 'DESTINATION'));

$reports->addReportClass(_('HRM'), RC_HRM);
$reports->addReport(RC_HRM, 800, _('&Salary Register'),
		array(	_('From Date') => 'DATEBEGIN',
				_('To Date') => 'DATEENDM',
				_('Employee') => 'EMPLOYEE_NO_FILTER',
				_('Comments') => 'TEXTBOX',
				_('Destination') => 'DESTINATION'));

//08042019::Ticket#5-Wages to Bank Report
$reports->addReport(RC_HRM, 803, _('&Salary Payment Register'),
        array(	_('Salary Date') => 'DATEENDM',
                _('Employee') => 'EMPLOYEE_NO_FILTER',
                _('Comments') => 'TEXTBOX',
                _('Destination') => 'DESTINATION'));

add_custom_reports($reports);

echo $reports->getDisplay();

end_page();
?>
