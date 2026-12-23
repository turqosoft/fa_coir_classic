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
 * 01032019::Ticket#1033: Use mysqli instead of mysql connection handling
 */
function set_global_connection($db, $company=-1)
{
	global $transaction_level, $db_connections;

	cancel_transaction(); // cancel all aborted transactions if any
	$transaction_level = 0;

	if ($company == -1)
		$company = $_SESSION["wa_current_user"]->company;

	$_SESSION["wa_current_user"]->cur_con = $company;

	$connection = $db_connections[$company];

	$db = mysqli_connect($connection["host"], $connection["dbuser"], $connection["dbpassword"]);
		mysqli_select_db($connection["dbname"], $db);
	return $db;
}

$db_duplicate_error_code = 1062;

//DB wrapper functions to change only once for whole application

function db_query($db, $sql, $err_msg=null)
{
	global $show_sql, $sql_trail, $select_trail, $go_debug, $sql_queries, $Ajax,
		$db_connections, $db_last_inserted_id;

	// set current db prefix
	//$cur_prefix = $db_connections[$_SESSION["wa_current_user"]->cur_con]['tbpref'];
	//$sql = str_replace(TB_PREF, $cur_prefix, $sql);

	$result = mysqli_query($sql, $db);

//	if($sql_trail) {
//		$db_last_inserted_id = mysql_insert_id($db);	// preserve in case trail insert is done
//		if ($select_trail || (strstr($sql, 'SELECT') === false)) {
//			mysql_query(
//			"INSERT INTO ".$cur_prefix."sql_trail
//				(`sql`, `result`, `msg`)
//				VALUES(".db_escape($sql).",".($result ? 1 : 0).",
//				".db_escape($err_msg).")", $db);
//		}
//	}

//	if ($err_msg != null || $go_debug) {
//		$exit = $err_msg != null;
//		if (function_exists('xdebug_call_file'))
//			check_db_error('<br>At file '.xdebug_call_file().':'.xdebug_call_line().':<br>'.$err_msg, $sql, $exit);
//		else
//			check_db_error($err_msg, $sql, $exit);
//	}
	return $result;
}

function check_db_error($db, $msg, $sql_statement, $exit_if_error=true, $rollback_if_error=true)
{
	global $go_debug;
	$db_error = db_error_no($db);

	if ($db_error != 0)
	{

		if ($rollback_if_error)
		{
		  $rollback_result = db_query($db, "rollback");
		}
	}
	return $db_error;
}


function db_fetch_row ($result)
{
	return mysqli_fetch_row($result);
}

function db_fetch_assoc ($result)
{

	return mysqli_fetch_assoc($result);
}

function db_fetch ($result)
{

	return mysqli_fetch_array($result);
}

function db_seek (&$result,$record)
{
	return mysqli_data_seek($result, $record);
}

function db_free_result ($result)
{
	if ($result)
		mysqli_free_result($result);
}

function db_num_rows ($result)
{
	return mysqli_num_rows($result);
}

function db_num_fields ($result)
{
	return mysqli_num_fields($result);
}

function db_escape($value = "", $nullify = false)
{
	$value = @html_entity_decode($value, ENT_QUOTES, "iso-8859-1");
	$value = @htmlspecialchars($value, ENT_QUOTES, "iso-8859-1");

  	//reset default if second parameter is skipped
	$nullify = ($nullify === null) ? (false) : ($nullify);

  	//check for null/unset/empty strings
	if ((!isset($value)) || (is_null($value)) || ($value === "")) {
		$value = ($nullify) ? ("NULL") : ("''");
	} else {
		if (is_string($value)) {
      		//value is a string and should be quoted; determine best method based on available extensions
			if (function_exists('mysql_real_escape_string')) {
		  		$value = "'" . mysql_real_escape_string($value) . "'";
			} else {
			  $value = "'" . mysql_escape_string($value) . "'";
			}
		} else if (!is_numeric($value)) {
			//value is not a string nor numeric
			display_error("ERROR: incorrect data type send to sql query");
			echo '<br><br>';
			exit();
		}
	}
	return $value;
}

function db_error_no ($db)
{
	return mysqli_errno($db);
}

function db_error_msg($conn)
{
	return mysqli_error($conn);
}

function db_insert_id($db)
{
	global $db_last_inserted_id, $sql_trail;

	return $sql_trail ? $db_last_inserted_id : mysql_insert_id($db);
}

function db_num_affected_rows($db)
{
	return mysqli_affected_rows($db);
}

function db_field_name($result, $n)
{
	return mysqli_field_name($result, $n);
}

function db_create_db($connection)
{
	$db = mysqli_connect($connection["host"] ,
		$connection["dbuser"], $connection["dbpassword"]);
	if (!mysql_select_db($connection["dbname"], $db))
	{
		$sql = "CREATE DATABASE IF NOT EXISTS " . $connection["dbname"] . "";
		if (!mysqli_query($sql) || !mysql_select_db($connection["dbname"], $db))
			return 0;
	}
	return $db;
}

function db_drop_db($connection)
{

	if ($connection["tbpref"] == "")
	{
		$sql = "DROP DATABASE IF EXISTS " . $connection["dbname"] . "";
		return mysqli_query($sql);
	}
	else
	{
    	$res = db_query("show table status");
    	$all_tables = array();
    	while($row = db_fetch($res))
    		$all_tables[] = $row;
        // get table structures
		foreach ($all_tables as $table)
		{
			if (strpos($table['Name'], $connection["tbpref"]) === 0)
				db_query("DROP TABLE `".$table['Name'] . "`");
		}
		//deleting the tables, how??
		return true;
	}
}

function db_close($db, $dbase = null)
{
	if (!$dbase)
		$dbase = $db;
	return mysqli_close($dbase);
}

?>