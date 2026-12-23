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
 * YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
 * 07092017::Ticket#397: Associate Work Order with Sales Order
 * 30092017::Ticket#432: Move Work Flow requests from Trigger to code
 * 02102017::Ticket#437: Project Inquiry - Show correct progress %
 * 20112017::Ticket#477: Ability to enter required quantity of work order in batch work order
 * 27032018::Ticket#636: Deleting service/purchase/WO order not written to Audit Trail
 */


//--------------------------------------------------------------------------------------

function add_material_cost($stock_id, $qty, $date_, $advanced=false)
{
	$m_cost = 0;
    $result = get_bom($stock_id);
	while ($bom_item = db_fetch($result))
	{
		$standard_cost = get_standard_cost($bom_item['component']);
		$m_cost += ($bom_item['quantity'] * $standard_cost);
	}
	$bom_cost = $m_cost;
	
	$sql = "SELECT material_cost, labour_cost, overhead_cost FROM ".TB_PREF."stock_master WHERE stock_id = "
		.db_escape($stock_id);
	$result = db_query($sql);
	$myrow = db_fetch($result);
	$material_cost =  $myrow['material_cost'];
	
	if ($advanced)
	{
		//reduce overhead_cost and labour_cost from price as those will remain as is
		$m_cost = $m_cost - $myrow['labour_cost'] - $myrow['overhead_cost'];
	}
	
	$qoh = get_qoh_on_date($stock_id);
	$cost_adjust = false;
	if ($qoh < 0)
	{
		if ($qoh + $qty >= 0)
			$cost_adjust = true;
		$qoh = 0;
	}		
	if ($qoh + $qty != 0)	
		$material_cost = ($qoh * $material_cost + $qty * $m_cost) /	($qoh + $qty);
	
	if ($advanced && $cost_adjust) // new 2010-02-10
		adjust_deliveries($stock_id, $bom_cost, $date_);	
	
	$sql = "UPDATE ".TB_PREF."stock_master SET material_cost=".db_escape($material_cost)."
		    WHERE stock_id=".db_escape($stock_id);
	db_query($sql,"The cost details for the inventory item could not be updated");
}

function add_overhead_cost($stock_id, $qty, $date_, $costs, $adj_only=false)
{
	if ($qty != 0)
		$costs /= $qty;
	$sql = "SELECT overhead_cost FROM ".TB_PREF."stock_master WHERE stock_id = "
		.db_escape($stock_id);
	$result = db_query($sql);
	$myrow = db_fetch($result);
	$overhead_cost =  $myrow['overhead_cost'];
	$qoh = get_qoh_on_date($stock_id);
	if ($qoh < 0)
		$qoh = 0;
	if ($adj_only)
	{
		if ($qty != 0)
			$costs = $qty * $costs;
		if ($qoh>0)
			$overhead_cost = ($qoh * $overhead_cost + $costs) / $qoh;
		else // Journal Entry if QOH is 0/negative 
		{
			global $Refs;

			$id = get_next_trans_no(ST_JOURNAL);
			$ref = $Refs->get_next(ST_JOURNAL);
			
			$stock_gl_code = get_stock_gl_code($stock_id);
			$memo = "WO Overhead cost settlement JV for zero/negative respository of ".$stock_id;
			//Reverse the inventory effect if $qoh <=0
			add_gl_trans_std_cost(ST_JOURNAL, $id, $date_, 
				$stock_gl_code["inventory_account"],
				$stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'], $memo, 
				-$costs);
			//GL Posting to inventory adjustment account
			add_gl_trans_std_cost(ST_JOURNAL, $id, $date_, 
				$stock_gl_code["adjustment_account"],
				$stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'], $memo,
				$costs);
				
			add_audit_trail(ST_JOURNAL, $id, $date_);
			add_comments(ST_JOURNAL, $id, $date_, $memo);
			$Refs->save(ST_JOURNAL, $id, $ref);	
		}
	}
	else
	{		
		if ($qoh + $qty != 0)	
			$overhead_cost = ($qoh * $overhead_cost + $qty * $costs) /	($qoh + $qty);
	}
	$sql = "UPDATE ".TB_PREF."stock_master SET overhead_cost=".db_escape($overhead_cost)."
		WHERE stock_id=".db_escape($stock_id);
	db_query($sql,"The cost details for the inventory item could not be updated");
}

