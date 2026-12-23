<?php
/**********************************************************************
 YIS::Added::28022017
 29052017::Issue Items not showing up in view issue
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
 21092017::Ticket#416: Service Order Issue Inquiry
 11102017::Ticket#442: Show consolidated view of issued items in Service Order issue
 19102017::Ticket#444: Multi Step Service Order Item Issue
 25102017::Ticket#451: Show service order material issue delivery in View service order
 02112017::Ticket#461: Inquiry for Landings & Release
 19122017::Ticket#504: Restructure Issue items to service order screen
 20122017::Ticket#504: Restructure Issue Items to service order screen
 09012018::Ticket#548: Show issue# & delivery reference in Deliveries table of Quick view of service order
 10012018::Ticket#505: Modify Quick view of Service Order
 29012018::Ticket#565: Service Order Issue PDF not adding wastage to issued quantity
 30012018::Ticket#559: Ability to modify service order Deliveries
 13042018::Ticket#664: Deliver items against service order issue not considering wastage for delivery listing
 18042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
 25092018::Ticket#869: Handle supplier stock v2 - Material transfer inquiry
 11012019::Ticket#995: Do not show closed service orders in the Release Service Order Material List
 01022020::Bug #185-Service order issue not showing up in settlement report due to removal of an item from service order after issuing items to supplier.
 24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements
 ***********************************************************************/
