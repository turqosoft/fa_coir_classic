<?php
/**********************************************************************
    Copyright (C) YIS
    27102017::Ticket#456: Consolidate Inventory specific actions into inventory module
    02112017::Ticket#461: Inquiry for Landings & Release
    21122017::Ticket#508: Ability to print inventory location transfer as outpass
    18042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
    03052018::Ticket#688: SO Delivery Inquiry and Report to classify Delivery and Returns
    12082019::Feature#99:V3 Enhancement - Material Tracking
***********************************************************************/
class inventory_app extends application
{
	function inventory_app()
	{
		$this->application("stock", _($this->help_context = "&Inventory"));

		$this->add_module(_("Transactions"));
		$this->add_lapp_function(0, _("Inventory Location &Transfers"),
			"inventory/transfers.php?NewTransfer=1", 'SA_LOCATIONTRANSFER', MENU_TRANSACTION);
		$this->add_lapp_function(0, _("Inventory &Adjustments"),
			"inventory/adjustments.php?NewAdjustment=1", 'SA_INVENTORYADJUSTMENT', MENU_TRANSACTION);
		
		$this->add_lapp_function(0, _("Material M&ovements"),
		    "inventory/issued_material.php?NewTracking=1", 'SA_INVENTORYADJUSTMENT', MENU_TRANSACTION);
		
		$this->add_rapp_function(0, _("&Landing Against Purchase Order"),
		        "purchasing/inquiry/po_landing_search.php?", 'SA_LANDING_PO', MENU_TRANSACTION);
		$this->add_rapp_function(0, _("Release S&ervice Order Materials"),
		        "inventory/inquiry/so_issue_material_list.php", 'SA_RELEASE_SO', MENU_TRANSACTION);
		$this->add_rapp_function(0, _("Ret&urn Service Order Materials"),
		        "inventory/inquiry/so_release_material_detail_list.php", 'SA_RELEASE_SO', MENU_TRANSACTION);
		$this->add_rapp_function(0, _("Landing Against &Service Order"),
		        "manufacturing/inquiry/so_landing_search.php?", 'SA_LANDING_SO', MENU_TRANSACTION);
		
		

		$this->add_module(_("Inquiries and Reports"));
		$this->add_lapp_function(1, _("Inventory Item &Movements"),
			"inventory/inquiry/stock_movements.php?", 'SA_ITEMSTRANSVIEW', MENU_INQUIRY);
		$this->add_lapp_function(1, _("Inventory Location &Transfers"),
		        "inventory/inquiry/location_transfers.php?", 'SA_ITEMSTRANSVIEW', MENU_INQUIRY);
		
		// 		12082019::Feature#2::Material Tracking
		$this->add_lapp_function(1, _("Inventory &Issued Material"),
		    "inventory/inquiry/material_movements.php?", 'SA_ITEMSTRANSVIEW', MENU_INQUIRY);
		// 		12082019::Feature#2::Material Tracking
		$this->add_lapp_function(1, _("Inventory &Returned Material"),
		    "inventory/inquiry/return_material_movements.php?", 'SA_ITEMSTRANSVIEW', MENU_INQUIRY);
		
		$this->add_lapp_function(1, _("Inventory Item &Status"),
			"inventory/inquiry/stock_status.php?", 'SA_ITEMSSTATVIEW', MENU_INQUIRY);
		$this->add_lapp_function(1, _("&Landings"),
		        "inventory/inquiry/landings.php?", 'SA_LANDINGANALYTIC', MENU_INQUIRY);
		$this->add_lapp_function(1, _("&Deliveries and Returns"),
		        "inventory/inquiry/deliveries.php?", 'SA_LANDINGANALYTIC', MENU_INQUIRY);
		
		
		$this->add_rapp_function(1, _("Inventory &Reports"),
			"reporting/reports_main.php?Class=2", 'SA_ITEMSTRANSVIEW', MENU_REPORT);
		

		$this->add_module(_("Maintenance"));
		$this->add_lapp_function(2, _("&Items"),
			"inventory/manage/items.php?", 'SA_ITEM', MENU_ENTRY);
		$this->add_lapp_function(2, _("&Foreign Item Codes"),
			"inventory/manage/item_codes.php?", 'SA_FORITEMCODE', MENU_MAINTENANCE);
		$this->add_lapp_function(2, _("Sales &Kits"),
			"inventory/manage/sales_kits.php?", 'SA_SALESKIT', MENU_MAINTENANCE);
		$this->add_lapp_function(2, _("Item &Categories"),
			"inventory/manage/item_categories.php?", 'SA_ITEMCATEGORY', MENU_MAINTENANCE);
		$this->add_lapp_function(2, _("Inventory &Locations"),
			"inventory/manage/locations.php?", 'SA_INVENTORYLOCATION', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _("Inventory &Movement Types"),
			"inventory/manage/movement_types.php?", 'SA_INVENTORYMOVETYPE', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _("&Units of Measure"),
			"inventory/manage/item_units.php?", 'SA_UOM', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _("&Reorder Levels"),
			"inventory/reorder_level.php?", 'SA_REORDER', MENU_MAINTENANCE);

		$this->add_module(_("Pricing and Costs"));
		$this->add_lapp_function(3, _("Sales &Pricing"),
			"inventory/prices.php?", 'SA_SALESPRICE', MENU_MAINTENANCE);
		$this->add_lapp_function(3, _("Purchasing &Pricing"),
			"inventory/purchasing_data.php?", 'SA_PURCHASEPRICING', MENU_MAINTENANCE);
		$this->add_rapp_function(3, _("Standard &Costs"),
			"inventory/cost_update.php?", 'SA_STANDARDCOST', MENU_MAINTENANCE);

		$this->add_extensions();
	}
}


?>