function add_labour_cost($stock_id, $qty, $date_, $costs, $adj_only=false)
{
	if ($qty != 0)
		$costs /= $qty;
	$sql = "SELECT labour_cost FROM ".TB_PREF."stock_master WHERE stock_id = "
		.db_escape($stock_id);
	$result = db_query($sql);
	$myrow = db_fetch($result);
	$labour_cost =  $myrow['labour_cost'];
	$qoh = get_qoh_on_date($stock_id);
	if ($qoh < 0)
		$qoh = 0;
	if ($adj_only)
	{
		if ($qty != 0)
			$costs = $qty * $costs;
		if ($qoh>0)
			$labour_cost = ($qoh * $labour_cost + $costs) / $qoh;	
		else // Journal Entry if QOH is 0/negative 
		{
			global $Refs;

			$id = get_next_trans_no(ST_JOURNAL);
			$ref = $Refs->get_next(ST_JOURNAL);
			
			$stock_gl_code = get_stock_gl_code($stock_id);
			$memo = "WO labour cost settlement JV for zero/negative respository of ".$stock_id;
			//Reverse the inventory effect if $qoh <=0
			add_gl_trans_std_cost(ST_JOURNAL, $id, $date_, 
				$stock_gl_code["inventory_account"],
				$stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'], $memo, 
				-$costs);
			//GL Posting to inventory adjustment account
			add_gl_trans_std_cost(ST_JOURNAL, $id, $date_, 
				$stock_gl_code["adjustment_account"],
				$stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'], $memo,
				$costs);
				
			add_audit_trail(ST_JOURNAL, $id, $date_);
			add_comments(ST_JOURNAL, $id, $date_, $memo);
			$Refs->save(ST_JOURNAL, $id, $ref);	
		}
	}
	else
	{		
		if ($qoh + $qty != 0)	
			$labour_cost = ($qoh * $labour_cost + $qty * $costs) /	($qoh + $qty);
	}	
	$sql = "UPDATE ".TB_PREF."stock_master SET labour_cost=".db_escape($labour_cost)."
		WHERE stock_id=".db_escape($stock_id);
	db_query($sql,"The cost details for the inventory item could not be updated");
}

function add_issue_cost($stock_id, $qty, $date_, $costs, $adj_only=false)
{
	if ($qty != 0)
		$costs /= $qty;
	$sql = "SELECT material_cost FROM ".TB_PREF."stock_master WHERE stock_id = "
		.db_escape($stock_id);
	$result = db_query($sql);
	$myrow = db_fetch($result);
	$material_cost =  $myrow['material_cost'];
	$qoh = get_qoh_on_date($stock_id);
	if ($qoh < 0)
		$qoh = 0;
	if ($adj_only)
	{
		if ($qty != 0)
			$costs = $qty * $costs;
		if ($qoh>0)
			$material_cost = $costs / $qoh;
		else // Journal Entry if QOH is 0/negative
		{
			global $Refs;

			$id = get_next_trans_no(ST_JOURNAL);
			$ref = $Refs->get_next(ST_JOURNAL);
			
			$stock_gl_code = get_stock_gl_code($stock_id);
			$memo = "WO Issue settlement JV for zero/negative respository of ".$stock_id;
			//Reverse the inventory effect if $qoh <=0
			add_gl_trans_std_cost(ST_JOURNAL, $id, $date_, 
				$stock_gl_code["inventory_account"],
				$stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'], $memo, 
				-$costs);
			//GL Posting to inventory adjustment account
			add_gl_trans_std_cost(ST_JOURNAL, $id, $date_, 
				$stock_gl_code["adjustment_account"],
				$stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'], $memo,
				$costs);
				
			add_audit_trail(ST_JOURNAL, $id, $date_);
			add_comments(ST_JOURNAL, $id, $date_, $memo);
			$Refs->save(ST_JOURNAL, $id, $ref);	
		}
	}
	else
	{
		if ($qoh + $qty != 0)	
			$material_cost = ($qty * $costs) /	($qoh + $qty);
	}	
	$sql = "UPDATE ".TB_PREF."stock_master SET material_cost=material_cost+"
		.db_escape($material_cost)
		." WHERE stock_id=".db_escape($stock_id);
	db_query($sql,"The cost details for the inventory item could not be updated");
}