//--------------------------------------------------------------------------------------
//19122017::Ticket#504: Restructure Issue items to service order screen
function add_service_order_issue_material_list_new($soid, $ref, $supplier_id, $location, $workcentre, $date_, $memo_)
{
    $args = func_get_args();
    $args = (object)array_combine(array('soid', 'ref', 'issue_type', 'so_detail_item', 'supplier_id', 'location',
            'workcentre', 'date_', 'memo_'), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_SOISSUE);
    
    $details = get_service_order_details($soid);
    
    if (db_num_rows($details) == 0)
    {
        echo _("The order number sent is not valid.");
        cancel_transaction();
        exit;
    }
    
    if (service_order_is_closed($soid))
    {
        display_error("UNEXPECTED : Issuing items for a closed Service Order");
        cancel_transaction();
        exit;
    }
    
    // insert the actual issue
    $sql = "INSERT INTO ".TB_PREF."so_issues (order_no, reference, issue_date, loc_code, supplier_id, workcentre_id, created_by, created_at)
		VALUES (".db_escape($soid).", ".db_escape($ref).", '" .
		date2sql($date_) . "', ".db_escape($location).", ".db_escape($supplier_id) .", ".db_escape($workcentre). "," . $_SESSION["wa_current_user"]->user . "," . "now())";
		
		error_log(sprintf(_("!!!!!!!!!!!!!!YIS::service_order_issues_db.inc::add_service_order_issue_material_list_new()::Inserting SQL#***:: %s "), $sql));
		db_query($sql,"The service order issue could not be added");
		
    $number = db_insert_id();
		
    return $number;
}


function add_service_order_issue_material_list_items_new($issue_no, $so_detail_item, $stock_id, 
        $quantity, $wastage, $unit_weight, $unit_weight_wastage, $cost)
{
    $sql = "INSERT INTO ".TB_PREF."so_issue_items (issue_no, so_detail_item, stock_id, qty_issued, wastage, unit_weight_issued, 
        weight_wastage, issue_cost)
			VALUES (".db_escape($issue_no).", ".db_escape($so_detail_item).", ".db_escape($stock_id).", "
			        .db_escape($quantity).", ".db_escape($wastage).", ".db_escape($unit_weight).", "
			        .db_escape($unit_weight_wastage).", ".db_escape($cost).")";
    error_log(sprintf(_("!!!!!!!!!!!!!!YIS::service_order_issues_db.inc::add_service_order_issue_material_list_items_new()::SQL#***:: %s "), $sql));
    db_query($sql,"A service order issue item could not be added");
}

//22012018::Ticket#558: Ability to modify service order issues
function update_service_order_issue_material_list_items($issue_no, $so_detail_item, $stock_id, $quantity, $wastage, $unit_weight, $unit_weight_wastage, $cost)
{
    $sql = "UPDATE ".TB_PREF."so_issue_items SET qty_issued = " .db_escape($quantity) . ", wastage = ".db_escape($wastage)
    . ", unit_weight_issued = ". db_escape($unit_weight). ", weight_wastage = ".db_escape($unit_weight_wastage)
    . ", issue_cost = ".db_escape($cost) . " WHERE issue_no = " . db_escape($issue_no) . " AND so_detail_item = " . db_escape($so_detail_item)
    . " AND stock_id = " . db_escape($stock_id); 
    error_log(sprintf(_("!!!!!!!!!!!!!!YIS::service_order_issues_db.inc::update_service_order_issue_material_list_items()::SQL#***:: %s "), $sql));
    db_query($sql,"A service order issue item could not be updated");
}

//19102017::Ticket#444: Multi Step Service Order Item Issue
function add_service_order_issue_material_list($soid, $ref, $to_service_order, $so_detail_item, $supplier_id, $items, $location, $workcentre, $date_, $memo_)
{
    global $Refs;
    begin_transaction();
    $args = func_get_args();
    $args = (object)array_combine(array('soid', 'ref', 'to_service_order', 'so_detail_item', 'supplier_id', 'items', 'location',
            'workcentre', 'date_', 'memo_'), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_SOISSUE);
    
    //$details = get_work_order($soid);//
    $details = get_service_order_details($soid);
    
    if (db_num_rows($details) == 0)
    {
        echo _("The order number sent is not valid.");
        cancel_transaction();
        exit;
    }
    
    if (service_order_is_closed($soid))
    {
        display_error("UNEXPECTED : Issuing items for a closed Service Order");
        cancel_transaction();
        exit;
    }
    
    // insert the actual issue
    $sql = "INSERT INTO ".TB_PREF."so_issues (order_no, reference, issue_date, loc_code, so_detail_item, supplier_id, workcentre_id, created_by, created_at)
		VALUES (".db_escape($soid).", ".db_escape($ref).", '" .
		date2sql($date_) . "', ".db_escape($location).", ".db_escape($so_detail_item) .", ".db_escape($supplier_id) .", ".db_escape($workcentre). "," . $_SESSION["wa_current_user"]->user . "," . "now())";
		
		error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_issue()::Inserting SQL#***:: %s "), $sql));
		db_query($sql,"The service order issue could not be added");
		
		$number = db_insert_id();
		
		$issue_total = $total_cost = 0;
		
		//Now insert the issue details
		foreach ($items as $item)
		{
		    if ($to_service_order)//Returning items to service order
		    {
		        $item->quantity = -$item->quantity;
		        $item->unit_weight= -$item->unit_weight;
		    }
		    
// 		    //Chaitanya: Stamp the standard_cost
// 		    $standard_cost = get_standard_cost($item->stock_id);
// 		    // insert a -ve stock move for each item
// 		    add_stock_move(ST_SOISSUE, $item->stock_id, $number,
// 		            $location, $date_, $memo_, -$item->quantity, $standard_cost);
		    
		    $sql = "INSERT INTO ".TB_PREF."so_issue_items (issue_no, stock_id, qty_issued, wastage, unit_weight_issued)
			VALUES (".db_escape($number).", ".db_escape($item->stock_id).", ".db_escape($item->quantity).", ".db_escape($item->wastage).", ".db_escape($item->unit_weight).")";
		    //error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_issue()::SQL#***:: %s "), $sql));
		    db_query($sql,"A service order issue item could not be added");
		}
		
		if ($memo_)
		    add_comments(ST_SOISSUE, $number, $date_, $memo_);
		    
		    $Refs->save(ST_SOISSUE, $number, $ref);
		    add_audit_trail(ST_SOISSUE, $number, $date_);
		    $args->trans_no = $number;
		    hook_db_postwrite($args, ST_SOISSUE);
		    commit_transaction();
		    
		    return $number;
}

//20102017::Ticket#444: Multi Step Service Order Item Issue
// function add_service_order_delivery($service_order, $issue_detail_no, $stock_id, $from_location, $qty_delivered, $weight_delivered, $date_delivered)
// {
//     begin_transaction();
    
//     $sql = "INSERT INTO ".TB_PREF."so_issue_items_delivery (issue_detail_no, qty_delivered, weight_delivered, date_delivered, loc_code)
// 			VALUES (".db_escape($issue_detail_no).", ".db_escape($qty_delivered).", ".db_escape($weight_delivered).", '".date2sql($date_delivered)."', ".db_escape($from_location) . ")";
//     error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery()::SQL#***:: %s "), $sql));
//     db_query($sql,"A service order issue delivery for item could not be added");
    
//     $number = db_insert_id();
    
//     $standard_cost = get_standard_cost($stock_id);
//     // insert a -ve stock move for each item
//     add_stock_move(ST_SOISSUE, $stock_id, $number, $from_location, $date_delivered, 'Delivery for Service Order#' . $service_order, -$qty_delivered, 
//             $standard_cost, 0, 1, 0, 0, '', $weight_delivered);
    
//     $sql = "UPDATE ".TB_PREF."so_issue_items SET qty_delivered = qty_delivered + " . db_escape($qty_delivered). ", unit_weight_delivered = unit_weight_delivered + " . db_escape($weight_delivered);
//     $sql .= " WHERE issue_detail_no = " . db_escape($issue_detail_no);
//     error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery()::SQL#***:: %s "), $sql));
//     db_query($sql,"Service order issue item could not be incremented");
    
//     commit_transaction();
    
// }

//02112017::Ticket#461:Inquiry for Landings & Release
function add_service_order_delivery($service_order, $order_type, $location, $date_delivered, $memo)
{
    //Insert the delivery
    $sql = "INSERT INTO ".TB_PREF."issue_items_delivery (order_no, order_type, loc_code, date_delivered, memo, delivered_by)
			VALUES (".db_escape($service_order).", ".db_escape($order_type).", ".db_escape($location).", '".date2sql($date_delivered)."', ".db_escape($memo) .", ".$_SESSION["wa_current_user"]->user. ")";
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery()::SQL#***:: %s "), $sql));
    db_query($sql,"A service order issue delivery header could not be added");
    
    $number = db_insert_id();
    return $number;
}

//18042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
function add_service_order_delivery_return($service_order, $order_type, $location, $date_returned, $memo)
{
    //Insert the delivery
    $sql = "INSERT INTO ".TB_PREF."issue_items_delivery (order_no, order_type, loc_code, date_delivered, memo, delivery_type, delivered_by)
			VALUES (".db_escape($service_order).", ".db_escape($order_type).", ".db_escape($location).", '".date2sql($date_returned)."', ".db_escape($memo) .", " . RET_RETURN . "," .$_SESSION["wa_current_user"]->user. ")";
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery_return()::SQL#***:: %s "), $sql));
    db_query($sql,"A service order issue delivery return header could not be added");
    
    $number = db_insert_id();
    return $number;
}

//31012018::Ticket#559: Ability to modify service order Deliveries
function update_service_order_delivery($delivery_no, $location, $date_delivered, $memo)
{
    error_log("service_order_issues_db.inc::update_service_order_delivery():: 1.1");
    $sql = "UPDATE ".TB_PREF."issue_items_delivery SET loc_code = ".db_escape($location)
    .",date_delivered = '". date2sql($date_delivered) ."', memo = ".db_escape($memo) .", delivered_by = " .$_SESSION["wa_current_user"]->user;
    $sql .= " WHERE id = ".db_escape($delivery_no);
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::update_service_order_delivery()::SQL#***:: %s "), $sql));
    db_query($sql,"A service order issue delivery header could not be updated for delivery#" . $delivery_no);
    error_log("service_order_issues_db.inc::update_service_order_delivery():: 1.2");
}

//20102017::Ticket#444: Multi Step Service Order Item Issue - This method needs further testing
//02112017::Ticket#461:Inquiry for Landings & Release - add_service_order_delivery() renamed to add_service_order_delivery_details()
function add_service_order_delivery_details($service_order, $delivery_number, $issue_detail_no, $stock_id, $from_location, $qty_delivered, $weight_delivered, $date_delivered)
{
    begin_transaction();
    
    $args = func_get_args();
    $args = (object)array_combine(array('service_order', 'delivery_number','issue_detail_no', 'stock_id', 'from_location', 'qty_delivered',
            'weight_delivered', 'date_delivered'), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_SOISSUE);
    
    //::Get the service order details associated with this delivery, get the item details, qty reqd etc..
    //Using the issue_detail_no get the issue_no from 0_so_issue_items
    //Using the issue_no get the so_detail_item from 0_so_issues
    //Using the so_detail_item get the item_code, quantity_ordered, from 0_service_order_details
    
    $sql = "SELECT sod.item_code,sod.quantity_ordered FROM
    ".TB_PREF."service_order_details sod, ".TB_PREF."so_issues si, ".TB_PREF."so_issue_items sii
    WHERE
    sod.so_detail_item = sii.so_detail_item
    AND
    si.issue_no = sii.issue_no
    AND
    sii.issue_detail_no=" . db_escape($issue_detail_no);
    $result = db_query($sql, "Could not get service order details");
    $details = db_fetch($result);
    
    //$details = get_work_order($woid);
    
    //Insert the delivery
    $sql = "INSERT INTO ".TB_PREF."so_issue_items_delivery (issue_detail_no, delivery_no, qty_delivered, weight_delivered, date_delivered, loc_code)
			VALUES (".db_escape($issue_detail_no).", ".db_escape($delivery_number).", ".db_escape($qty_delivered).", ".db_escape($weight_delivered).", '".date2sql($date_delivered)."', ".db_escape($from_location) . ")";
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery_details()::SQL#***:: %s "), $sql));
    db_query($sql,"A service order issue delivery for item could not be added");
    
    $number = db_insert_id();
    
    $issue_total = $total_cost = 0;
    
    $standard_cost = get_standard_cost($stock_id);
    // insert a -ve stock move for each item
//     add_stock_move(ST_SOISSUE, $stock_id, $number, $from_location, $date_delivered, 'Delivery for Service Order#' . $service_order, -$qty_delivered,
//             $standard_cost, 0, 1, 0, 0, '', $weight_delivered);
    add_stock_move(ST_SERVICEORDER, $stock_id, $service_order, $from_location, $date_delivered, 'Delivery for Service Order#' . $service_order, -$qty_delivered,
            $standard_cost, 0, 1, 0, 0, '', -$weight_delivered);
    
    $standard_cost = get_standard_cost($stock_id);
    $issue_cost = $standard_cost * $qty_delivered;
    $issue = get_stock_gl_code($stock_id);
    $stockitem = get_item($stock_id);
    if (!is_service($issue["mb_flag"]))
        $ivaccount = $issue["inventory_account"];
    else
    {
        $ivaccount = $issue["cogs_account"];
    }
//     $total_cost += add_gl_trans_std_cost(ST_SOISSUE, $number, $date_delivered, $ivaccount, 0, 0,
//             $date_delivered.": "._("Issue of")." ".$stockitem["description"], -$issue_cost);
    $total_cost += add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_delivered, $ivaccount, 0, 0,
            $date_delivered.": "._("Issue of")." ".$stockitem["description"], -$issue_cost);
    $issue_total += $issue_cost;
//     if ($issue_total != 0)
//     {
//         add_issue_cost($details['item_code'], $details['quantity_ordered'], $date_delivered, $issue_total, true);
//     }
    $issue = get_stock_gl_code($details['item_code']);
    $stockitem = get_item($details['item_code']);
    
//     add_gl_trans_std_cost(ST_SOISSUE, $number, $date_delivered, $issue["inventory_account"],
//             0, 0, $date_delivered.": "._("Issue to")." ".$stockitem["description"], -$total_cost);
    add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_delivered, $issue["inventory_account"],
            0, 0, $date_delivered.": "._("Issue to")." ".$stockitem["description"], -$total_cost);
    
    $sql = "UPDATE ".TB_PREF."so_issue_items SET qty_delivered = qty_delivered + " . db_escape($qty_delivered). ", unit_weight_delivered = unit_weight_delivered + " . db_escape($weight_delivered);
    $sql .= " WHERE issue_detail_no = " . db_escape($issue_detail_no);
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery()::SQL#***:: %s "), $sql));
    db_query($sql,"Service order issue item could not be incremented");
    
    commit_transaction();
    
}

