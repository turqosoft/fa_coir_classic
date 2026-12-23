<?php
/**********************************************************************
 YIS::Added::26022017
 30012018::Ticket#553: Ability to modify service order receipts
 19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
 ***********************************************************************/
//---------------------------------------------------------------------------------------------------
//30012018::Ticket#553: Ability to modify service order receipts
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function display_so_grn_summary(&$po, $editable=false, $receipt_no=0)
{
	global $Refs;
    start_table(TABLESTYLE2, "width=90%");
    
    start_row();
	label_cells(_("Supplier"), $po->supplier_name, "class='tableheader2'");
    
    if (!is_company_currency($po->curr_code))
    	label_cells(_("Order Currency"), $po->curr_code, "class='tableheader2'");
    
    label_cells(_("For Service Order"), get_trans_view_str(ST_SERVICEORDER, $po->order_no),
    	"class='tableheader2'");
    
    label_cells(_("Ordered On"), $po->orig_order_date, "class='tableheader2'");
    label_cells(_("Supplier's Reference"), $po->supp_ref, "class='tableheader2'");
    
	end_row();
		
   	start_row();
    if ($editable) 
    {
        	$_POST['ref'] = $po->reference;
        	$_POST['type'] = $po->type;
    	    ref_cells(_("Reference"), 'ref', '', null, "class='tableheader2'");
        if (!isset($_POST['Location']))
        {
            	$_POST['Location'] = $po->Location;
        }
        label_cell(_("Deliver Into Location"), "class='tableheader2'");
        locations_list_cells(null, "Location", $_POST['Location']);
    	    if (!isset($_POST['DefaultReceivedDate']))
    	    {
     	  	$_POST['DefaultReceivedDate'] = new_doc_date();
    	    }
    	    date_cells(_("Date Items Received"), 'DefaultReceivedDate', '', true, 0, 0, 0, "class='tableheader2'");    
        check_cells(_("<b>Return</b>"), 'type', null, false, false);
    } 
    else 
    {
        $_POST['DefaultReceivedDate'] = $po->delivery_date;
    	   label_cells(_("Reference"), $po->reference, "class='tableheader2'");
    	   label_cells(_("Into Location"), get_location_name($po->Location), "class='tableheader2'");
    	   if ($receipt_no > 0) {
    	       date_cells(_("Received On"), 'DefaultReceivedDate', '', true, 0, 0, 0, "class='tableheader2'"); 
    	       check_cells(_("<b>Return</b>"), 'type', null, false, false);
    	   }
    	   else {
    	       label_cells(_("Received On"), $po->delivery_date, "class='tableheader2'");
                label_cells(_("Return"), $po->type == 0 ? "NO" : "YES", "class='tableheader2'");
    	   }
    }
    
    end_row();
    
    if (!$editable)
    
    	label_row(_("Delivery Address"), $po->delivery_address, "class='tableheader2'", "colspan=9");
    
    if ($po->Comments != "")
    	label_row(_("Order Comments"), $po->Comments, "class='tableheader2'", "colspan=9");
    end_table(1);	
}

//23012018::Ticket#562: Save Return Reason & Print Service Order Returns
function display_so_return_summary(&$po, $editable=false)
{
    global $Refs;
    start_table(TABLESTYLE2, "width=90%");
    
    start_row();
    label_cells(_("Supplier"), $po->supplier_name, "class='tableheader2'");
    
    if (!is_company_currency($po->curr_code))
        label_cells(_("Order Currency"), $po->curr_code, "class='tableheader2'");
        
        label_cells(_("For Service Order"), get_trans_view_str(ST_SERVICEORDER, $po->order_no),
                "class='tableheader2'");
        
        label_cells(_("Ordered On"), $po->orig_order_date, "class='tableheader2'");
        end_row();
        
        start_row();
        if ($editable)
        {
            date_cells(_("Returned Date"), 'ReturnDate', '', true, 0, 0, 0, "class='tableheader2'");
            return_types_list_cells(_("Return Reason"), 'return_reason', null);
        }
        
        end_row();
        
        if (!$editable)
            
            label_row(_("Delivery Address"), $po->delivery_address, "class='tableheader2'", "colspan=9");
            
            if ($po->Comments != "")
                label_row(_("Order Comments"), $po->Comments, "class='tableheader2'", "colspan=9");
                end_table(1);
}

//24012018::Ticket#562: Save Return Reason & Print Service Order Returns
function display_so_items_current_returns($order_no, $title) {
    global $return_reasons_array;
    //Get information about the currently selected so detai item
    display_heading($title);
    if ($order_no) {
        $so_grn_returns = get_so_grn_returns($order_no);
        
        div_start('current_issue_table');
        
        start_table(TABLESTYLE, "width=100% colspan=7");
        $th = array(_("#"), _("Delivery"), _("Supplier"), _("Returned Date"), _("Reason"), _("Item"), _("Category"), _("Quantity"), _("Units"), _("Weight(Kg)"), _("Notes"));
        
        table_header($th);
        $k = 0;  //row colour counter
        
        while ($returned_item=db_fetch($so_grn_returns))
        {
            alt_table_row_color($k);            
            label_cell($returned_item["id"]);
            label_cell($returned_item["grn_id"]);
            label_cell(get_supplier_name($returned_item["supplier_id"]));
            label_cell(sql2date($returned_item["return_date"]));
            label_cell($return_reasons_array[$returned_item["reason_code"]]);
            
            label_cell("(". $returned_item['item_code'] . ")". $returned_item['item_description']);
            label_cell($returned_item["category_description"]);
            qty_cell($returned_item["quantity"], "align=right");
            label_cell($returned_item["units"]);
            qty_cell($returned_item["weight"], "align=right");
            label_cell($returned_item["return_notes"]);
            end_row();
            $k++;
        }
        
        end_table();
        div_end();
    }
}