//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
//06032017::Associate project
//07092017::Ticket#397: Associate Work Order with Sales Order
//30092017::Ticket#432: Move Work Flow requests from Trigger to code
function add_work_order($wo_ref, $loc_code, $units_reqd, $stock_id,
	$type, $dimension_id=0, $date_, $required_by, $memo_, $costs, $cr_acc, $labour, $cr_lab_acc, $sales_order_id=0)
{
	global $Refs;

	if (!($type == WO_ADVANCED))
	    return add_work_order_quick($wo_ref, $loc_code, $units_reqd, $stock_id, $type, $dimension_id, $date_, $memo_, $costs, $cr_acc, $labour, $cr_lab_acc, $sales_order_id);

	begin_transaction();
	$args = func_get_args();
	$args = (object)array_combine(array('wo_ref', 'loc_code', 'units_reqd', 'stock_id',
		'type', 'dimension_id', 'date_', 'required_by', 'memo_', 'costs', 'cr_acc', 'labour', 'cr_lab_acc', 'sales_order_id'), $args);
	$args->woid = 0;
	hook_db_prewrite($args, ST_WORKORDER);

	$date = date2sql($date_);
	$required = date2sql($required_by);

	$sql = "INSERT INTO ".TB_PREF."workorders (wo_ref, loc_code, units_reqd, dimension_id, stock_id,
		type, date_, required_by, created_by, created_at, sales_order_id)
    	VALUES (".db_escape($wo_ref).", ".db_escape($loc_code).", "
    	.db_escape($units_reqd).", ".db_escape($dimension_id).",".db_escape($stock_id).",
		".db_escape($type).", '$date', ".db_escape($required). "," .
            $_SESSION["wa_current_user"]->user . "," .
            "now(), ".db_escape($sales_order_id). ")";
    error_log(sprintf(_("YIS::work_order_db.inc::add_work_order()::SQL#***:: %s "), $sql));
	db_query($sql, "could not add work order");

	$woid = db_insert_id();

	add_wf_request(ST_WORKORDER, $woid, 0, $dimension_id);
	
	add_comments(ST_WORKORDER, $woid, $required_by, $memo_);

	$Refs->save(ST_WORKORDER, $woid, $wo_ref);
	add_audit_trail(ST_WORKORDER, $woid, $date_);

	$args->woid = $woid;
	hook_db_postwrite($args, ST_WORKORDER);
	commit_transaction();
	return $woid;
}

//--------------------------------------------------------------------------------------
//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
//06032017::Save project
//30092017::Ticket#432: Move Work Flow requests from Trigger to code
function update_work_order($woid, $loc_code, $units_reqd, $stock_id,
					$date_, $required_by, $memo_, $dimension_id=0)
{
	begin_transaction();
	$args = func_get_args();
	$args = (object)array_combine(array('woid', 'loc_code', 'units_reqd', 'stock_id',
		'date_', 'required_by', 'memo_', 'dimension_id'), $args);
	hook_db_prewrite($args, ST_WORKORDER);

	$date = date2sql($date_);
	$required = date2sql($required_by);

	$sql = "UPDATE ".TB_PREF."workorders SET dimension_id=".db_escape($dimension_id).", loc_code=".db_escape($loc_code).",
		units_reqd=".db_escape($units_reqd).", stock_id=".db_escape($stock_id).",
		required_by=".db_escape($required).", updated_by = " .$_SESSION["wa_current_user"]->user. ", updated_at = now(), 
		date_='$date'
		WHERE id = ".db_escape($woid);

	db_query($sql, "could not update work order");

	update_wf_request(ST_WORKORDER, $woid, ST_WF_OPEN, 0, $dimension_id);//30092017::Ticket#432: Move Work Flow requests from Trigger to code
	
	update_comments(ST_WORKORDER, $woid, null, $memo_);
	add_audit_trail(ST_WORKORDER, $woid, $date_, _("Updated."));

	hook_db_postwrite($args, ST_WORKORDER);
	commit_transaction();
}