//18042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
function add_service_order_delivery_return_details($service_order, $delivery_number, $issue_detail_no, 
        $stock_id, $into_location, $qty_returned, $weight_returned, $date_returned)
{
    //Since this is a return set quantities to -v
    $qty_returned = -1 * $qty_returned;
    $weight_returned = -1 * $weight_returned;
    
    begin_transaction();
    
    $args = func_get_args();
    $args = (object)array_combine(array('service_order', 'delivery_number','issue_detail_no', 'stock_id', 
            'into_location', 'qty_returned',
            'weight_returned', 'date_returned'), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_SOISSUE);
    
    //::Get the service order details associated with this delivery, get the item details, qty reqd etc..
    //Using the issue_detail_no get the issue_no from 0_so_issue_items
    //Using the issue_no get the so_detail_item from 0_so_issues
    //Using the so_detail_item get the item_code, quantity_ordered, from 0_service_order_details
    
    $sql = "SELECT sod.item_code,sod.quantity_ordered FROM
    ".TB_PREF."service_order_details sod, ".TB_PREF."so_issues si, ".TB_PREF."so_issue_items sii
    WHERE
    sod.so_detail_item = sii.so_detail_item
    AND
    si.issue_no = sii.issue_no
    AND
    sii.issue_detail_no=" . db_escape($issue_detail_no);
    $result = db_query($sql, "Could not get service order details");
    $details = db_fetch($result);
    
    //$details = get_work_order($woid);
    
    //Insert the delivery
    $sql = "INSERT INTO ".TB_PREF."so_issue_items_delivery (issue_detail_no, delivery_no, qty_delivered, weight_delivered, date_delivered, loc_code)
			VALUES (".db_escape($issue_detail_no).", ".db_escape($delivery_number).", ".db_escape($qty_returned).", ".db_escape($weight_returned).", '".date2sql($date_returned)."', ".db_escape($into_location) . ")";
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery_return_details()::SQL#***:: %s "), $sql));
    db_query($sql,"A service order issue delivery return for item could not be added");
    
    $number = db_insert_id();
    
    $issue_total = $total_cost = 0;
    
    $standard_cost = get_standard_cost($stock_id);
    // insert a -ve stock move for each item
            add_stock_move(ST_SERVICEORDER, $stock_id, $service_order, $into_location, $date_returned, 'Delivery for Service Order#' . $service_order, -$qty_returned,
                    $standard_cost, 0, 1, 0, 0, '', -$weight_returned);
            
            $standard_cost = get_standard_cost($stock_id);
            $issue_cost = $standard_cost * $qty_returned;
            $issue = get_stock_gl_code($stock_id);
            $stockitem = get_item($stock_id);
            if (!is_service($issue["mb_flag"]))
                $ivaccount = $issue["inventory_account"];
            else {
                $ivaccount = $issue["cogs_account"];
            }
            $total_cost += add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_delivered, $ivaccount, 0, 0,
                        $date_delivered.": "._("Issue of")." ".$stockitem["description"], -$issue_cost);
            $issue_total += $issue_cost;
            $issue = get_stock_gl_code($details['item_code']);
            $stockitem = get_item($details['item_code']);
                        
            add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_returned, $issue["inventory_account"],
                0, 0, $date_returned.": "._("Issue to")." ".$stockitem["description"], -$total_cost);
                        
            $sql = "UPDATE ".TB_PREF."so_issue_items SET qty_delivered = qty_delivered + " . db_escape($qty_returned). ", unit_weight_delivered = unit_weight_delivered + " . db_escape($weight_returned);
                $sql .= " WHERE issue_detail_no = " . db_escape($issue_detail_no);
            //error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_delivery_return_details()::SQL#***:: %s "), $sql));
            db_query($sql,"Service order issue item could not be incremented");
                        
            commit_transaction();
}


//31012018::Ticket#559: Ability to modify service order Deliveries
function update_service_order_delivery_details($service_order, $delivery_number, $issue_detail_no, $stock_id, $from_location, $qty_delivered, $weight_delivered, $date_delivered)
{
    $args = func_get_args();
    $args = (object)array_combine(array('service_order', 'delivery_number','issue_detail_no', 'stock_id', 'from_location', 'qty_delivered',
            'weight_delivered', 'date_delivered'), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_SOISSUE);
    $sql = "SELECT sod.item_code,sod.quantity_ordered FROM
    ".TB_PREF."service_order_details sod, ".TB_PREF."so_issues si, ".TB_PREF."so_issue_items sii
    WHERE
    sod.so_detail_item = sii.so_detail_item
    AND
    si.issue_no = sii.issue_no
    AND
    sii.issue_detail_no=" . db_escape($issue_detail_no);
    $result = db_query($sql, "Could not get service order details");
    $details = db_fetch($result);
    //Get the current delivery from so_issue_items_delivery
    $sql = "SELECT * FROM ".TB_PREF."so_issue_items_delivery WHERE delivery_no = ". db_escape($delivery_number) 
            . " AND issue_detail_no = ". db_escape($issue_detail_no);
    $result_delivery = db_query($sql, "Could not get service order issue items delivery");
    $row_delivery = db_fetch($result_delivery);
    $actual_quantity = $row_delivery['qty_delivered'];
    $actual_weight = $row_delivery['weight_delivered'];
    $actual_delivery_location = $row_delivery['loc_code'];
    $sql = "UPDATE ".TB_PREF."so_issue_items_delivery SET qty_delivered = ". db_escape($qty_delivered) . ", loc_code = ". db_escape($from_location)
        . " ,weight_delivered = ". db_escape($weight_delivered) . " WHERE delivery_no = ". db_escape($delivery_number) 
            . " AND issue_detail_no = ". db_escape($issue_detail_no);
    db_query($sql, "Could not update issue items delivery");
    $issue_total = $total_cost = 0;
    
    $standard_cost = get_standard_cost($stock_id);
    // insert a +ve stock move for each item
    //Reverse the previous stock move with a positive value from the originally delivered location
    add_stock_move(ST_SERVICEORDER, $stock_id, $service_order, $actual_delivery_location, $date_delivered, 'Delivery correction for Service Order#' . $service_order, $actual_quantity,
            $standard_cost, 0, 1, 0, 0, '', $actual_weight);
    // insert a -ve stock move for each item
    //Add the modified stock move for the current delivery location
    add_stock_move(ST_SERVICEORDER, $stock_id, $service_order, $from_location, $date_delivered, 'Delivery correction for Service Order#' . $service_order, -$qty_delivered,
            $standard_cost, 0, 1, 0, 0, '', -$weight_delivered);
    //$standard_cost = get_standard_cost($stock_id);
    $issue = get_stock_gl_code($stock_id);
    $stockitem = get_item($stock_id);
    if (!is_service($issue["mb_flag"]))
    {
        $ivaccount = $issue["inventory_account"];
    } else {
        $ivaccount = $issue["cogs_account"];
    }
    
    $issue_item = get_stock_gl_code($details['item_code']);
    $stockitem_item = get_item($details['item_code']);
    
    if ($actual_quantity > $qty_delivered)
    {
        $total_cost = 0;
        $issue_cost = $standard_cost * ($actual_quantity - $qty_delivered);
        
        $total_cost += add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_delivered, $ivaccount, 0, 0,
                $date_delivered.": "._("Return of")." ".$stockitem["description"], $issue_cost);//Correct on Dr side
        
        add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_delivered, $issue_item["inventory_account"],
                0, 0, $date_delivered.": "._("Return from")." ".$stockitem_item["description"], -$total_cost);
        
    } else {
        $issue_cost = $standard_cost * ($qty_delivered-$actual_quantity);
        $total_cost = 0;
        $total_cost += add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_delivered, $ivaccount, 0, 0,
                $date_delivered.": "._("Issue of")." ".$stockitem["description"], -$issue_cost);
        
        add_gl_trans_std_cost(ST_SERVICEORDER, $service_order, $date_delivered, $issue_item["inventory_account"],
                0, 0, $date_delivered.": "._("Issue to")." ".$stockitem_item["description"], -$total_cost);
        
    }
    
    //Deduct the previously released quantity & weight
    $sql = "UPDATE ".TB_PREF."so_issue_items SET qty_delivered = qty_delivered - " . db_escape($actual_quantity). ", unit_weight_delivered = unit_weight_delivered - " . db_escape($actual_weight);
    $sql .= " WHERE issue_detail_no = " . db_escape($issue_detail_no);
    db_query($sql,"Service order issue item could not be reverted");
    //Update the newly released quantity & weight
    $sql = "UPDATE ".TB_PREF."so_issue_items SET qty_delivered = qty_delivered + " . db_escape($qty_delivered). ", unit_weight_delivered = unit_weight_delivered + " . db_escape($weight_delivered);
    $sql .= " WHERE issue_detail_no = " . db_escape($issue_detail_no);
    db_query($sql,"Service order issue item could not be incremented");
}

