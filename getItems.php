<?php
/*
 * Created on Sep 21, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */

$q = intval($_GET['q']);

$services_json = json_decode(getenv("VCAP_SERVICES"),true);
$mysql_config = $services_json["mysql-5.1"][0]["credentials"];

$username = $mysql_config["username"];
$password = $mysql_config["password"];
$hostname = $mysql_config["hostname"];
$port = $mysql_config["port"];
$db = $mysql_config["name"];

	$connection = mysql_connect($hostname,$username,$password);
	$db_selected = mysql_select_db($db);


if (!$connection)
  {
  die('Could not connect: ' . mysqli_error($con));
  echo "Cannot connect to db";
  }

$sql="SELECT * FROM 0_stock_master WHERE category_id = ".$q;

$result = mysql_query($sql);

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

mysql_close($connection);
?>