//30092017::Ticket#432: Move Work Flow requests from Trigger to code
//27032018::Ticket#636: Deleting service/purchase/WO order not written to Audit Trail
function delete_work_order($woid)
{
	begin_transaction();
	hook_db_prevoid(ST_WORKORDER, $woid);

	// delete the work order requirements
	delete_wo_requirements($woid);

	// delete the actual work order
	$sql = "DELETE FROM ".TB_PREF."workorders WHERE id=".db_escape($woid);
	db_query($sql,"The work order could not be deleted");

	delete_wf_request(ST_WORKORDER, $woid);
	
	delete_comments(ST_WORKORDER, $woid);
	//add_audit_trail(ST_WORKORDER, $woid, $_POST['date_'], _("Canceled."));
	
	add_audit_trail(ST_WORKORDER, $woid, Today(), "Service Order Deleted", ST_AUDIT_DELETE);

	commit_transaction();
}

//--------------------------------------------------------------------------------------

function get_work_order($woid, $allow_null=false)
{
    $sql = "SELECT wo.*,st.description As StockItemName,l.location_name,
    		l.delivery_address,l.email, l.contact
		FROM ".TB_PREF."workorders wo, ".TB_PREF."stock_master st, ".TB_PREF."locations l
		WHERE st.stock_id=wo.stock_id
		AND	l.loc_code=wo.loc_code
		AND wo.id=".db_escape($woid)."
		GROUP BY wo.id";

    error_log(sprintf(_("YIS::work_orders_db.inc::get_work_order()::SQL:: %s "), $sql));
    
	$result = db_query($sql, "The work order issues could not be retrieved");

	if (!$allow_null && db_num_rows($result) == 0)
		display_db_error("Could not find work order $woid", $sql);

	return db_fetch($result);
}

//--------------------------------------------------------------------------------------

function work_order_has_productions($woid)
{
	$sql = "SELECT COUNT(*) FROM ".TB_PREF."wo_manufacture WHERE workorder_id=".db_escape($woid);
	$result = db_query($sql, "query work order for productions");

	$myrow = db_fetch_row($result);
	return ($myrow[0] > 0);
}


//--------------------------------------------------------------------------------------

function work_order_has_issues($woid)
{
	$sql = "SELECT COUNT(*) FROM ".TB_PREF."wo_issues WHERE workorder_id=".db_escape($woid);
	$result = db_query($sql, "query work order for issues");

	$myrow = db_fetch_row($result);
	return ($myrow[0] > 0);
}

//--------------------------------------------------------------------------------------

function work_order_has_payments($woid)
{
	$result = get_gl_wo_cost_trans($woid);

    return (db_num_rows($result) != 0);
}

//--------------------------------------------------------------------------------------

function release_work_order($woid, $releaseDate, $memo_)
{
	begin_transaction();

	$myrow = get_work_order($woid);
	$stock_id = $myrow["stock_id"];

	$date = date2sql($releaseDate);

	$sql = "UPDATE ".TB_PREF."workorders SET released_date='$date',
		released=1 WHERE id = ".db_escape($woid);
	db_query($sql, "could not release work order");

	// create Work Order Requirements based on the bom
	create_wo_requirements($woid, $stock_id);

	add_comments(ST_WORKORDER, $woid, $releaseDate, $memo_);
	add_audit_trail(ST_WORKORDER, $woid, $releaseDate,_("Released."));

	commit_transaction();
}

//--------------------------------------------------------------------------------------

function close_work_order($woid)
{
	$sql = "UPDATE ".TB_PREF."workorders SET closed=1 WHERE id = ".db_escape($woid);
	db_query($sql, "could not close work order");
}

//--------------------------------------------------------------------------------------

function work_order_is_closed($woid)
{
	$sql = "SELECT closed FROM ".TB_PREF."workorders WHERE id = ".db_escape($woid);
	$result = db_query($sql, "could not query work order");
	$row = db_fetch_row($result);
	return ($row[0] > 0);
}