//02112017::Ticket#461: Inquiry for Landings & Release
function get_sql_for_delivery($order_type=0, $all=false)
{
    
    $sql = "SELECT iid.*, ".TB_PREF."suppliers.supp_name,
            ".TB_PREF."locations.location_name,so.reference,so.ord_date, so.required_by, so.dimension_id
            FROM ".TB_PREF."issue_items_delivery iid
            LEFT JOIN ".TB_PREF."locations ON ".TB_PREF."locations.loc_code=iid.loc_code
            LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no=iid.order_no
            LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no=iid.order_no
            LEFT JOIN ".TB_PREF."suppliers ON so.supplier_id =".TB_PREF."suppliers.supplier_id
            WHERE 1=1";
    
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
    {
        $sql .= " AND iid.loc_code = ".db_escape($_POST['StockLocation']);
    }
    if ($_POST['supplier_id']!= ALL_TEXT)
    {
        $sql .= " AND so.supplier_id =".db_escape($_POST['supplier_id'])." ";
    }
    
    $data_after = date2sql($_POST['LandingAfterDate']);
    $date_before = date2sql($_POST['LandingToDate']);
    
    if (isset($_POST['so_ref']) && strlen($_POST['so_ref'] > 0))
    {
        $sql .= " AND so.reference LIKE '%" . $_POST['so_ref'] . "%'";
    } else {
        $sql .= " AND iid.date_delivered >= '$data_after'";
        $sql .= " AND iid.date_delivered <= '$date_before'";
    }
    
    if ($order_type != 0)
    {
        $sql .= " AND iid.order_type = $order_type";
    }
    
    $sql .= " ORDER BY iid.id DESC";
        
        //error_log(sprintf(_("!!!!!!!!!!!!YIS::service_order_issues_db.inc::get_sql_for_delivery()::SQL::: %s"), $sql));
        return $sql;
}

//03052018::Ticket#688: SO Delivery Inquiry and Report to classify Delivery and Returns
function get_deliveries_for_so($order_no)
{
    $sql = "SELECT iid.*, ".TB_PREF."suppliers.supp_name,
            ".TB_PREF."locations.location_name,so.reference,so.ord_date, so.required_by, so.dimension_id
            FROM ".TB_PREF."issue_items_delivery iid
            LEFT JOIN ".TB_PREF."locations ON ".TB_PREF."locations.loc_code=iid.loc_code
            LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no=iid.order_no
            LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no=iid.order_no
            LEFT JOIN ".TB_PREF."suppliers ON so.supplier_id =".TB_PREF."suppliers.supplier_id
            WHERE iid.order_no = " . db_escape($order_no);
    
    return db_query($sql,"The service order deliery details could not be retrieved.");
    
}

//10052018::Ticket#681: Service order settlement report not showing issued materials on cancelling a line item on order
function order_has_deliveries($order_no, $stock_id='')
{
    $sql = "SELECT siid.*, si.issue_date, si.reference, si.issue_no,
            sii.stock_id, sod.item_code, sod.description as soitem,
            so.ord_date, sod.order_no, so.reference as soreference, so.supplier_id, sup.supp_name
        FROM ".TB_PREF."so_issue_items_delivery siid,  "
                .TB_PREF."so_issues si, "
                        .TB_PREF."so_issue_items sii, "
                                .TB_PREF."service_order_details sod, "
                                        .TB_PREF."service_orders so, "
                                                .TB_PREF."suppliers sup
        WHERE siid.issue_detail_no = sii.issue_detail_no
            AND sii.issue_no = si.issue_no
            AND sod.so_detail_item = sii.so_detail_item
            AND so.order_no = sod.order_no
            AND so.supplier_id = sup.supplier_id AND si.order_no=".db_escape($order_no);
    
        if ($stock_id != '')
        {
            $sql .= " AND sod.item_code = ".db_escape($stock_id);
        }
    //error_log("@@@@@@@@@@service_rder_issues_db.inc::order_has_deliveries()::SQL:: " . $sql);                                          
    $result = db_query($sql,"The service order deliery details could not be retrieved.");
    
    $delivered_quantity = 0;
    while ($myrow = db_fetch($result)) {
        $delivered_quantity += $myrow['qty_delivered'];
    }
    if ($delivered_quantity > 0)
    {
        return true;
    } else {
        return false;
    }
}

//20102017::Ticket#444: Multi Step Service Order Item Issue
//19122017::Ticket#504: Restructure Issue Items to service order screen
//01022020::Bug #185-Service order issue not showing up in settlement report due to removal of an item from service order after issuing items to supplier.
function get_sql_for_so_delivered_items($order_no, $outstanding=false, $stock_id='')
{
    $sql = "SELECT siid.*, si.issue_date, si.reference, si.issue_no, 
            sii.stock_id, sod.item_code, sod.description as soitem,
            so.ord_date, so.order_no, so.reference as soreference, so.supplier_id, sup.supp_name, sii.so_detail_item 
        FROM " . TB_PREF . "so_issue_items_delivery siid
	left join " . TB_PREF . "so_issue_items sii on siid.issue_detail_no = sii.issue_detail_no 
	left join " . TB_PREF . "so_issues si on sii.issue_no = si.issue_no
	left join " . TB_PREF . "service_order_details sod on sod.so_detail_item = sii.so_detail_item
    left join " . TB_PREF . "service_orders so on so.order_no = si.order_no
    left join " . TB_PREF . "suppliers sup on si.supplier_id = sup.supplier_id WHERE 1=1 ";
//     $sql = "SELECT siid.*, si.issue_date, si.reference, si.issue_no, 
//             sii.stock_id, sod.item_code, sod.description as soitem,
//             so.ord_date, sod.order_no, so.reference as soreference, so.supplier_id, sup.supp_name 
//         FROM ".TB_PREF."so_issue_items_delivery siid,  "
//                 .TB_PREF."so_issues si, "
//                         .TB_PREF."so_issue_items sii, "
//                                 .TB_PREF."service_order_details sod, "
//                                 .TB_PREF."service_orders so, "
//                                 .TB_PREF."suppliers sup
//         WHERE siid.issue_detail_no = sii.issue_detail_no 
//             AND sii.issue_no = si.issue_no 
//             AND sod.so_detail_item = sii.so_detail_item
//             AND so.order_no = sod.order_no
//             AND so.supplier_id = sup.supplier_id";
    
    if ($stock_id != '')
    {
        $sql .= " AND sii.stock_id = ".db_escape($stock_id);
    }
    
    if ($order_no > 0)
        $sql .= " AND si.order_no=".db_escape($order_no);
    
    if ($outstanding)
        $sql .= " AND sii.qty_issued - sii.qty_delivered > 0";
    
        if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
        {
            $sql .= " AND siid.loc_code = ".db_escape($_POST['StockLocation']);
        }
        if ($_POST['supplier_id']!= ALL_TEXT)
        {
            $sql .= " AND so.supplier_id =".db_escape($_POST['supplier_id'])." ";
        }
        
        $date_after = date2sql($_POST['LandingAfterDate']);
        $date_before = date2sql($_POST['LandingToDate']);
        
        if (strlen($_POST['so_ref']) > 0)
        {
            $sql .= " AND so.reference LIKE '%" . $_POST['so_ref'] . "%'";
        } else {
            if (strlen($date_before) > 0 && strlen($date_after) > 0)
            {
                $sql .= " AND siid.date_delivered >= '$date_after'";
                $sql .= " AND siid.date_delivered <= '$date_before'";
            }
        }
        
        if (isset($_POST['SelectStockFromList']) && $_POST['SelectStockFromList'] != ALL_TEXT)
        {
            $sql .= " AND sii.stock_id = ".db_escape($_POST['SelectStockFromList']);
        }
        
    
    $sql .= " ORDER BY sod.item_code, stock_id";
    error_log(sprintf(_("YIS::service_order_issues_db.inc::get_sql_for_so_delivered_items()::SQL::: %s"), $sql));
                
    return $sql;
}

