<?php
/*
 * NEW::27052018::Ticket#737: Packing management
 */
function add_pack_order($sales_order_id, $dimension_id, $location, $date_, $pk_due_date)
{
    $date = date2sql($date_);
    $required = date2sql($pk_due_date);
    
    $sql = "INSERT INTO ".TB_PREF."packing_order (sales_order_no, dimension_id, loc_code, pk_order_date, 
            pk_due_date, created_by, created_at)
    	VALUES (".db_escape($sales_order_id).", ".db_escape($dimension_id).", ".db_escape($location)
    	.", '$date', ".db_escape($required). "," .
		$_SESSION["wa_current_user"]->user . "," .
		"now())";
    error_log(sprintf(_("YIS::pack_db.inc::add_pack_order()::SQL:: %s "), $sql));
    db_query($sql, "could not add pack order");
    return db_insert_id();
}

function add_pack_order_details($id, $stock_id, $description, $quantity, $units, $package_quantity, $packages)
{
    $sql = "INSERT INTO ".TB_PREF."packing_order_details (pk_order_no, stock_id, description,
            quantity, units, package_quantity, packages)
    	VALUES (".db_escape($id).", ".db_escape($stock_id)
    	.", ".db_escape($description). ", ".db_escape($quantity). 
    	", ".db_escape($units). ", ".db_escape($package_quantity). ", ".db_escape($packages).
    	")";
    error_log(sprintf(_("YIS::pack_db.inc::add_pack_order_details()::SQL:: %s "), $sql));
    db_query($sql, "could not add pack order details");
}

function get_pack_order($pack_order_id)
{
    $sql = "SELECT pko.*,l.location_name, so.reference
		FROM ".TB_PREF."packing_order pko, ".TB_PREF."locations l," .TB_PREF."sales_orders as so
		WHERE	l.loc_code=pko.loc_code AND pko.sales_order_no = so.order_no
		AND pko.pk_order_no=".db_escape($pack_order_id);
    
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order()::SQL:: %s "), $sql));
    $result = db_query($sql, "The pack order could not be retrieved");
    
    if (db_num_rows($result) == 0)
        display_db_error("Could not find pack order $pack_order_id", $sql);
        
    return db_fetch($result);
}

function get_pack_order_details($pack_order_id)
{
    $sql = "SELECT pkod.*
		FROM ".TB_PREF."packing_order_details pkod
		WHERE pkod.pk_order_no=".db_escape($pack_order_id);
    
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_details()::SQL:: %s "), $sql));
    return db_query($sql, "The pack order details could not be retrieved");
}

function get_pack_order_detail($pack_order_id, $stock_id)
{
    $sql = "SELECT pkod.*
		FROM ".TB_PREF."packing_order_details pkod
		WHERE pkod.pk_order_no=".db_escape($pack_order_id)."
		AND stock_id = ".db_escape($stock_id);
    
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_detail()::SQL:: %s "), $sql));
    $result =  db_query($sql, "The pack order detail could not be retrieved");
    return db_fetch($result);
}

function get_pack_order_details_qty($pack_order_id, $stock_id)
{
    $sql = "SELECT quantity
		FROM ".TB_PREF."packing_order_details pkod
		WHERE pkod.pk_order_no=".db_escape($pack_order_id)."
		AND pkod.stock_id =".db_escape($stock_id);
    
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_details_qty()::SQL:: %s "), $sql));
    $result =  db_query($sql, "The pack order details could not be retrieved for the item");
    $row = db_fetch($result);
    return $row['quantity'];
}

function update_pack_order_details_qty($id, $pkd_qty, $pkd_pkg_qty=0)
{
    $sql = "UPDATE ".TB_PREF."packing_order_details SET ";
    if ($pkd_pkg_qty > 0)
    {
        $sql .= " pkd_quantity = " . db_escape($pkd_qty);
    } else {
        $sql .= " pkd_quantity = pkd_quantity + " . db_escape($pkd_qty);
    }
    $sql .= ", pkd_package_quantity = pkd_package_quantity + " . db_escape($pkd_pkg_qty);
    $sql .= " WHERE id = " . db_escape($id);
    error_log(sprintf(_("YIS::pack_db.inc::update_pack_order_details_qty()::SQL:: %s "), $sql));
    db_query($sql, "The pack order details could not be updated");
}