//--------------------------------------------------------------------------------------

function work_order_update_finished_quantity($woid, $quantity, $force_close=0)
{
	$sql = "UPDATE ".TB_PREF."workorders SET units_issued = units_issued + ".db_escape($quantity).",
		closed = ((units_issued >= units_reqd) OR ".db_escape($force_close).")
		WHERE id = ".db_escape($woid);

	db_query($sql, "The work order issued quantity couldn't be updated");
}

//--------------------------------------------------------------------------------------

function void_work_order($woid)
{
	begin_transaction();
	hook_db_prevoid(ST_WORKORDER, $woid);

	$work_order = get_work_order($woid);
	if (!($work_order["type"] == WO_ADVANCED))
	{
		$sql = "UPDATE ".TB_PREF."workorders SET closed=1,units_reqd=0,units_issued=0 WHERE id = "
			.db_escape($woid);
		db_query($sql, "The work order couldn't be voided");

		// void all related stock moves
		void_stock_move(ST_WORKORDER, $woid);

		// void any related bank/gl trans
		void_bank_trans(ST_WORKORDER, $woid, true);

		// clear the requirements units received
		void_wo_requirements($woid);
	}
	else
	{
		// void everything inside the work order : issues, productions, payments
		$date = sql2date($work_order['date_']);
		
		$result = get_work_order_productions($woid); // check the produced quantity
		$qty = 0;
		while ($row = db_fetch($result))
		{
			void_work_order_produce($row['id']);
			
			//Post voided entry if not prevoided explicitly
			$void_entry = get_voided_entry(ST_MANURECEIVE, $row['id']);
			if ($void_entry)
				continue;
			$memo_ = _("Voiding Work Order Trans # ").$woid;
			add_audit_trail(ST_MANURECEIVE, $row['id'], today(), _("Voided.")."\n".$memo_);
			add_voided_entry(ST_MANURECEIVE, $row['id'], today(), $memo_);
		}

		$result = get_work_order_issues($woid);
		$cost = 0;
		$issue_no = 0;
		while ($row = db_fetch($result))
		{
			void_work_order_issue($row['issue_no']);
			
			//Post voided entry if not prevoided explicitly
			$void_entry = get_voided_entry(ST_MANUISSUE, $row['issue_no']);
			if ($void_entry)
				continue;
			$memo_ = _("Voiding Work Order Trans # ").$woid;
			add_audit_trail(ST_MANUISSUE, $row['issue_no'], today(), _("Voided.")."\n".$memo_);
			add_voided_entry(ST_MANUISSUE, $row['issue_no'], today(), $memo_);				
		}

		//Adust avg labour cost
		$cost = get_gl_wo_cost($woid, WO_LABOUR); 
		if ($cost != 0)
			add_labour_cost($work_order['stock_id'], 1, $date, -$cost, true);
			
		//Adust avg overhead cost
		$cost = get_gl_wo_cost($woid, WO_OVERHEAD); 
		if ($cost != 0)
			add_overhead_cost($work_order['stock_id'], 1, $date, -$cost, true);
		
		$sql = "UPDATE ".TB_PREF."workorders SET closed=1,units_reqd=0,units_issued=0 WHERE id = "
			.db_escape($woid);
		db_query($sql, "The work order couldn't be voided");

		// void all related stock moves
		void_stock_move(ST_WORKORDER, $woid);

		// void any related bank/gl trans
		void_bank_trans(ST_WORKORDER, $woid, true);

		// clear the requirements units received
		void_wo_requirements($woid);
	}
	commit_transaction();
}