//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
function add_service_order_issue($soid, $ref, $to_service_order, $so_detail_item, $supplier_id, $items, $location, $workcentre, $date_, $memo_)
{
	global $Refs;
	begin_transaction();
	$args = func_get_args();
	$args = (object)array_combine(array('soid', 'ref', 'to_service_order', 'so_detail_item', 'supplier_id', 'items', 'location', 
		'workcentre', 'date_', 'memo_'), $args);
	$args->trans_no = 0;
	hook_db_prewrite($args, ST_SOISSUE);

	//$details = get_work_order($soid);//
	$details = get_service_order_details($soid);

	if (db_num_rows($details) == 0)
    {
    	echo _("The order number sent is not valid.");
    	cancel_transaction();
    	exit;
    }

	if (service_order_is_closed($soid))
	{
		display_error("UNEXPECTED : Issuing items for a closed Service Order");
		cancel_transaction();
		exit;
	}

	// insert the actual issue
	$sql = "INSERT INTO ".TB_PREF."so_issues (order_no, reference, issue_date, loc_code, so_detail_item, supplier_id, workcentre_id, created_by, created_at)
		VALUES (".db_escape($soid).", ".db_escape($ref).", '" .
		date2sql($date_) . "', ".db_escape($location).", ".db_escape($so_detail_item) .", ".db_escape($supplier_id) .", ".db_escape($workcentre). "," . $_SESSION["wa_current_user"]->user . "," . "now())";
	
	//error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_issue()::Inserting SQL#***:: %s "), $sql));
	db_query($sql,"The service order issue could not be added");

	$number = db_insert_id();

	$issue_total = $total_cost = 0;

	//Now insert the issue details
	foreach ($items as $item)
	{
		if ($to_service_order)//Returning items to service order
		{
			$item->quantity = -$item->quantity;
			$item->unit_weight= -$item->unit_weight;
		}

		
		//Chaitanya: Stamp the standard_cost
		$standard_cost = get_standard_cost($item->stock_id);
		// insert a -ve stock move for each item
		add_stock_move(ST_SOISSUE, $item->stock_id, $number,
			$location, $date_, $memo_, -$item->quantity, $standard_cost);

		$sql = "INSERT INTO ".TB_PREF."so_issue_items (issue_no, stock_id, qty_issued, wastage, unit_weight_issued)
			VALUES (".db_escape($number).", ".db_escape($item->stock_id).", ".db_escape($item->quantity).", ".db_escape($item->wastage).", ".db_escape($item->unit_weight).")";
		//error_log(sprintf(_("YIS::service_order_issues_db.inc::add_service_order_issue()::SQL#***:: %s "), $sql));
		db_query($sql,"A service order issue item could not be added");
	}	

	if ($memo_)
		add_comments(ST_SOISSUE, $number, $date_, $memo_);

	$Refs->save(ST_SOISSUE, $number, $ref);
	add_audit_trail(ST_SOISSUE, $number, $date_);
	$args->trans_no = $number;
	hook_db_postwrite($args, ST_SOISSUE);
	commit_transaction();
	
	return $number;
}

//--------------------------------------------------------------------------------------
//30012018::Ticket#559: Ability to modify service order Deliveries
function get_so_delivery($delivery_id)
{
    $sql = "SELECT * FROM ".TB_PREF."issue_items_delivery 
        WHERE id = ".db_escape($delivery_id);
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_so_delivery()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "The service order delivery could not be retrieved");
    if (db_num_rows($result) > 0)
    {
        return db_fetch($result);
    } else {
        return null;
    }
}
//30012018::Ticket#559: Ability to modify service order Deliveries
function get_so_delivery_items($delivery_id, $issue_detail_no=0, $stock_id=0)
{
    $sql = "SELECT * FROM ".TB_PREF."so_issue_items_delivery
        WHERE delivery_no = ".db_escape($delivery_id);
    
    if ($issue_detail_no > 0)
    {
        $sql .= " AND issue_detail_no = ".db_escape($issue_detail_no);
    }
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_so_delivery_items()::SQL#***:: %s "), $sql));
    return db_query($sql, "The service order delivery items could not be retrieved");
}

//18042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
function get_so_deliveries($delivery_id, $stock_id=0)
{
    $sql = "SELECT siid.*, sii.stock_id, sii.qty_delivered as total_qty_delivered  
        FROM ".TB_PREF."so_issue_items_delivery siid, ".TB_PREF."so_issue_items sii
        WHERE siid.delivery_no = ".db_escape($delivery_id) . " AND siid.issue_detail_no = sii.issue_detail_no";
    
    if ($stock_id > 0)
    {
        $sql .= " AND sii.stock_id = ".db_escape($stock_id);
    }
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_so_deliveries()::SQL#***:: %s "), $sql));
    return db_query($sql, "The service order deliveries could not be retrieved");
}

//25102017::Ticket#451: Show service order material issue delivery in View service order
function get_service_order_deliveries($issue_detail_no)
{
//     $sql = "SELECT * FROM ".TB_PREF."so_issues si, ".TB_PREF."so_issue_items sii, ".TB_PREF."so_issue_items_delivery siid WHERE si.order_no=".db_escape($soid)
//     ." AND sii.issue_no = si.issue_no AND siid.issue_detail_no = sii.issue_detail_no ORDER BY issue_no";
    
    $sql = "SELECT SUM(qty_delivered) as delivered_qty, SUM(weight_delivered) as delivered_weight FROM ".TB_PREF."so_issue_items_delivery WHERE issue_detail_no=".db_escape($issue_detail_no);
    $sql .= " GROUP by issue_detail_no";
    
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_deliveries()::SQL#***:: %s "), $sql));
    return db_query($sql, "The service order issue deliveries could not be retrieved");
}

//09012018::Ticket#548: Show issue# & delivery reference in Deliveries table of Quick view of service order
function get_service_order_delivery_summary_for_so($order_no)
{
    $sql = "SELECT distinct(delivery_no), date_delivered,".TB_PREF."so_issues.issue_no as issueno
    FROM ".TB_PREF."so_issue_items_delivery,".TB_PREF."so_issue_items,".TB_PREF."so_issues
    WHERE
    ".TB_PREF."so_issue_items_delivery.issue_detail_no=".TB_PREF."so_issue_items.issue_detail_no
    AND ".TB_PREF."so_issue_items.issue_no = ".TB_PREF."so_issues.issue_no
    AND ".TB_PREF."so_issues.order_no=".db_escape($order_no);
    
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_delivery_summary_for_so()::SQL#***:: %s "), $sql));
    return db_query($sql, "The service order deliveries could not be retrieved");
}

//10012018::Ticket#505: Modify Quick view of Service Order
function get_service_order_delivery_items($order_no)
{
    $sql = "SELECT ".TB_PREF."so_issue_items_delivery.*, sii.issue_no, sii.stock_id, sm. description, sm.units
    FROM ".TB_PREF."so_issue_items_delivery,".TB_PREF."so_issue_items sii,".TB_PREF."so_issues, ".TB_PREF."stock_master sm
    WHERE
    ".TB_PREF."so_issue_items_delivery.issue_detail_no=sii.issue_detail_no
    AND sii.issue_no = ".TB_PREF."so_issues.issue_no AND sm.stock_id = sii.stock_id
    AND ".TB_PREF."so_issues.order_no=".db_escape($order_no);
    
    error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_delivery_items()::SQL#***:: %s "), $sql));
    return db_query($sql, "The service order deliveries could not be retrieved");
}

function get_service_order_issues($soid)
{
    $sql = "SELECT * FROM ".TB_PREF."so_issues WHERE order_no=".db_escape($soid)
    ." ORDER BY issue_no";
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_issues()::SQL#***:: %s "), $sql));
    return db_query($sql, "The service order issues could not be retrieved");
}

//25092018::Ticket#869: Handle supplier stock v2 - Material transfer inquiry - NEW
function get_sql_for_service_order_delivery_items($start_date, $end_date, $fromsupp=0)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,issue.issue_no as issue_issue_no,iid.id as delivery_id,
            issue.reference as issue_ref, issue.issue_date, location.location_name, supplier.supp_name,
            issue_items.stock_id,
            siid.qty_delivered,
            siid.weight_delivered,
            siid.date_delivered,
            issue_items.qty_issued,
            issue_items.wastage,
            issue_items.unit_weight_issued,
            issue_items.weight_wastage
        FROM ". TB_PREF ."so_issue_items_delivery as siid, ". TB_PREF ."issue_items_delivery iid, ". TB_PREF ."service_orders sorder
            , ". TB_PREF ."so_issue_items issue_items, ". TB_PREF ."so_issues issue, ". TB_PREF ."locations as location, ". TB_PREF ."suppliers as supplier";
    
    $sql .= " WHERE 1=1 ";
    
    $date_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND siid.date_delivered >= '$date_after'";
    $sql .= " AND siid.date_delivered <= '$date_before'";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND issue.supplier_id = " . db_escape($fromsupp);
    }
    
    $sql .= " AND iid.id = siid.delivery_no
            AND sorder.order_no = iid.order_no
            AND issue_items.issue_detail_no = siid.issue_detail_no
            AND issue.issue_no = issue_items.issue_no
            AND location.loc_code = issue.loc_code
            AND sorder.supplier_id = supplier.supplier_id";
    
    
    //$sql .= " ORDER BY siid.date_delivered, issue.issue_no, sorder.order_no, iid.id";
    $sql .= " ORDER BY issue_items.stock_id";
    
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_sql_for_service_order_delivery_items()::SQL#***:: %s "), $sql));
    return $sql;
}