function add_packing($pk_order_detail_id, $pk_date, $stock_id, $description, $quantity, $units, 
        $package_quantity=0, $packages='')
{
    $date = date2sql($pk_date);
    
    $sql = "INSERT INTO ".TB_PREF."packing_details (pk_order_detail_id, pk_date, stock_id, description,
            quantity, units, package_quantity, packages, created_by, created_at)
    	VALUES (".db_escape($pk_order_detail_id).", '$date', ".db_escape($stock_id).", ".db_escape($description)
    	.", ".db_escape($quantity).", ".db_escape($units). "," .db_escape($package_quantity).", ".db_escape($packages). "," .
    	$_SESSION["wa_current_user"]->user . "," .
    	"now())";
    error_log(sprintf(_("YIS::pack_db.inc::add_packing()::SQL:: %s "), $sql));
    db_query($sql, "could not add packing");
    return db_insert_id();
}

//Delete packing orders by pack order id
function delete_pack_order($pack_order_id)
{
    begin_transaction();
    //First delete details
    $sql = "DELETE
		FROM ".TB_PREF."packing_order_details
		WHERE pk_order_no=".db_escape($pack_order_id);
    
    error_log(sprintf(_("YIS::pack_db.inc::delete_pack_order()::SQL1:: %s "), $sql));
    db_query($sql, "The pack order details could not be deleted");
    
    //Now delete pack order
    $sql = "DELETE
		FROM ".TB_PREF."packing_order
		WHERE pk_order_no=".db_escape($pack_order_id);
    
    error_log(sprintf(_("YIS::pack_db.inc::delete_pack_order()::SQL2:: %s "), $sql));
    db_query($sql, "The pack order could not be deleted");
    commit_transaction();
}

//Delete packing orders against a sales order
function delete_pack_order_against_salesorder($sales_order_no)
{
    begin_transaction();
    //First get all pack orders associated with this sales order
    $sql = "SELECT * FROM ".TB_PREF."packing_order
		WHERE sales_order_no=".db_escape($sales_order_no);
    $result = db_query($sql, "The pack order records could not be retrieved");
    //Iterate through the records and delete all packing order details first
    while ($row = db_fetch($result))
    {
        //First delete details
        $sql = "DELETE
		FROM ".TB_PREF."packing_order_details
		WHERE pk_order_no=".$row['pk_order_no'];
        
        error_log(sprintf(_("YIS::pack_db.inc::delete_pack_order_against_salesorder()::SQL1:: %s "), $sql));
        db_query($sql, "The pack order details could not be deleted");
    }
    
    //Now delete pack order
    $sql = "DELETE
		FROM ".TB_PREF."packing_order
		WHERE sales_order_no=".db_escape($sales_order_no);
    
    error_log(sprintf(_("YIS::pack_db.inc::delete_pack_order_against_salesorder()::SQL2:: %s "), $sql));
    db_query($sql, "The pack order could not be deleted");
    commit_transaction();
}

