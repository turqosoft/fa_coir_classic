<?php
/*
 * Created on Sep 9, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */

$TB_PREF = "0_";

 include_once("connect_db.inc");

function get_global_connection($db_name)
{
	//global $db;

	$host = "localhost";
	$dbuser = "root";
	$dbpwd = "kalyani";

	$db = mysql_connect($host, $dbuser, $dbpwd);
		mysql_select_db($db_name, $db);
	return $db;
}

function get_categories_coir($db)
{
	$sql = "SELECT c.* FROM categories c";

	return db_query($db, $sql, "could not get stock categories");
}

function get_categories_items_coir($db, $category_id)
{
	$sql = "SELECT ci.* FROM categories_items ci where cat_id = '".$category_id ."'";
	//echo("<br>");
	//echo("Get Categorie Items from COIR ::: " . $sql);

	return db_query($db, $sql, "could not get stock categories items");
}


function get_item_categories($db)
{
	$sql = "SELECT c.* FROM 0_stock_category c";

	return db_query($db, $sql, "could not get stock categories");
}

 function get_category_name($db, $id)
{
	$sql = "SELECT description FROM 0_stock_category WHERE category_id=".db_escape($id);

	$result = db_query($db, $sql, "could not get sales type");

	//$row = db_fetch_row($result);

	$row = mysql_fetch_row($result);
	return $row[0];
}

function add_item_category($db, $description, $tax_type_id, $sales_account,
	$cogs_account, $inventory_account, $adjustment_account, $assembly_account,
	$units, $package, $mb_flag, $dim1, $dim2, $no_sale)
{
	$sql = "INSERT INTO 0_stock_category (description, dflt_tax_type,
			dflt_units, dflt_package, dflt_mb_flag, dflt_sales_act, dflt_cogs_act,
			dflt_inventory_act, dflt_adjustment_act, dflt_assembly_act,
			dflt_dim1, dflt_dim2, dflt_no_sale)
		VALUES ("
		.db_escape($description).","
		.db_escape($tax_type_id).","
		.db_escape($units).","
		.db_escape($package).","//Added line
		.db_escape($mb_flag).","
		.db_escape($sales_account).","
		.db_escape($cogs_account).","
		.db_escape($inventory_account).","
		.db_escape($adjustment_account).","
		.db_escape($assembly_account).","
		.db_escape($dim1).","
		.db_escape($dim2).","
		.db_escape($no_sale).")";

	db_query($sql,"an item category could not be added");
}

//Updated by Rosh - 21072013, added packages
function add_item($stock_id, $description, $long_description, $category_id,
	$tax_type_id, $units, $packages, $mb_flag,	$sales_account, $inventory_account,
	$cogs_account, $adjustment_account,	$assembly_account, $dimension_id,
	$dimension2_id, $no_sale, $editable)
{
	$sql = "INSERT INTO ".TB_PREF."stock_master (stock_id, description, long_description, category_id,
		tax_type_id, units, packages, mb_flag, sales_account, inventory_account, cogs_account,
		adjustment_account, assembly_account, dimension_id, dimension2_id, no_sale, editable)
		VALUES (".db_escape($stock_id).", ".db_escape($description).", ".db_escape($long_description).",
		".db_escape($category_id).", ".db_escape($tax_type_id).", "
		.db_escape($units).", ".db_escape($packages).", ".db_escape($mb_flag).",
		".db_escape($sales_account).", ".db_escape($inventory_account)
		.", ".db_escape($cogs_account).",".db_escape($adjustment_account)
		.", ".db_escape($assembly_account).", "
		.db_escape($dimension_id).", ".db_escape($dimension2_id).","
		.db_escape($no_sale).","
		.db_escape($editable).")";

	db_query($sql, "The item could not be added");

	$sql = "INSERT INTO ".TB_PREF."loc_stock (loc_code, stock_id)
		SELECT ".TB_PREF."locations.loc_code, ".db_escape($stock_id)
		." FROM ".TB_PREF."locations";

	db_query($sql, "The item locstock could not be added");

	add_item_code($stock_id, $stock_id, $description, $category_id, 1, 0);
}

function add_item_code($item_code, $stock_id, $description, $category, $qty, $foreign=0)
{
	$sql = "INSERT INTO ".TB_PREF."item_codes
			(item_code, stock_id, description, category_id, quantity, is_foreign)
			VALUES( ".db_escape($item_code).",".db_escape($stock_id).",
	  		".db_escape($description).",".db_escape($category)
	  		.",".db_escape($qty).",".db_escape($foreign).")";

	db_query($sql,"an item code could not be added");
}

?>