//25092018::Ticket#869: Handle supplier stock v2 - Material transfer inquiry - NEW
function get_sql_for_service_order_delivery_items_summary($start_date, $end_date, $fromsupp=0, $component='')
{
    error_log("$$$$$$$$$$$$$%%%%%%%%%%%%%Component :: " . $component);
    $sql = "SELECT issue_items.stock_id,
            sum(siid.qty_delivered) AS qty,
            sum(siid.weight_delivered) AS wht
        FROM ". TB_PREF ."so_issue_items_delivery as siid, ". TB_PREF ."issue_items_delivery iid, ". TB_PREF ."service_orders sorder
            , ". TB_PREF ."so_issue_items issue_items, ". TB_PREF ."so_issues issue, ". TB_PREF ."locations as location, ". TB_PREF ."suppliers as supplier";
    
    $sql .= " WHERE 1=1 ";
    
    $date_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND siid.date_delivered >= '$date_after'";
    $sql .= " AND siid.date_delivered <= '$date_before'";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND issue.supplier_id = " . db_escape($fromsupp);
    }
    if (strlen($component) > 0)
    {
        $sql .= " AND issue_items.stock_id = " . db_escape($component);
    }
    
    $sql .= " AND iid.id = siid.delivery_no
            AND sorder.order_no = iid.order_no
            AND issue_items.issue_detail_no = siid.issue_detail_no
            AND issue.issue_no = issue_items.issue_no
            AND location.loc_code = issue.loc_code
            AND sorder.supplier_id = supplier.supplier_id";
    $sql .= " GROUP BY issue_items.stock_id";
    
    //$sql .= " ORDER BY siid.date_delivered, issue.issue_no, sorder.order_no, iid.id";
    $sql .= " ORDER BY issue_items.stock_id";
    
    error_log(sprintf(_("@@@@@@@YIS::service_order_issues_db.inc::get_sql_for_service_order_delivery_items_summary()::SQL#***:: %s "), $sql));
    return $sql;
}


function get_service_order_additional_issues($soid, $so_detail_item=null)
{
    $sql = "SELECT ".TB_PREF."so_issues.*, ".TB_PREF."so_issue_items.*
		FROM ".TB_PREF."so_issues, ".TB_PREF."so_issue_items
		WHERE ".TB_PREF."so_issues.issue_no=".TB_PREF."so_issue_items.issue_no
		AND ".TB_PREF."so_issues.order_no=".db_escape($soid);
    
    if ($so_detail_item != null)
        $sql .= " AND ".TB_PREF."so_issue_items.so_detail_item =".db_escape($so_detail_item);
    
		$sql .= " ORDER BY ".TB_PREF."so_issue_items.issue_detail_no";
		//error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_additional_issues()::SQL#***:: %s "), $sql));
		return db_query($sql, "The service order issues could not be retrieved");
}

//11102017::Ticket#442: Show consolidated view of issued items in Service Order issue
function get_service_order_additional_issues_summary($soid, $so_detail_item=null)
{
    $sql = "SELECT sii.stock_id, sm. description, sm.units, sc.description as category, sum(sii.qty_issued) as issued_qty, sum(sii.unit_weight_issued) as issued_weight
		FROM ".TB_PREF."so_issues iss, ".TB_PREF."so_issue_items sii, ".TB_PREF."stock_master sm, ".TB_PREF."stock_category sc 
		WHERE iss.issue_no=sii.issue_no AND sm.stock_id = sii.stock_id AND sc.category_id = sm.category_id
		AND iss.order_no =".db_escape($soid);
    
    if ($so_detail_item != null)
        $sql .= " AND iss.so_detail_item =".db_escape($so_detail_item);
    
        $sql .= " GROUP BY sii.stock_id";
        
        $sql .= " ORDER BY sii.issue_detail_no";
        //error_log(sprintf(_("@@@@@!!!!!YIS::service_order_issues_db.inc::get_service_order_additional_issues_summary()::SQL#***:: %s "), $sql));
        return db_query($sql, "The service order issues could not be retrieved");
}

//--------------------------------------------------------------------------------------
//30072017::Ticket#361:: Capture item weight in Service Order Transactions
//19122017::Ticket#504: Restructure Issue Items to service order screen
// function get_service_order_issue($issue_no)
// {
//     $sql = "SELECT DISTINCT ".TB_PREF."so_issues.*, ".TB_PREF."service_order_details.item_code,
// 		".TB_PREF."stock_master.description, ".TB_PREF."locations.location_name, "
// 		        .TB_PREF."workcentres.name AS WorkCentreName
// 		FROM ".TB_PREF."so_issues, ".TB_PREF."service_order_details, ".TB_PREF."stock_master, "
// 		        .TB_PREF."locations, ".TB_PREF."workcentres
// 		WHERE issue_no=".db_escape($issue_no)."
// 		AND ".TB_PREF."service_order_details.order_no = ".TB_PREF."so_issues.order_no
// 		AND ".TB_PREF."locations.loc_code = ".TB_PREF."so_issues.loc_code
// 		AND ".TB_PREF."workcentres.id = ".TB_PREF."so_issues.workcentre_id
// 		AND ".TB_PREF."stock_master.stock_id = ".TB_PREF."service_order_details.item_code";
    
//     error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_issue()::SQL#***:: %s "), $sql));
//     $result = db_query($sql, "A service order issue could not be retrieved");

//     return db_fetch($result);
// }
function get_service_order_issue($issue_no)
{
    $sql = "SELECT DISTINCT ".TB_PREF."so_issues.*,
		".TB_PREF."locations.location_name, "
		        .TB_PREF."workcentres.name AS WorkCentreName
		FROM ".TB_PREF."so_issues, "
		        .TB_PREF."locations, ".TB_PREF."workcentres
		WHERE issue_no=".db_escape($issue_no)."
		AND ".TB_PREF."locations.loc_code = ".TB_PREF."so_issues.loc_code
		AND ".TB_PREF."workcentres.id = ".TB_PREF."so_issues.workcentre_id";
		        
		        //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_issue()::SQL#***:: %s "), $sql));
		        $result = db_query($sql, "A service order issue could not be retrieved");
		        
		        return db_fetch($result);
}

//--------------------------------------------------------------------------------------
//29052017::Issue Items not showing up in view issue
//19122017::Ticket#504: Restructure Issue Items to service order screen
function get_service_order_issue_details($issue_no)
{
    $sql = "SELECT ".TB_PREF."so_issue_items.*, ".TB_PREF."service_order_details.item_code as soitemcode,"
            .TB_PREF."stock_master.description, ".TB_PREF."stock_master.units, ".TB_PREF."so_issues.issue_date
		FROM ".TB_PREF."so_issue_items, ".TB_PREF."stock_master, ".TB_PREF."service_order_details, ".TB_PREF."so_issues
		WHERE ".TB_PREF."so_issue_items.issue_no=".db_escape($issue_no)."
		AND ".TB_PREF."stock_master.stock_id=".TB_PREF."so_issue_items.stock_id
        AND ".TB_PREF."so_issues.issue_no=".TB_PREF."so_issue_items.issue_no
        AND ".TB_PREF."service_order_details.so_detail_item = ".TB_PREF."so_issue_items.so_detail_item
		ORDER BY ".TB_PREF."so_issue_items.issue_detail_no";
    
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_service_order_issue_details()::SQL#***:: %s "), $sql));
    return db_query($sql, "The work order issue items could not be retrieved");
}

//18012018::Ticket#558: Ability to modify service order issues
function get_service_order_issue_items($issue_no, $so_detail_item=null, $component_id=null)
{
    $sql = "SELECT ".TB_PREF."so_issues.*, ".TB_PREF."so_issue_items.*
		FROM ".TB_PREF."so_issues, ".TB_PREF."so_issue_items
		WHERE ".TB_PREF."so_issues.issue_no=".TB_PREF."so_issue_items.issue_no
		AND ".TB_PREF."so_issues.issue_no=".db_escape($issue_no);
    
    if ($so_detail_item != null)
        $sql .= " AND ".TB_PREF."so_issue_items.so_detail_item =".db_escape($so_detail_item);
    if ($component_id != null)
        $sql .= " AND ".TB_PREF."so_issue_items.stock_id =".db_escape($component_id);
            
    $sql .= " ORDER BY ".TB_PREF."so_issue_items.issue_detail_no";
    
    //error_log(sprintf(_("!!!!!!!!!!!!!!!!!1@@@@@@@YIS::service_order_issues_db.inc::get_service_order_issue_items()::SQL#***:: %s "), $sql));
    return db_query($sql, "The service order issues could not be retrieved");
}

