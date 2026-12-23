<?php
/*
 * Created on Sep 9, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */

 include_once("load_category_item.php");

echo '<p>Migrating Data From Coir DB to Accounts DB</p>';

	$host = "localhost";
	$dbuser = "root";
	$dbpwd = "kalyani";

	$db_coir = mysql_connect($host, $dbuser, $dbpwd);
	mysql_select_db("coir", $db_coir);

	$db_front = mysql_connect($host, $dbuser, $dbpwd, true);
	mysql_select_db("frontacc_coir", $db_front);

	$categories_count = 0;
	$items_count = 0;

	echo("<table border='1'>");
	echo("<tr><th>category_id</th><th>description</th><th>stock_id</th><th>item description</th></tr>");

	$db_categories_coir_result = get_categories_coir($db_coir);
	if ($db_categories_coir_result) {
      while($row = mysql_fetch_array($db_categories_coir_result)) {
      	$categories_count = $categories_count + 1;

		//echo("Adding Category :::: " . $row["cat_name"]); echo("<br>");
       	$add_result = add_item_category_local($db_front, $row["cat_name"], 1, "4010", "5010", "1510", "5040", "1530", $row["unit_code"], $row["pkg_unit"], "M", 0, 0, 0);

        if ($add_result) {
			//			echo("Adding Category :::: " . $row["cat_name"]);
			//		echo("<br>");
        } else {
        	echo mysql_error();
        }

       	$last_insert_id = db_insert_id($db_front);
       	//echo("<br>");
		//echo ("Last Insert ID for " . $row["cat_name"] . ":::" . $last_insert_id);
		//echo("<br>");


		$db_categories_items_coir_result = get_categories_items_coir($db_coir, $row["cat_id"]);
		if ($db_categories_items_coir_result)
		{
			//echo("<br>");
			//echo("Total Item from Coir :::: " . mysql_num_rows($db_categories_items_coir_result));
			//echo("<br>");
			while($row_item = mysql_fetch_array($db_categories_items_coir_result))
			{
				$items_count = $items_count + 1;
				echo("<tr><td>" . $last_insert_id . "</td><td>" . $row["cat_name"] . "</td><td>" . $items_count + 5000 . "</td><td>" . $row_item["item_name"] . "</td></tr>");
				//echo("<br>");
				//echo("Adding Item :::: " .  $items_count + 5000 . "::" . $row_item["item_name"] . "::" . $row_item["item_description"]);
				//echo("<br>");
				$add_item_result = add_item_local($db_front, $items_count + 5000, $row_item["item_name"], $row_item["item_description"], $last_insert_id,
									1, $row["unit_code"], $row["pkg_unit"], 'M', '4010', '1540', '5010', '5040', '1530', 0, 0, 0, 0);
		        if ($add_item_result) {
					//echo("Adding Item :::: " . $row_item["cat_item_id"] . "::" . $row_item["item_name"] . "::" . $row_item["item_description"]);
					//echo("<br>");
		        } else {
		        	echo mysql_error();
		        	//exit;
		        }
			}
		} else
		{
			echo mysql_error();
			exit;
		}

      }
	}
    else {
      echo mysql_error();
      exit;
    }
    echo("</table>");

    		echo "<br><br><br><br>";
    		echo("Total Categories : " . $categories_count);
    		echo("Total Items      : " . $items_count);





function get_db_connection($db_name)
{
	$host = "localhost";
	$dbuser = "root";
	$dbpwd = "kalyani";

	$db = mysql_connect($host, $dbuser, $dbpwd);
		mysql_select_db($db_name, $db);
	return $db;
}

function db_query_local($db, $sql, $err_msg=null)
{
	$result = mysql_query($sql, $db);
	return $result;
}

function add_item_category_local($db, $description, $tax_type_id, $sales_account,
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
	//echo("<br>");
	//echo("Add Category SQL ::: " . $sql);
	return db_query($db, $sql,"an item category could not be added");
}

//Updated by Rosh - 21072013, added packages
function add_item_local($db, $stock_id, $description, $long_description, $category_id,
	$tax_type_id, $units, $packages, $mb_flag,	$sales_account, $inventory_account,
	$cogs_account, $adjustment_account,	$assembly_account, $dimension_id,
	$dimension2_id, $no_sale, $editable)
{
	$sql = "INSERT INTO 0_stock_master (stock_id, description, long_description, category_id,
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
	//echo("<br>");
	//echo("Add Item SQL ::: " . $sql);
	db_query($db, $sql, "The item could not be added");

	$sql = "INSERT INTO 0_loc_stock (loc_code, stock_id)
		SELECT 0_locations.loc_code, ".db_escape($stock_id)
		." FROM 0_locations";

	db_query($db, $sql, "The item locstock could not be added");

	//echo("<br>");
	//echo("Add loc_stock SQL ::: " . $sql);
	add_item_code_local($db, $stock_id, $stock_id, $description, $category_id, 1, 0);
}

function add_item_code_local($db, $item_code, $stock_id, $description, $category, $qty, $foreign=0)
{
	$sql = "INSERT INTO 0_item_codes
			(item_code, stock_id, description, category_id, quantity, is_foreign)
			VALUES( ".db_escape($item_code).",".db_escape($stock_id).",
	  		".db_escape($description).",".db_escape($category)
	  		.",".db_escape($qty).",".db_escape($foreign).")";

	//echo("<br>");
	//echo("Add item_codes SQL ::: " . $sql);
	db_query($db, $sql,"an item code could not be added");
}

?>