function  get_quantity_on_pack_order($sales_order_id, $stock_id)
{
    $sql = "SELECT SUM(quantity) as qty, SUM(package_quantity) as pkg_qty FROM ".TB_PREF.
    "packing_order_details pkod, ".TB_PREF. "packing_order pko  
    WHERE pko.sales_order_no=".db_escape($sales_order_id)
    ." AND pkod.stock_id =". db_escape($stock_id) . " AND pkod.pk_order_no = pko.pk_order_no
    GROUP BY pko.sales_order_no";
    error_log(sprintf(_("YIS::pack_db.inc::get_quantity_on_pack_order()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not query for order quantity");
    return db_fetch($result);
}

function  get_quantities_on_pack_order($sales_order_id)
{
//     $sql = "SELECT SUM(quantity) as qty, SUM(pkd_quantity) as pkd_qty, SUM(package_quantity) as pkg_qty, SUM(pkd_package_quantity) as pkd_pkg_qty FROM ".TB_PREF.
//     "packing_order_details pkod, ".TB_PREF. "packing_order pko
//     WHERE pko.sales_order_no=".db_escape($sales_order_id)
//     ." AND pkod.pk_order_no = pko.pk_order_no
//     GROUP BY pko.sales_order_no";
    $sql = "SELECT quantity, pkd_quantity, package_quantity, pkd_package_quantity FROM ".TB_PREF.
    "packing_order_details pkod, ".TB_PREF. "packing_order pko
    WHERE pko.sales_order_no=".db_escape($sales_order_id)
    ." AND pkod.pk_order_no = pko.pk_order_no";
    error_log(sprintf(_("YIS::pack_db.inc::get_quantities_on_pack_order()::SQL:: %s "), $sql));
    return db_query($sql, "could not query for order quantity");
}

function close_pack_order($pack_order_id)
{
    //Frst check if all quantity have been packed
    $sql = "SELECT
    SUM(CASE WHEN package_quantity > 0 THEN pkd_package_quantity * pkd_quantity ELSE pkd_quantity END) as total_pkd_quantity,
    SUM(CASE WHEN package_quantity > 0 THEN package_quantity * quantity ELSE quantity END) as total_quantity
    FROM ".TB_PREF. "packing_order_details WHERE pk_order_no=".db_escape($pack_order_id) . "
    GROUP BY pk_order_no";
    $result = db_query($sql, "could not query for packed quantity");
    $row = db_fetch($result);
    if ($row['total_pkd_quantity'] == $row['total_quantity'])
    {
        //Update closed=1
        $sql = "UPDATE ".TB_PREF. "packing_order SET closed = 1 WHERE pk_order_no = ".db_escape($pack_order_id);
        db_query($sql, "could not close packing order");
    }
}

function get_sql_for_pk_search_completed ($closed=false)
{
    global $order_number, $selected_stock_item;

    $sql = "SELECT pko.*,l.location_name
		FROM ".TB_PREF."packing_order pko, ".TB_PREF."locations l, ".TB_PREF. "packing_order_details pkod";
		//AND pko.pk_order_no=".db_escape($pack_order_id);
    
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= "," .TB_PREF."dimensions as dim ";
    }
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
        $sql .= "," .TB_PREF."sales_orders as so ";
    }
    
    $sql .= " WHERE	l.loc_code=pko.loc_code AND pko.pk_order_no = pkod.pk_order_no";
    
    if (!$closed) {
        $sql .= " AND pko.closed=0";
    }
    
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= " AND dim.id = pko.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    }
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
        $sql .= " AND so.order_no = pko.sales_order_no AND so.reference LIKE ".db_escape('%' . $_POST['sales_ref']. '%');
    }
    
    
    if (isset($_POST['project']) && $_POST['project'] != ALL_TEXT)
    {
        $sql .= " AND pko.dimension_id = ".db_escape($_POST['project']);
    }
    
    $data_after = date2sql($_POST['OrdersAfterDate']);
    $date_before = date2sql($_POST['OrdersToDate']);
                
    $sql .= " AND pko.pk_order_date >= '$data_after'";
    $sql .= " AND pko.pk_order_date <= '$date_before'";
                
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT) {
        $sql .= " AND pko.loc_code = " . db_escape($_POST['StockLocation']);
    }
    if (isset($selected_stock_item)) {
        $sql .= " AND pkod.stock_id=" . db_escape($selected_stock_item);
    }
            
    $sql .= " GROUP BY pko.pk_order_no";
    error_log(sprintf(_("YIS::pack_db.inc::get_sql_for_pk_search_completed()::SQL#***:: %s "), $sql));
    return $sql;
}


/*
 *  Packing Issues
 */
function get_pack_order_issues($pack_order_id)
{
    $sql = "SELECT pkoi.*, l.location_name
        FROM ".TB_PREF."packing_issue pkoi, ".TB_PREF."locations l
        WHERE	l.loc_code=pkoi.loc_code
        AND pkoi.pk_order_no=".db_escape($pack_order_id);
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_issues()::SQL:: %s "), $sql));
    return db_query($sql, "The pack order issues could not be retrieved");
}

function get_pack_order_issue($pack_order_issue_id)
{
    $sql = "SELECT pkoi.*, l.location_name
        FROM ".TB_PREF."packing_issue pkoi, ".TB_PREF."locations l
        WHERE	l.loc_code=pkoi.loc_code
        AND pkoi.pk_issue_no=".db_escape($pack_order_issue_id);
    
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_issue()::SQL:: %s "), $sql));
    $result = db_query($sql, "The pack order issue could not be retrieved");
    
    if (db_num_rows($result) == 0)
        display_db_error("Could not find pack order issue for $pack_order_issue_id", $sql);
        
    return db_fetch($result);
}