//--------------------------------------------------------------------------------------
//19122017::Ticket#504: Restructure Issue Items to service order screen
function get_service_order_issue_item_summary($so_detail_item, $item_code)
{
    $sql = "SELECT sum(qty_issued) as total_qty_issued, sum(unit_weight_issued) as total_wht_issued 
        FROM ".TB_PREF."so_issue_items, ".TB_PREF."so_issues si
		WHERE ".TB_PREF."so_issue_items.issue_no=si.issue_no AND ".TB_PREF."so_issue_items.so_detail_item=" . $so_detail_item . " AND " .TB_PREF."so_issue_items.stock_id = " . $item_code . 
		" GROUP BY ".TB_PREF."so_issue_items.stock_id";
            
    //error_log(sprintf(_("%%%%%%YIS::service_order_issues_db.inc::get_service_order_issue_item_summary()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "Issue Item summary could not be retrieved");
    return db_fetch($result);
}
//--------------------------------------------------------------------------------------
//13122017::Ticket#484: Service Order Report Enhancement - Material planning details
//29012018::Ticket#565: Service Order Issue PDF not adding wastage to issued quantity
function get_service_order_issue_summary($service_order, $item_code=0)
{
    $sql = "SELECT ".TB_PREF."so_issue_items.stock_id, sum(qty_issued+ .01 * qty_issued * wastage) as total_qty_issued, sum(unit_weight_issued + .01 * unit_weight_issued * weight_wastage) as total_wht_issued
        FROM ".TB_PREF."so_issue_items, ".TB_PREF."so_issues si
		WHERE ".TB_PREF."so_issue_items.issue_no=si.issue_no AND si.order_no =" . $service_order;
		
		if ($item_code > 0)
		{
		    $sql .= " AND " .TB_PREF."so_issue_items.stock_id = " . $item_code;
		}
		
		$sql .= " GROUP BY ".TB_PREF."so_issue_items.stock_id";
    
    //error_log(sprintf(_("%%%%%%YIS::service_order_issues_db.inc::get_service_order_issue_summary()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "Issue Item summary could not be retrieved");
    return $result;
}
//--------------------------------------------------------------------------------------

function exists_service_order_issue($issue_no)
{
    $sql = "SELECT issue_no FROM ".TB_PREF."so_issues WHERE issue_no=".db_escape($issue_no);
    
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::exists_service_order_issue()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "Cannot retreive a so issue");

    return (db_num_rows($result) > 0);
}

//--------------------------------------------------------------------------------------
//02062017::Ticket#290-Void service order issues
function void_service_order_issue($type_no)
{
    error_log("Voiding service order issue.......");
    begin_transaction();
    hook_db_prevoid(ST_SOISSUE, $type_no);

    //Chaitanya : Skip processing already voided entry i.e. explicitly voided
    $void_entry = get_voided_entry(ST_SOISSUE, $type_no);
    if ($void_entry)
        return;

        // void the actual issue items and their quantities
        $sql = "UPDATE ".TB_PREF."so_issue_items Set qty_issued = 0 WHERE issue_no=" .db_escape($type_no);
        db_query($sql,"A work order issue item could not be voided");
        
        // void any related gl trans
        // Chaitanya : Nothing happens due to next statement as all gl postings
    // are done against WO
        // void_gl_trans(ST_SOISSUE, $type_no, true);
        
    // Chaitanya : Reverse the gl posting
    $issue = get_service_order_issue($type_no);
    $manf_stock_id = $issue["stock_id"];
    $date_ = sql2date($issue["issue_date"]);
    $soid = $issue["order_no"];
    
    $result = get_stock_moves(ST_SOISSUE, $type_no);
    $total_cost = 0;
    $issue_total = 0;
    while ($myrow = db_fetch($result)) {
        $issue_cost = $myrow["qty"] * $myrow["standard_cost"];
        $issue = get_stock_gl_code($myrow["stock_id"]);
        $stockitem = get_item($myrow["stock_id"]);
        
        // Chaitanya : Compatibility for Service Items
        if (! is_service($issue["mb_flag"]))
            $ivaccount = $issue["inventory_account"];
        else
            $ivaccount = $issue["cogs_account"];
        
        if ($issue_cost != 0) {
            $total_cost += add_gl_trans_std_cost(ST_SERVICEORDER, $soid, $date_, 
                    $ivaccount, 0, 0, 
                    $date_ . ": " . _("Reversed the issue of") . " " .
                             $stockitem["description"], - $issue_cost);
            $issue_total += $issue_cost;
        }
    }
    if ($issue_total != 0)
        // Chaitanya : Revese cost effect on manfactured stock item as
        // adjustment only
        add_issue_cost($manf_stock_id, 0, $date_, $issue_total, true);
    $issue = get_stock_gl_code($manf_stock_id);
    $stockitem = get_item($manf_stock_id);
    if ($total_cost != 0)
        add_gl_trans_std_cost(ST_SERVICEORDER, $soid, $date_, 
                $issue["inventory_account"], 0, 0, 
                $date_ . ": " . _("Reversed the issue to") . " " .
                         $stockitem["description"], - $total_cost);
    
    // Chaitanya : Shifted below void all related stock moves
    void_stock_move(ST_SOISSUE, $type_no);
    
    commit_transaction();
}

//19102017::Ticket#444: Multi Step Service Order Item Issue
//18122017::Ticket#503: Make previous list of all transactions in the descending order by default, including OutPass
//13042018::Ticket#664: Deliver items against service order issue not considering wastage for delivery listing
//11012019::Ticket#995: Do not show closed service orders in the Release Service Order Material List
function get_sql_for_so_issues_materials()
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,sorder.supplier_id,sorder.ord_date,sorder.required_by
        FROM " . TB_PREF ."service_orders sorder, ". TB_PREF ."so_issues as issue, ". TB_PREF ."so_issue_items issue_items 
        WHERE (issue_items.qty_issued + issue_items.qty_issued * wastage * .01) - issue_items.qty_delivered > 0
        AND issue_items.issue_no = issue.issue_no AND issue.order_no = sorder.order_no AND sorder.is_closed = 0 ";
    
    if (isset($_POST['project']) && $_POST['project'] != ALL_TEXT)
    {
        $sql .= " AND sorder.dimension_id = ".db_escape($_POST['project']);
    }
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    {
        $sql .= " AND sorder.supplier_id=" . @$_POST['supplier_id'] . " ";
    }
    
    if (isset($_POST['order_number']) && strlen($_POST['order_number']) > 0)
    {
        $sql .= " AND issue.order_no =" . @$_POST['order_number'] . " ";
    }

    if (isset($_POST['order_ref']) && strlen($_POST['order_ref']) > 0)
    {
        $sql .= " AND sorder.reference LIKE  '%" . @$_POST['order_ref'] . "%' ";
    }
    
    $sql .= " GROUP BY sorder.order_no ORDER BY sorder.order_no DESC";
    
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_sql_for_so_issues_materials()::SQL#***:: %s "), $sql));
    return $sql;
    
}

//20102017::Ticket#444: Multi Step Service Order Item Issue
//18122017::Ticket#502: Show issue date as a column in delivery against material issue
//20122017::Ticket#504: Restructure Issue Items to service order screen
function get_so_issue_materials($order_no)
{
    $sql = "SELECT issue_items.*, issue.issue_date, sod.item_code, sod.description as soitem
        FROM ". TB_PREF ."so_issues as issue, ". TB_PREF ."so_issue_items issue_items, ". TB_PREF ."service_order_details sod
        WHERE 1=1
        AND issue_items.issue_no = issue.issue_no AND sod.so_detail_item = issue_items.so_detail_item";
    
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    {
        $sql .= " AND sorder.supplier_id=" . @$_POST['supplier_id'] . " ";
    }
    
    if ($order_no > 0)
    {
        $sql .= " AND issue.order_no =" . db_escape($order_no). " ";
    }
    
    $sql .= " ORDER BY issue_items.stock_id, issue.issue_date";
    
    //error_log(sprintf(_("YIS::service_order_issues_db.inc::get_so_issue_materials()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "Cannot retreive so issue material list");
    return $result;
}

