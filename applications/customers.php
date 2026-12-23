<?php
/**********************************************************************
    Copyright (C) YIS
    YIS::MOdified::1.10.1	Hide “Direct Delivery” - Operation has to come from Sales order
	YIS::MOdified::1.11.1	Hide “Direct Invoice” - Operation has to come from Sales Order->Delivery
	YIS::19062017::Ticket#309-Template to sales order
	26092017::Ticket#428: Split sales delivery into 2 steps - Stuffing + Delivery
	30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
***********************************************************************/
class customers_app extends application
{
	function customers_app()
	{
		$this->application("orders", _($this->help_context = "&Sales"));

		$this->add_module(_("Transactions"));
		$this->add_lapp_function(0, _("Sales &Quotation Entry"),
			"sales/sales_order_entry.php?NewQuotation=Yes", 'SA_SALESQUOTE', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("Sales &Order Entry"),
			"sales/sales_order_entry.php?NewOrder=Yes", 'SA_SALESORDER', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("Direct &Delivery"),
			"sales/sales_order_entry.php?NewDelivery=0", 'SA_SALESDELIVERY', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("Direct &Invoice"),
			"sales/sales_order_entry.php?NewInvoice=0", 'SA_SALESINVOICE', MENU_TRANSACTION);
		
		$this->add_lapp_function(0, "","");
		$this->add_lapp_function(0, _("S&tuffing Plan Against Sales Orders"),
		        "sales/inquiry/sales_orders_sp_view.php?OutstandingOnly=1", 'SA_SALESDELIVERY', MENU_TRANSACTION);
		
		
		$this->add_lapp_function(0, "","");
		$this->add_lapp_function(0, _("&Stuffing Against Sales Orders"),
		        "sales/inquiry/sales_orders_view_for_stuffing.php?type=". ST_STUFFING, 'SA_SALESSTUFFING', MENU_INQUIRY);
		$this->add_lapp_function(0, _("&Delivery Against Stuffing"),
		        "sales/inquiry/sales_orders_view_for_delivery.php?OutstandingOnly=1", 'SA_SALESDELIVERY', MENU_TRANSACTION);
		
		$this->add_lapp_function(0, _("&Delivery Against Sales Orders"),
			"sales/inquiry/sales_orders_view.php?OutstandingOnly=1", 'SA_SALESDELIVERY', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("&Invoice Against Sales Delivery"),
			"sales/inquiry/sales_deliveries_view.php?OutstandingOnly=1", 'SA_SALESINVOICE', MENU_TRANSACTION);//Modified by Rosh

		$this->add_rapp_function(0, _("&Template Order"),
		        "sales/inquiry/sales_orders_view.php?OrderTemplates=Yes", 'SA_SALESORDER', MENU_TRANSACTION);
		
		
// 		$this->add_rapp_function(0, _("&Template Delivery"),
// 			"sales/inquiry/sales_orders_view.php?DeliveryTemplates=Yes", 'SA_SALESDELIVERY', MENU_TRANSACTION);
// 		$this->add_rapp_function(0, _("&Template Invoice"),
// 			"sales/inquiry/sales_orders_view.php?InvoiceTemplates=Yes", 'SA_SALESINVOICE', MENU_TRANSACTION);
// 		$this->add_rapp_function(0, _("&Create and Print Recurrent Invoices"),
// 			"sales/create_recurrent_invoices.php?", 'SA_SALESINVOICE', MENU_TRANSACTION);

//		$this->add_rapp_function(0, _("&Customer Inventory Maintenance"),
//			"sales/customer_inventory_v2.php?", 'SA_SALESINVOICE', MENU_TRANSACTION);

		$this->add_rapp_function(0, "","");
		$this->add_rapp_function(0, _("Customer &Payments"),
			"sales/customer_payments.php?", 'SA_SALESPAYMNT', MENU_TRANSACTION);
		
		//YIS::Added::20062016::1.5	(#44)Handle Draw back charges in invoices
		$this->add_rapp_function(0, _("Drawbac&k Payments"),
		        "sales/drawback_payments.php?", 'SA_SALESPAYMNT', MENU_TRANSACTION);
		
		
		$this->add_rapp_function(0, _("Customer &Credit Notes"),
			"sales/credit_note_entry.php?NewCredit=Yes", 'SA_SALESCREDIT', MENU_TRANSACTION);
		$this->add_rapp_function(0, _("&Allocate Customer Payments or Credit Notes"),
			"sales/allocations/customer_allocation_main.php?", 'SA_SALESALLOC', MENU_TRANSACTION);

		$this->add_module(_("Inquiries and Reports"));
		$this->add_lapp_function(1, _("Sales Quotation I&nquiry"),
			"sales/inquiry/sales_orders_view.php?type=32", 'SA_SALESTRANSVIEW', MENU_INQUIRY);
		$this->add_lapp_function(1, _("Sales Order &Inquiry"),
			"sales/inquiry/sales_orders_view.php?type=30", 'SA_SALESTRANSVIEW', MENU_INQUIRY);
		
		$this->add_lapp_function(1, _("Sales O&rders"),
		        "sales/inquiry/sales_orders.php?type=30", 'SA_PURCHASEFORSALES', MENU_INQUIRY);

		$this->add_lapp_function(1, _("St&uffing Inquiry"),
		        "sales/inquiry/sales_stuffing.php?type=".ST_STUFFING, 'SA_SALESSTUFFING', MENU_INQUIRY);
		
		$this->add_lapp_function(1, _("Customer Transaction &Inquiry"),
			"sales/inquiry/customer_inquiry.php?", 'SA_SALESTRANSVIEW', MENU_INQUIRY);
// 		$this->add_lapp_function(1, _("Customer In&ventory Report"),//Added by Rosh
// 			"sales/inquiry/customer_inventory.php?", 'SA_SALESTRANSVIEW', MENU_INQUIRY);//Added by Rosh
		$this->add_lapp_function(1, "","");
		$this->add_lapp_function(1, _("Customer Allocation &Inquiry"),
			"sales/inquiry/customer_allocation_inquiry.php?", 'SA_SALESALLOC', MENU_INQUIRY);

		$this->add_rapp_function(1, _("Customer and Sales &Reports"),
			"reporting/reports_main.php?Class=0", 'SA_SALESTRANSVIEW', MENU_REPORT);
		$this->add_rapp_function(1, _("E&xport Reports"),
				"reporting/reports_main.php?Class=7", 'SA_SALESTRANSVIEW', MENU_REPORT);
		
		$this->add_module(_("Maintenance"));
		$this->add_lapp_function(2, _("Add and Manage &Customers"),
			"sales/manage/customers.php?", 'SA_CUSTOMER', MENU_ENTRY);
		$this->add_lapp_function(2, _("Customer &Branches"),
			"sales/manage/customer_branches.php?", 'SA_CUSTOMER', MENU_ENTRY);
		$this->add_lapp_function(2, _("Sales &Groups"),
			"sales/manage/sales_groups.php?", 'SA_SALESGROUP', MENU_MAINTENANCE);
		$this->add_lapp_function(2, _("Recurrent &Invoices"),
			"sales/manage/recurrent_invoices.php?", 'SA_SRECURRENT', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _("Sales T&ypes"),
			"sales/manage/sales_types.php?", 'SA_SALESTYPES', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _("Sales &Persons"),
			"sales/manage/sales_people.php?", 'SA_SALESMAN', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _("Sales &Areas"),
			"sales/manage/sales_areas.php?", 'SA_SALESAREA', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _("Credit &Status Setup"),
			"sales/manage/credit_status.php?", 'SA_CRSTATUS', MENU_MAINTENANCE);

		$this->add_extensions();
	}
}


?>