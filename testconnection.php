<?php
/*
 * Created on Sep 21, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */


	$services_json = json_decode(getenv("VCAP_SERVICES"),true);
	echo "SERVICES : <br><br><br>" . getenv("VCAP_SERVICES") . "<br><br><br><br>";

	$mysql_config = $services_json["mysql-5.1"][0]["credentials"];

	$username = $mysql_config["username"];
	$password = $mysql_config["password"];
	$hostname = $mysql_config["hostname"];
	$port = $mysql_config["port"];
	$db = $mysql_config["name"];

	$connection = mysql_connect($hostname,$username,$password);
	$db_selected = mysql_select_db($db);

	if (!$db_selected) {
    	die ('Can\'t use foo : ' . mysql_error());
    	echo "DB cannot be selected<br><br><br><br>";
	}

	echo "User : " . $username . "<br>";
	echo "Pass : " . $password . "<br>";
	echo "Host : " . $hostname . "<br>";
	echo "Port : " . $port . "<br>";
	echo "DB   : " . $db . "<br><br><br>";


$sql="SELECT * FROM 0_stock_master WHERE category_id = 5";

$result = mysql_query($sql);

if($result === FALSE) {
	echo "Result not fetched Successfully<br><br><br><br>";
} else {
		echo "<table border='1'>
		<tr>
		<th>Item ID</th>
		<th>Name</th>
		<th>Unit</th>
		<th>Package</th>
		<th>Cost</th>
		</tr>";

		while($row = mysql_fetch_array($result))
		  {
		  echo "<tr>";
		  echo "<td>" . $row['stock_id'] . "</td>";
		  echo "<td>" . $row['description'] . "</td>";
		  echo "<td>" . $row['units'] . "</td>";
		  echo "<td>" . $row['packages'] . "</td>";
		  echo "<td>" . $row['actual_cost'] . "</td>";
		  echo "</tr>";
		  }
		echo "</table>";

	}
	mysql_close($connection);

?>
