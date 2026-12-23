<?php
/**********************************************************************
    Copyright (C) YIS.
    19042016::Added hscode to the query in get_customer_trans_details(..)
***********************************************************************/
//----------------------------------------------------------------------------------------

//YIS::Modified::24082013, added packages
//YIS::Modified::18092013, Modified the query to include stock_category.description
//YIS::Modified::19042016::Added hscode to the query
//26032017::Ticket#207:Ability to select package in sales transactions
function get_customer_trans_details($debtor_trans_type, $debtor_trans_no)
{
if (!is_array($debtor_trans_no))
	$debtor_trans_no = array( 0=>$debtor_trans_no );

	$sql = "SELECT ".TB_PREF."debtor_trans_details.*,
		".TB_PREF."debtor_trans_details.unit_price+".TB_PREF."debtor_trans_details.unit_tax AS FullUnitPrice,
		".TB_PREF."debtor_trans_details.description As StockDescription,
		".TB_PREF."stock_master.units, ".TB_PREF."stock_master.mb_flag, 
		        ".TB_PREF."stock_category.description AS category_description, ".TB_PREF."stock_category.hscode
		FROM ".TB_PREF."debtor_trans_details, ".TB_PREF."stock_master, ".TB_PREF."stock_category
		WHERE (";

	$tr=array();
	foreach ($debtor_trans_no as $trans_no)
		$tr[] = 'debtor_trans_no='.db_escape($trans_no);

	$sql .= implode(' OR ', $tr);


	$sql.=	") AND debtor_trans_type=".db_escape($debtor_trans_type)."
		AND ".TB_PREF."stock_master.stock_id=".TB_PREF."debtor_trans_details.stock_id AND ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id
		ORDER BY id";
	error_log(sprintf(_("YIS::cust_trans_details_db.inc::get_customer_trans_details()::: SQL:: %s"), $sql));
	return db_query($sql, "The debtor transaction detail could not be queried");
}

//----------------------------------------------------------------------------------------

//YIS::Modified::24082013 added $pack_quantity
function void_customer_trans_details($type, $type_no)
{
	$sql = "UPDATE ".TB_PREF."debtor_trans_details SET quantity=0, package_quantity=0, unit_price=0,
		unit_tax=0, discount_percent=0, standard_cost=0, src_id=0
		WHERE debtor_trans_no=".db_escape($type_no)."
		AND debtor_trans_type=".db_escape($type);

	db_query($sql, "The debtor transaction details could not be voided");

	// clear the stock move items
	void_stock_move($type, $type_no);
}
//----------------------------------------------------------------------------------------
//YIS::Modified::24082013::Added $pack_quantity
//YIS::Modified::11092014::Added marks
//26032017::Ticket#207:Ability to select package in sales transactions
function write_customer_trans_detail_item($debtor_trans_type, $debtor_trans_no, $stock_id, $description,
	$quantity, $pack_quantity, $unit_price, $unit_tax, $discount_percent, $std_cost, $marks, $src_id, $line_id=0, $packages='')
{
	if ($line_id!=0)
		$sql = "UPDATE ".TB_PREF."debtor_trans_details SET
			stock_id=".db_escape($stock_id).",
			description=".db_escape($description).",
			quantity=$quantity,
			package_quantity=$pack_quantity,
			unit_price=$unit_price,
			unit_tax=$unit_tax,
			discount_percent=$discount_percent,
			standard_cost=$std_cost,
			marks=".db_escape($marks).", packages=".db_escape($packages).",
			src_id=".db_escape($src_id)." WHERE
			id=".db_escape($line_id);
	else
			$sql = "INSERT INTO ".TB_PREF."debtor_trans_details (debtor_trans_no,
				debtor_trans_type, stock_id, description, quantity, package_quantity, unit_price,
				unit_tax, discount_percent, standard_cost, marks, src_id, packages)
			VALUES (".db_escape($debtor_trans_no).", ".db_escape($debtor_trans_type).", ".db_escape($stock_id).
			", ".db_escape($description).",
				$quantity, $pack_quantity, $unit_price, $unit_tax,
				$discount_percent, $std_cost, ".db_escape($marks).",".db_escape($src_id).",".db_escape($packages).")";
    error_log(sprintf(_("YIS::cust_trans_details_db.inc::write_customer_trans_detail_item()::SQL:: %s "), $sql));
	db_query($sql, "The debtor transaction detail could not be written");
}

?>