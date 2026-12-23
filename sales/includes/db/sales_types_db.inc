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
function add_sales_type($name, $tax_included, $factor)
{
	$sql = "INSERT INTO ".TB_PREF."sales_types (sales_type,tax_included,factor) VALUES (".db_escape($name).","
		.db_escape($tax_included).",".db_escape($factor).")";
	db_query($sql, "could not add sales type");
}

function update_sales_type($id, $name, $tax_included, $factor)
{

	$sql = "UPDATE ".TB_PREF."sales_types SET sales_type = ".db_escape($name).",
	tax_included =".db_escape($tax_included).", factor=".db_escape($factor)." WHERE id = ".db_escape($id);

	db_query($sql, "could not update sales type");
}

function get_all_sales_types($all=false)
{
	$sql = "SELECT * FROM ".TB_PREF."sales_types";
	if (!$all)
		$sql .= " WHERE !inactive";

	return db_query($sql, "could not get all sales types");
}

function get_sales_type($id)
{
	$sql = "SELECT * FROM ".TB_PREF."sales_types WHERE id=".db_escape($id);

	$result = db_query($sql, "could not get sales type");

	return db_fetch($result);
}

function get_sales_type_name($id)
{
	$sql = "SELECT sales_type FROM ".TB_PREF."sales_types WHERE id=".db_escape($id);

	$result = db_query($sql, "could not get sales type");

	$row = db_fetch_row($result);
	return $row[0];
}

function delete_sales_type($id)
{
	$sql="DELETE FROM ".TB_PREF."sales_types WHERE id=".db_escape($id);
	db_query($sql,"The Sales type record could not be deleted");

	$sql ="DELETE FROM ".TB_PREF."prices WHERE sales_type_id=".db_escape($id);
	db_query($sql,"The Sales type prices could not be deleted");
}

//Comment::Rosh::Add::26012014
function get_sales_type_next_reference($sales_type)
{
	$sql = "SELECT next_ref FROM ".TB_PREF."sales_types WHERE id=".db_escape($sales_type);

	$result = db_query($sql, "could not get next referenc");

	$row = db_fetch_row($result);
	return $row[0];
}

//Comment::Rosh::Add::26012014
function save_sales_type_next_reference($sales_type)
{
	$sql = "UPDATE ".TB_PREF."sales_types SET next_ref = next_ref + 1 WHERE id=".db_escape($sales_type);

	db_query($sql, "could not update next referenc");
}

//Comment::Rosh::Add::07032014
function get_sales_type_del_next_reference($sales_type)
{
	$sql = "SELECT delivery_next_ref FROM ".TB_PREF."sales_types WHERE id=".db_escape($sales_type);

	$result = db_query($sql, "could not get delivery next referenc");

	$row = db_fetch_row($result);
	return $row[0];
}

//Comment::Rosh::Add::07032014
function save_sales_type_del_next_reference($sales_type)
{
	$sql = "UPDATE ".TB_PREF."sales_types SET delivery_next_ref = delivery_next_ref + 1 WHERE id=".db_escape($sales_type);

	db_query($sql, "could not update delivery next referenc");
}

?>