function get_pack_order_issues_details($pack_order_id)
{
    $sql = "SELECT pkid.*
		FROM ".TB_PREF."packing_issue_details pkid, ".TB_PREF."packing_issue pki
		WHERE pki.pk_order_no=".db_escape($pack_order_id) . " AND pkid.pk_issue_no = pki.pk_issue_no";
    
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_issues_details()::SQL:: %s "), $sql));
    return db_query($sql, "The pack order issues details could not be retrieved");
}

function get_pack_order_issue_details($pack_order_issue_id)
{
    $sql = "SELECT pkid.*
		FROM ".TB_PREF."packing_issue_details pkid, ".TB_PREF."packing_issue pki
		WHERE pki.pk_issue_no=".db_escape($pack_order_issue_id) . " AND pkid.pk_issue_no = pki.pk_issue_no";
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_issue_details()::SQL:: %s "), $sql));
    return db_query($sql, "The pack order issue details could not be retrieved");
}

function pack_order_is_closed($pack_order_id)
{
    $sql = "SELECT closed FROM ".TB_PREF."packing_order WHERE pk_order_no = ".db_escape($pack_order_id);
    $result = db_query($sql, "could not query packing order");
    $row = db_fetch_row($result);
    return ($row[0] > 0);
}

//to_pack_order - Whether issuing to packing order or returning from packing order to inventory
// function add_pack_order_issue($pack_order_id, $to_pack_order, $items, $location,
//         $date_, $memo_)
// {
//     begin_transaction();
//     $args = func_get_args();
//     $args = (object)array_combine(array('pack_order_id', 'to_pack_order', 'items', 'location',
//             'date_', 'memo_'), $args);
//     $args->trans_no = 0;
//     hook_db_prewrite($args, ST_PACKING_ISSUE);
    
//     //$details = get_pack_order($pack_order_id);
//     $details = get_pack_order_details($pack_order_id);
    
//     if (db_num_rows($details) == 0)
//     {
//         echo _("The order number sent is not valid.");
//         cancel_transaction();
//         exit;
//     }
//     if (pack_order_is_closed($pack_order_id))
//     {
//         display_error("UNEXPECTED : Issuing items for a closed Packing Order");
//         cancel_transaction();
//         exit;
//     }
//     $sql = "INSERT INTO ".TB_PREF."packing_issue (pk_issue_type, pk_order_no, pk_issue_date, 
//             loc_code, created_by, created_at)
// 		VALUES (".db_escape($to_pack_order).", ".db_escape($pack_order_id).", '" .
// 		date2sql($date_) . "', ".db_escape($location)."," . $_SESSION["wa_current_user"]->user . "," . "now())";
// 		//error_log("pack_db.inc::add_pack_order_issue()::SQL::" . $sql);
// 		db_query($sql,"The packing order issue could not be added");
		
// 		$number = db_insert_id();
		
// 		$issue_total = $total_cost = 0;
// 		//First insert the issue details
// 		foreach ($items as $item)
// 		{
// 		    if ($to_pack_order){
// 		        $item->quantity = -$item->quantity;
// 		    }
		    
// 		    $standard_cost = get_standard_cost($item->stock_id);
		    
// 		    // insert a -ve stock move for each item
// 		    add_stock_move(ST_PACKING_ISSUE, $item->stock_id, $number,
// 		            $location, $date_, $memo_, -$item->quantity, $standard_cost);
// 		    error_log("pack_db.inc::add_pack_order_issue()::4");
//             //Get the line id of the for_stock_id first
// 		    $pack_order_detail = get_pack_order_detail($pack_order_id, $item->for_stock_id);
// 		    //Insert the issue details
// 		    $sql = "INSERT INTO ".TB_PREF."packing_issue_details (pk_issue_no, pk_order_detail_id,
//                     stock_id, description, quantity, units)
// 			VALUES (".db_escape($number).", ".$pack_order_detail['id'].", "
// 			        .db_escape($item->stock_id).", "
// 			        .db_escape($item->item_description).", "
// 			        .db_escape($item->quantity).", "
// 			        .db_escape($item->units).")";
// 		    db_query($sql,"A packing order issue item could not be added");
// 		}
		
