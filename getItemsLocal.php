<?php
/*
 * Created on Sep 21, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */

$q = intval($_GET['q']);

$con = mysqli_connect('localhost','root','kalyani','frontacc_coir');
if (!$con)
  {
  die('Could not connect: ' . mysqli_error($con));
  }

mysqli_select_db($con,"ajax_demo");
$sql="SELECT * FROM 0_stock_master WHERE category_id = ".$q;

$result = mysqli_query($con,$sql);

echo "<table border='1'>
<tr>
<th>Item ID</th>
<th>Name</th>
<th>Unit</th>
<th>Package</th>
<th>Cost</th>
</tr>";

while($row = mysqli_fetch_array($result))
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

mysqli_close($con);
?>