//06032017::Show project
//25032017::Ticket#210-Filter by project
//25032017::Ticket219-Show UOM for quantity in Work Order Entry and Search Work Orders
//27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column(Applying for WO as well)
function get_sql_for_work_orders($outstanding_only, $all_items)
{
	//Comment::YIS::Added::06052014::Add Category
	$sql = "SELECT
		workorder.id,
		workorder.wo_ref,
		workorder.type,
	        workorder.dimension_id,workorder.sales_order_id,
		location.location_name,
		item.description,
		category.description as category, 
		workorder.units_reqd,
		workorder.units_issued,
	        item.units,
		workorder.date_,
		workorder.required_by,
		workorder.released_date,
		workorder.closed,
		workorder.released,
		workorder.stock_id,
		unit.decimals
		FROM ".TB_PREF."workorders as workorder,"
			.TB_PREF."stock_master as item,"
			.TB_PREF."item_units as unit,"
			.TB_PREF."locations as location,"
			.TB_PREF."stock_category as category";
	
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
	   $sql .= "," .TB_PREF."dimensions as dim ";
    }
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
        $sql .= "," .TB_PREF."sales_orders as so ";
    }
    
			
	$sql .= " WHERE workorder.stock_id=item.stock_id 
			AND workorder.loc_code=location.loc_code
			AND category.category_id=item.category_id
			AND item.units=unit.abbr";

	if (check_value('OpenOnly') || $outstanding_only != 0)
	{
		$sql .= " AND workorder.closed=0";
	}

	if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != $all_items)
	{
		$sql .= " AND workorder.loc_code=".db_escape($_POST['StockLocation']);
	}
	
	//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
	if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
	    $sql .= " AND dim.id = workorder.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
	}
	
	if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
	    $sql .= " AND so.order_no = workorder.sales_order_id AND so.reference LIKE ".db_escape('%' . $_POST['sales_ref']. '%');
	}
	

	if (isset($_POST['OrderNumber']) && $_POST['OrderNumber'] != "")
	{
		$sql .= " AND workorder.wo_ref LIKE ".db_escape('%'.$_POST['OrderNumber'].'%');
	}

	if (isset($_POST['SelectedStockItem']) && $_POST['SelectedStockItem'] != $all_items)
	{
		$sql .= " AND workorder.stock_id=".db_escape($_POST['SelectedStockItem']);
	}

	if (isset($_POST['dimension_id']) && $_POST['dimension_id'] != $all_items)
	{
	    $sql .= " AND workorder.dimension_id=".db_escape($_POST['dimension_id']);
	}
	
	if (check_value('OverdueOnly'))
	{
		$Today = date2sql(Today());

		$sql .= " AND workorder.required_by < '$Today' ";
	}
	error_log(sprintf(_("YIS::work_orders_db.inc::get_sql_for_work_orders()::SQL:: %s "), $sql));
	return $sql;
}

function get_sql_for_where_used()
{
	$sql = "SELECT 
			bom.parent,
			workcentre.name As WorkCentreName,
			location.location_name,
			bom.quantity,
			parent.description
			FROM ".TB_PREF."bom as bom, "
				.TB_PREF."stock_master as parent, "
				.TB_PREF."workcentres as workcentre, "
				.TB_PREF."locations as location
			WHERE bom.parent = parent.stock_id 
				AND bom.workcentre_added = workcentre.id
				AND bom.loc_code = location.loc_code
				AND bom.component=".db_escape($_POST['stock_id']);
	return $sql;			
}
//--------------------------------------------------------------------------------------
function get_gl_wo_cost($woid, $cost_type)
{
	$cost = 0;
	$result = get_gl_wo_cost_trans($woid, $cost_type);
	while ($row = db_fetch($result))
		$cost += -$row['amount'];
	return $cost;	
}

function get_work_orders_view_by_project($project_id, $trans_type, $from='', $to='')
{
    $sql = "SELECT
		workorder.id,
		workorder.wo_ref,
		workorder.type,
	        workorder.dimension_id,
		location.location_name,
		item.description,item.units,
		category.description as category,
		workorder.units_reqd,
		workorder.units_issued,
		workorder.date_,
		workorder.required_by,
		workorder.released_date,
		workorder.closed,
		workorder.released,
		workorder.stock_id,
		unit.decimals
		FROM ".TB_PREF."workorders as workorder,"
		        .TB_PREF."stock_master as item,"
		                .TB_PREF."item_units as unit,"
		                        .TB_PREF."locations as location,"
		                                .TB_PREF."stock_category as category
		WHERE workorder.stock_id=item.stock_id
			AND workorder.loc_code=location.loc_code
			AND category.category_id=item.category_id
			AND item.units=unit.abbr";
    
        if (isset($from) && strlen($from) > 0) {
            $data_after = date2sql($from);
            $sql .= " AND workorder.date_ >= '$data_after'";
        }
        if (isset($to) && strlen($to)) {
            $date_before = date2sql($to);
            $sql .= " AND workorder.date_ <= '$date_before'";
        }
        
        $sql .= " AND workorder.dimension_id = " . db_escape($project_id);
		                                
        error_log(sprintf(_("YIS::work_orders_db.inc::get_work_orders_view_by_project()::SQL#***:: %s "), $sql));
        return db_query($sql, "could not query work order");
        
        return $sql;
}