// 		$for_stock_ids = array();
// 		foreach ($items as $item)
// 		{
// 		    if (!in_array($item->for_stock_id, $for_stock_ids))
// 		    {
// 		        $for_stock_ids[] = $item->for_stock_id;
// 		    }
// 		}
// 		//Now add the gl trans standard costs
// 		foreach ($for_stock_ids as $for_stock_id) {
// 		    foreach ($items as $item)
// 		    {
// 		        if ($item->for_stock_id == $for_stock_id)
// 		        {
// 		            $standard_cost = get_standard_cost($item->stock_id);
// 		            $issue_cost = $standard_cost * $item->quantity;
// 		            $issue = get_stock_gl_code($item->stock_id);
// 		            $stockitem = get_item($item->stock_id);
		            
// 		            //Chaitanya : Compatibility for Service Items
// 		            if (!is_service($issue["mb_flag"])) {
// 		                $ivaccount = $issue["inventory_account"];
// 		            } else {
// 		                $ivaccount = $issue["cogs_account"];
// 		            }
// 		            $total_cost += add_gl_trans_std_cost(ST_PACKING, $pack_order_id, $date_, $ivaccount, 0, 0,
// 		                    $date_.": "._("Issue of")." ".$stockitem["description"], -$issue_cost);
// 		            $issue_total += $issue_cost;
// 		        }
// 		    }
// 		    //Apply cost to QOH as adjustment only
// 		    if ($issue_total != 0) {
// 		        $units_required = get_pack_order_details_qty($pack_order_id, $for_stock_id);
// 		        add_pak_issue_cost($for_stock_id, $units_required, $date_, $issue_total, true);
// 		    }
// 		    $issue = get_stock_gl_code($for_stock_id);
// 		    $stockitem = get_item($for_stock_id);
// 		    add_gl_trans_std_cost(ST_PACKING, $pack_order_id, $date_, $issue["inventory_account"],
// 		            0, 0, $date_.": "._("Issue to")." ".$stockitem["description"], -$total_cost);
		    
// 		}
// 		if ($memo_) {
// 		    add_comments(ST_PACKING_ISSUE, $number, $date_, $memo_);
// 		}
// 		add_audit_trail(ST_PACKING_ISSUE, $number, $date_, _("Issue against Packing Order"), ST_AUDIT_NEW);
//         $args->trans_no = $number;
//         hook_db_postwrite($args, ST_PACKING_ISSUE);
//         commit_transaction();
//         return $number;
// }

//06062018::Do not issue against each item in the order, instead issue against a packing order itself
function add_pack_order_issue($pack_order_id, $to_pack_order, $items, $location,
        $date_, $memo_)
{
    begin_transaction();
    $args = func_get_args();
    $args = (object)array_combine(array('pack_order_id', 'to_pack_order', 'items', 'location',
            'date_', 'memo_'), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_PACKING_ISSUE);
    
    //$details = get_pack_order($pack_order_id);
    $details = get_pack_order_details($pack_order_id);
    
    if (db_num_rows($details) == 0)
    {
        echo _("The order number sent is not valid.");
        cancel_transaction();
        exit;
    }
    if (pack_order_is_closed($pack_order_id))
    {
        display_error("UNEXPECTED : Issuing items for a closed Packing Order");
        cancel_transaction();
        exit;
    }
    $sql = "INSERT INTO ".TB_PREF."packing_issue (pk_issue_type, pk_order_no, pk_issue_date,
            loc_code, created_by, created_at)
		VALUES (".db_escape($to_pack_order).", ".db_escape($pack_order_id).", '" .
		date2sql($date_) . "', ".db_escape($location)."," . $_SESSION["wa_current_user"]->user . "," . "now())";
		//error_log("pack_db.inc::add_pack_order_issue()::SQL::" . $sql);
		db_query($sql,"The packing order issue could not be added");
		
		$number = db_insert_id();
		
		$issue_total = $total_cost = 0;
		//First insert the issue details
		foreach ($items as $item)
		{
		    if ($to_pack_order){
		        $item->quantity = -$item->quantity;
		    }
		    
		    $standard_cost = get_standard_cost($item->stock_id);
		    
		    // insert a -ve stock move for each item
		    add_stock_move(ST_PACKING_ISSUE, $item->stock_id, $number,
		            $location, $date_, $memo_, -$item->quantity, $standard_cost);
		    error_log("pack_db.inc::add_pack_order_issue()::4");
		    //Insert the issue details
		    $sql = "INSERT INTO ".TB_PREF."packing_issue_details (pk_issue_no,
                    stock_id, description, quantity, units)
			VALUES (".db_escape($number).",  "
			 .db_escape($item->stock_id).", "
			 .db_escape($item->item_description).", "
			 .db_escape($item->quantity).", "
			 .db_escape($item->units).")";
		  db_query($sql,"A packing order issue item could not be added");
		  
		}
		

		if ($memo_) {
		    add_comments(ST_PACKING_ISSUE, $number, $date_, $memo_);
		}
		add_audit_trail(ST_PACKING_ISSUE, $number, $date_, _("Issue against Packing Order"), ST_AUDIT_NEW);
		$args->trans_no = $number;
		hook_db_postwrite($args, ST_PACKING_ISSUE);
		commit_transaction();
		return $number;
}