//21092017::Ticket#416: Service Order Issue Inquiry
function get_sql_for_so_issues ()
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,issue.issue_no as issue_issue_no, 
            issue.reference as issue_ref, issue.issue_date, location.location_name, supplier.supp_name 
        FROM " . TB_PREF ."so_issues as issue";
    $sql .= " LEFT JOIN " . TB_PREF ."service_orders sorder ON sorder.order_no = issue.order_no";
    $sql .= " LEFT JOIN " . TB_PREF ."suppliers as supplier ON sorder.supplier_id = supplier.supplier_id";
    $sql .= " LEFT JOIN " . TB_PREF ."locations as location ON location.loc_code = issue.loc_code";
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0)
    {
        $sql .= " LEFT JOIN " . TB_PREF ."dimensions as dim ON dim.id = sorder.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    }
    $sql .= " WHERE 1=1";
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0)
    {
        $sql .= " AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    }
    
    
    if (isset($_POST['order_number']) && strlen($_POST['order_number']) > 0)
    {
        $sql .= " AND issue.order_no =" . db_escape($_POST['order_number']) . " ";
    }
    if (isset($_POST['issue_no']) && strlen($_POST['issue_no']) > 0)
    {
        $sql .= " AND issue.issue_no =" . @$_POST['issue_no'] . " ";
    }
    
    if (isset($_POST['project']) && $_POST['project'] != ALL_TEXT)
    {
        $sql .= " AND sorder.dimension_id = ".db_escape($_POST['project']);
    }
    
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    {
        $sql .= " AND sorder.supplier_id=" . @$_POST['supplier_id'] . " ";
    }
    
    $data_after = date2sql($_POST['OrdersAfterDate']);
    $date_before = date2sql($_POST['OrdersToDate']);
    
    $sql .= " AND issue.issue_date >= '$data_after'";
    $sql .= " AND issue.issue_date <= '$date_before'";
    
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT) {
        $sql .= " AND issue.loc_code = " . db_escape($_POST['StockLocation']);
    }
    
//     error_log(sprintf(_("YIS::service_order_issues_db.inc::get_sql_for_so_issues()::SQL#***:: %s "), $sql));
    return $sql;
}

//--------------------------------------------------------------------------------------
//24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements - NEW
function add_settlement_report($supplier_id)
{
    // insert the actual issue
    $sql = "INSERT INTO " . TB_PREF . "settlement_report (supplier_id,  created_by, created_date)
		VALUES (" . db_escape($supplier_id) . "," . $_SESSION["wa_current_user"]->user . "," . "now())";

//     error_log(sprintf(_("!!!!!!!!!!!!!!YIS::service_order_issues_db.inc::add_settlement_report()::Inserting SQL#***:: %s "), $sql));
    db_query($sql, "The service order settlement report could not be added");
    $number = db_insert_id();
    return $number;
}
//24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements - NEW
function add_settlement_repor_detailst($report_id, $slno, $so_no, $so_ref, $issue_weight, $piece_weight, $wastage, $difference, $isshort, 
    $amt_before_gst=0, $gst_amt=0, $amt_after_gst=0, $advance=0, $balance=0)
{
    // insert the actual issue
    $sql = "INSERT INTO " . TB_PREF . "settlement_report_details (rpt_id, slno, so_no, so_ref, issue_weight, piece_weight, wastage, 
                    difference, isshort, amt_before_gst, gst_amt, amt_after_gst, advance, balance)
		VALUES (" . db_escape($report_id) . "," . db_escape($slno) . "," . db_escape($so_no) . "," . db_escape($so_ref) . "," .db_escape($issue_weight) 
		. "," .db_escape($piece_weight) . "," .db_escape($wastage) . "," .db_escape($difference) . "," .db_escape($isshort) 
		. "," .db_escape($amt_before_gst) . "," .db_escape($gst_amt) . "," .db_escape($amt_after_gst) . "," .db_escape($advance) 
		. "," .db_escape($balance) . ")";
    
//     error_log(sprintf(_("!!!!!!!!!!!!!!YIS::service_order_issues_db.inc::add_settlement_repor_detailst()::Inserting SQL#***:: %s "), $sql));
    $result = db_query($sql, "The service order settlement report details could not be added");
    return $result;
}
//24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements - NEW
function update_settlement_report($report_id, $balance_amount=0, $less_tds=0, $balance_return=0, $balance_material=0, $outstanding_amount=0,
    $cgst=0, $sgst=0) {
    $sql = "UPDATE ". TB_PREF . "settlement_report SET 
    balance_amount = " . db_escape($balance_amount) . ", 
    less_tds = " . db_escape($less_tds) . ", 
    balance_return = " . db_escape($balance_return) . ", 
    balance_material = " . db_escape($balance_material) . ", 
    outstanding_amount = " . db_escape($outstanding_amount) . ", 
    cgst_amt = " . db_escape($cgst) . ", 
    sgst_amt = " . db_escape($sgst) . " 
    WHERE id = " . db_escape($report_id);
    
//     error_log(sprintf(_("!!!!!!!!!!!!!!YIS::service_order_issues_db.inc::update_settlement_report()::Update SQL#***:: %s "), $sql));
    $result = db_query($sql, "The settlement settlement report could not be updated");
    return $result;
}

//05052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function delete_settlement_report($id) {
    begin_transaction();
    $sql = "DELETE FROM ". TB_PREF . "settlement_report_details WHERE rpt_id = " . db_escape($id);
    $result = db_query($sql, "The selected settlement report details could not be deleted");
    $sql = "DELETE FROM ". TB_PREF . "settlement_report WHERE id = " . db_escape($id);
    $result = db_query($sql, "The selected settlement report could not be deleted");
    commit_transaction();
}

//25042020::Feature #249 - Phase 3 - Service Order settlement report enhancements - NEW
function is_settled_service_order($service_order)
{
    $sql = "SELECT * FROM ". TB_PREF . "settlement_report_details WHERE so_no = " . db_escape($service_order);
    $result = db_query($sql, _("Could not query settlement report details."));
    if (db_num_rows($result) > 0) return true; else return false;
}
//05052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function get_sql_for_so_settlements ()
{
    $sql = "SELECT * 
    FROM " . TB_PREF ."settlement_report 
            WHERE 1=1";
    
    $data_after = date2sql($_POST['SettlementAfterDate']);
    $date_before = date2sql($_POST['SettlementToDate']);
    
    $sql .= " AND created_date >= '$data_after'";
    $sql .= " AND created_date <= '$date_before'";
    
    if (isset($_POST['settlement_no']) && strlen($_POST['settlement_no']) > 0)
    {
        $sql .= " AND id =" . @$_POST['settlement_no'] . " ";
    }
    
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    {
        $sql .= " AND supplier_id=" . @$_POST['supplier_id'] . " ";
    }
    
    $sql .= " ORDER BY supplier_id";
    
//     error_log(sprintf(_("YIS::service_order_issues_db.inc::get_sql_for_so_settlements()::SQL#***:: %s "), $sql));
    return $sql;
}

function get_settlement_report($id) {
    $sql = "SELECT *
    FROM " . TB_PREF ."settlement_report
            WHERE 1=1";
    $sql .= " AND id =" . db_escape($id);
    $result = db_query($sql, _("Could not query settlement report."));
    return $result;
}

function get_settlement_report_details($id) {
    $sql = "SELECT *
    FROM " . TB_PREF ."settlement_report_details
            WHERE 1=1";
    $sql .= " AND rpt_id =" . db_escape($id) . " ORDER BY slno";
    return db_query($sql, _("Could not query settlement report details."));
}

function get_settlement_report_wastage($id) {
    $sql = "SELECT wastage
    FROM " . TB_PREF ."settlement_report_details
            WHERE 1=1";
    $sql .= " AND rpt_id =" . db_escape($id) . " ORDER BY slno";
    $result = db_query($sql, _("Could not query settlement report details."));
    $myrow = db_fetch($result);
    return ($myrow[0]);
}
//20052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function get_jobref($id) {
    $job_ref = '';
    
    $sql = "SELECT so_ref
    FROM " . TB_PREF ."settlement_report_details
            WHERE 1=1";
    $sql .= " AND rpt_id =" . db_escape($id) . " ORDER BY slno";
    
    $result = db_query($sql, _("Could not query settlement report details."));
    
    while ($myrow = db_fetch($result)) {
        $job_ref .= $myrow["so_ref"] . ",";
    }
    
    return $job_ref;
}
//20052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function get_status($id) {
    $job_ref = '';
    
    $sql = "SELECT SUM(issue_weight) as issue_weight, SUM(piece_weight) as return_weight
    FROM " . TB_PREF ."settlement_report_details
            WHERE 1=1";
    $sql .= " AND rpt_id =" . db_escape($id) . " GROUP BY rpt_id";
    
    $result = db_query($sql, _("Could not query settlement report details."));
    
    $row = db_fetch($result);
    if ($row['issue_weight'] -  $row['return_weight'] == 0) {
        return _("NA");
    } else if ($row['issue_weight'] >  $row['return_weight'])  {
        return _("Short");
    } else {
        return _("Excess");
    }
}
