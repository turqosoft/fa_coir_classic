<?php
/**********************************************************************
    29052017::Ticket#284-Create purchase invoice against service order receive
    01092017::Modified - Ticket#393: Multi Step GRN for Service Order - Link to so landing search
    21092017::Ticket#416: Service Order Issue Inquiry
    22092017::Ticket#420: New - Inquiry Service Order Receipts
    25012018::Ticket#562: Save Return Reason & Print Service Order Returns
    25052018::Ticket#737: Packing management
    25092018::Ticket#869: Handle supplier stock v2
    16092019::Feature#101::v3 Enhancement - Packing & Stuffing
***********************************************************************/
class manufacturing_app extends application
{
	function manufacturing_app()
	{
		$this->application("manuf", _($this->help_context = "&Manufacturing"));

		$this->add_module(_("Transactions"));
		$this->add_lapp_function(0, _("Work &Order Entry"),
			"manufacturing/work_order_entry.php?", 'SA_WORKORDERENTRY', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("&Outstanding Work Orders"),
			"manufacturing/search_work_orders.php?outstanding_only=1", 'SA_MANUFTRANSVIEW', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("&Service Order Entry"),
		        "manufacturing/service_order_entry.php?NewOrder=Yes", 'SA_WORKORDERENTRY', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("O&utstanding Service Orders"),
		        "manufacturing/inquiry/so_search.php?", 'SA_MANUFTRANSVIEW', MENU_TRANSACTION);
		
		//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
		$this->add_lapp_function(0, _("S&tuffing Order Entry"),
		    "manufacturing/inquiry/sales_orders_view.php?type=30", 'SA_MANUFTRANSVIEW', MENU_TRANSACTION);
		//24102019::Feature#101::v3 Enhancement - Packing & Stuffing
		$this->add_lapp_function(0, _("O&utstanding Stuffing Orders"),
		    "manufacturing/inquiry/sto_search.php?", 'SA_MANUFTRANSVIEW', MENU_TRANSACTION);

		$this->add_rapp_function(0, _("&Packing Order Entry"),
		        "manufacturing/inquiry/orders_for_packing.php", 'SA_PACKORDERENTRY', MENU_TRANSACTION);
		$this->add_rapp_function(0, _("Outstanding Pac&king Orders"),
		        "manufacturing/inquiry/packorder_search.php?", 'SA_MANUFTRANSVIEW', MENU_TRANSACTION);
		
		$this->add_rapp_function(0, _("Service &Invoices"),
		        "manufacturing/service_invoice.php?New=Yes", 'SA_MANUFTRANSVIEW', MENU_TRANSACTION);
		
		//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
		$this->add_rapp_function(0, _("S&tuffing Order Invoice"),
		    "manufacturing/stuffing_order_invoice.php?type=" . ST_SALESORDER_STUFFING, 'SA_MANUFTRANSVIEW', MENU_TRANSACTION);
		
		
		$this->add_module(_("Inquiries and Reports"));
		$this->add_lapp_function(1, _("Costed Bill Of Material Inquiry"),
			"manufacturing/inquiry/bom_cost_inquiry.php?", 'SA_WORKORDERCOST', MENU_INQUIRY);
		
		//25092018::Ticket#869: Handle supplier stock v2 - Supplier material inquiry
		$this->add_lapp_function(1, _("Supplier Material Inquiry"),
		        "manufacturing/inquiry/supplier_material_inquiry.php?", 'SA_WORKORDERCOST', MENU_INQUIRY);
		
		$this->add_lapp_function(1, _("Inventory Item Where Used &Inquiry"),
			"manufacturing/inquiry/where_used_inquiry.php?", 'SA_WORKORDERANALYTIC', MENU_INQUIRY);
		$this->add_lapp_function(1, _("Work Order &Inquiry"),
			"manufacturing/search_work_orders.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);
		$this->add_lapp_function(1, _("Service Order I&nquiry"),
		        "manufacturing/inquiry/so_search_completed.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);

		$this->add_lapp_function(1, _("Service Order I&ssues"),
		        "manufacturing/inquiry/so_issues.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);

		$this->add_lapp_function(1, _("Service Order R&eceipts"),
		        "manufacturing/inquiry/so_receipts.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);
		
		$this->add_lapp_function(1, _("Service Order Re&turns"),
		        "manufacturing/inquiry/so_returns.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);
		
		$this->add_lapp_function(1, _("Service Order Settle&ments"),
		    "manufacturing/inquiry/so_settlements.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);
		
		
		$this->add_lapp_function(1, _("&Packing Order Inquiry"),
		        "manufacturing/inquiry/search_packing_orders.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);
		
		//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
		$this->add_lapp_function(1, _("&Stuffing Order Inquiry"),
		    "manufacturing/inquiry/stuffing_order_search.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);
		//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
		$this->add_lapp_function(1, _("&Issued Stuffing Order Inquiry"),
		    "manufacturing/inquiry/issued_stuffing_order_search.php?", 'SA_MANUFTRANSVIEW', MENU_INQUIRY);
		
		
		$this->add_rapp_function(1, _("Manufacturing &Reports"),
			"reporting/reports_main.php?Class=3", 'SA_MANUFTRANSVIEW', MENU_REPORT);

		$this->add_module(_("Maintenance"));
		$this->add_lapp_function(2, _("&Bills Of Material"),
			"manufacturing/manage/bom_edit.php?", 'SA_BOM', MENU_ENTRY);
		$this->add_lapp_function(2, _("&Work Centres"),
			"manufacturing/manage/work_centres.php?", 'SA_WORKCENTRES', MENU_MAINTENANCE);

		$this->add_extensions();
	}
}


?>