// function add_pak_issue_cost ($stock_id, $qty, $date_, $costs, $adj_only = false)
// {
//     if ($qty != 0)
//         $costs /= $qty;
//     $sql = "SELECT material_cost FROM " . TB_PREF .
//             "stock_master WHERE stock_id = " . db_escape($stock_id);
//     $result = db_query($sql);
//     $myrow = db_fetch($result);
//     $material_cost = $myrow['material_cost'];
//     $qoh = get_qoh_on_date($stock_id);
//     if ($qoh < 0)
//         $qoh = 0;
//     if ($adj_only) {
//         if ($qty != 0)
//             $costs = $qty * $costs;
//         if ($qoh > 0)
//             $material_cost = $costs / $qoh;
//         else // Journal Entry if QOH is 0/negative
//         {
//             global $Refs;
            
//             $id = get_next_trans_no(ST_JOURNAL);
//             $ref = $Refs->get_next(ST_JOURNAL);
            
//             $stock_gl_code = get_stock_gl_code($stock_id);
//             $memo = "PackOrder Issue settlement JV for zero/negative respository of " .
//                     $stock_id;
//             // Reverse the inventory effect if $qoh <=0
//             add_gl_trans_std_cost(ST_JOURNAL, $id, $date_,
//                     $stock_gl_code["inventory_account"],
//                     $stock_gl_code['dimension_id'],
//                     $stock_gl_code['dimension2_id'], $memo, - $costs);
//             // GL Posting to inventory adjustment account
//             add_gl_trans_std_cost(ST_JOURNAL, $id, $date_,
//                     $stock_gl_code["adjustment_account"],
//                     $stock_gl_code['dimension_id'],
//                     $stock_gl_code['dimension2_id'], $memo, $costs);
            
//             add_audit_trail(ST_JOURNAL, $id, $date_);
//             add_comments(ST_JOURNAL, $id, $date_, $memo);
//             $Refs->save(ST_JOURNAL, $id, $ref);
//         }
//     } else {
//         if ($qoh + $qty != 0)
//             $material_cost = ($qty * $costs) / ($qoh + $qty);
//     }
//     $sql = "UPDATE " . TB_PREF . "stock_master SET material_cost=material_cost+" .
//             db_escape($material_cost) . " WHERE stock_id=" . db_escape(
//                     $stock_id);
//     db_query($sql,
//             "The cost details for the inventory item could not be updated");
// }

function get_pack_order_packing($pack_order_id)
{
    $sql = "SELECT pkd.*, pkod.stock_id as for_stock_id, pkod.description as for_description
		FROM ".TB_PREF."packing_details pkd, ".TB_PREF."packing_order_details pkod
		WHERE pkod.pk_order_no=".db_escape($pack_order_id)." AND pkd.pk_order_detail_id = pkod.id";
    
    error_log(sprintf(_("YIS::pack_db.inc::get_pack_order_packing()::SQL:: %s "), $sql));
    return db_query($sql, "The pack order packing details could not be retrieved");
}