//02102017::Ticket#437: Project Inquiry - Show correct progress %
function get_work_order_details_by_dimension($dimension_id, $stock_code=0)
{
    $sql = "SELECT
		worder.stock_id, Sum(line.quantity) as produced_quantity
		FROM "
            .TB_PREF."workorders as worder, "
                    .TB_PREF."wo_manufacture as line
		WHERE worder.id = line.workorder_id";
                    $sql .= " AND worder.dimension_id = " . db_escape($dimension_id);
                    
                    if ($stock_code != 0) {
                        $sql .= " AND worder.stock_id = " . db_escape($stock_code);
                    }
                    $sql .= " GROUP BY stock_id";
                    error_log(sprintf(_("YIS::work_orders_db.inc::get_work_order_details_by_dimension()::SQL:: %s "),$sql));
                    $result = db_query($sql, "Work Order details cannot be retrieved");
                    return $result;
}


//25042017-Ticket#254-Project checklist
//Get the quantitiy receieved for an item assocaited with a project
function get_wo_production_quantity($dim_id, $stock_code) {
    $sql = "SELECT quantity FROM ".TB_PREF."wo_manufacture wom, ".TB_PREF."workorders wo
           WHERE wom.workorder_id = wo.id AND wo.dimension_id = ".db_escape($dim_id) . " AND wo.stock_id = ".db_escape($stock_code);
     
    error_log(sprintf(_("$$$$$$$$$$$$$$$YIS::po_db.inc::get_wo_production_quantity()::SQL:: %s "), $sql));
    $quantity = 0;
    $result = db_query($sql, "could not get availabile quantity from work order");
    
    while ($row = db_fetch($result))
        $quantity += $row['quantity'];
    return $quantity;

}

//10102017::Ticket#429: Sales Order detailed inquiry similar to Dimension inquiry
function get_wo_details_for_sales_order($sales_order, $item_code=0)
{
    $sql = "SELECT wo.id as woid, wo.date_ as wodate, wo.*, wom.*, Sum(wo.units_reqd) as wo_quantity, Sum(wom.quantity) as produced_quantity FROM ".TB_PREF."workorders wo
            LEFT JOIN ".TB_PREF."wo_manufacture wom ON wom.workorder_id = wo.id
           WHERE wo.sales_order_id = ".db_escape($sales_order);
    
    if ($item_code > 0)
        $sql .= " AND wo.stock_id = ".db_escape($item_code);
    
    $sql .= " GROUP BY wo.id";
    
    error_log(sprintf(_("$$$$$$$$$$$$$$$YIS::work_orders_db.inc::get_wo_details_for_sales_order()::SQL:: %s "), $sql));
    return db_query($sql, "could not get work order details for Sales Order");
}

//20112017::Ticket#???: Ability to enter required quantity of work order in batch work order
function get_wo_quantity_for_sales_order($sales_order, $item_code=0)
{
    $sql = "SELECT Sum(wo.units_reqd) as wo_quantity FROM ".TB_PREF."workorders wo
           WHERE wo.sales_order_id = ".db_escape($sales_order);
    
    if ($item_code > 0)
        $sql .= " AND wo.stock_id = ".db_escape($item_code);
        
        $sql .= " GROUP BY wo.stock_id";
        
        error_log(sprintf(_("$$$$$$$$$$$$$$$YIS::work_orders_db.inc::get_wo_details_for_sales_order()::SQL:: %s "), $sql));
        $result =  db_query($sql, "could not get work order details for Sales Order");
        $row = db_fetch($result);
        return $row[0];
}

?>