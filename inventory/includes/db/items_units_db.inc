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
 * 03112017::Ticket#462: Enhance product configuration to use any unit for length/width and auto calculate size from it
 * 13022019::Ticket#948: Payroll Implementation
 */
function write_item_unit($selected, $abbr, $description, $decimals)
{
    if($selected!='')
		$sql = "UPDATE ".TB_PREF."item_units SET
	 	abbr = ".db_escape($abbr).",
	 	name = ".db_escape($description).",
	 	decimals = ".db_escape($decimals)."
        	WHERE abbr = ".db_escape($selected);
    else
		$sql = "INSERT INTO ".TB_PREF."item_units
			(abbr, name, decimals) VALUES( ".db_escape($abbr).",
	  		".db_escape($description).", ".db_escape($decimals).")";

	db_query($sql,"an item unit could not be updated");
}

function delete_item_unit($unit)
{
	$sql="DELETE FROM ".TB_PREF."item_units WHERE abbr=".db_escape($unit);

	db_query($sql,"an unit of measure could not be deleted");
}

function get_item_unit($unit)
{
	$sql="SELECT * FROM ".TB_PREF."item_units WHERE abbr=".db_escape($unit);

	$result = db_query($sql,"an unit of measure could not be retrieved");

	return db_fetch($result);
}

function get_unit_descr($unit)
{
	$sql = "SELECT description FROM ".TB_PREF."item_units WHERE abbr=".db_escape($unit);

	$result = db_query($sql, "could not unit description");

	$row = db_fetch_row($result);
	return $row[0];
}

function item_unit_used($unit) {
	$sql= "SELECT COUNT(*) FROM ".TB_PREF."stock_master WHERE units=".db_escape($unit);
	$result = db_query($sql, "could not query stock master");
	$myrow = db_fetch_row($result);
	return ($myrow[0] > 0);
}

function get_all_item_units($all=false) {
    $sql = "SELECT * FROM ".TB_PREF."item_units";
	if (!$all) $sql .= " WHERE !inactive";
	$sql .= " ORDER BY name";
    return  db_query($sql, "could not get stock categories");
}
// 2008-06-15. Added Joe Hunt to get a measure of unit by given stock_id
function get_unit_dec($stock_id)
{
	$sql = "SELECT decimals FROM ".TB_PREF."item_units,	".TB_PREF."stock_master
		WHERE abbr=units AND stock_id=".db_escape($stock_id)." LIMIT 1";
	$result = db_query($sql, "could not get unit decimals");

	$row = db_fetch_row($result);
	return $row[0];
}

//Comment::Rosh::Add::02102013
function get_package_unit_dec($stock_id)
{
	$sql = "SELECT decimals FROM ".TB_PREF."item_units,	".TB_PREF."stock_master
		WHERE abbr=packages AND stock_id=".db_escape($stock_id)." LIMIT 1";
	$result = db_query($sql, "could not get unit decimals");

	$row = db_fetch_row($result);
	return $row[0];
}

//03112017::Ticket#462: Enhance product configuration to use any unit for length/width and auto calculate size from it
function get_conversion_factor($from_uom, $to_munit)
{
    $sql = "SELECT multiplier FROM ".TB_PREF."uomconverter
		WHERE from_uom =".db_escape($from_uom)." AND to_uom = ".db_escape($to_munit);
    //error_log(sprintf(_("YIS::items_units_db.inc::get_conversion_factor()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not get unit conversion factor");
    
    $row = db_fetch_row($result);
    return $row[0];
}

//13022019::Ticket#948: Payroll Implementation
function get_mapped_conversion_factor($from_map_uom, $to_map_uom)
{
    $sql = "SELECT multiplier FROM ".TB_PREF."uom_map
		WHERE from_uom =".db_escape($from_map_uom)." AND to_uom = ".db_escape($to_map_uom);
    //error_log(sprintf(_("YIS::items_units_db.inc::get_conversion_factor()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not get unit conversion factor");
    
    $row = db_fetch_row($result);
    return $row[0];
}

?>