<?php
/**********************************************************************
 YIS::Added::28022017
 07032017::Removed package
 25102017::Ticket#451: Show service order material issue delivery in View service order
 20122017::Ticket#505: Modify Quick view of Service Order
 10012018::Ticket#505: Modify Quick view of Service Order
 ***********************************************************************/
$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "../..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/ui.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/ui/so_ui.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
page(_($help_context = "View Service Order"), true, false, "", $js);

//-------------------------------------------------------------------------------------------------
$soid = 0;
if ($_GET['trans_no'] != "")
{
	$soid = $_GET['trans_no'];
}

display_heading($systypes_array[ST_SERVICEORDER] . " # " . $soid);

display_so_summary($soid, true);

br(1);

display_so_details($soid);

echo "<center>";

//br(1);
echo "<br><table cellspacing=7><tr valign=top><td>";
display_heading2(_("Issues"));
display_so_issues($soid);
echo "</td><td>";

//20122017::Ticket#505: Modify Quick view of Service Order
display_heading2(_("Deliveries/Returns"));
display_so_deliveries($soid);
echo "</td><td>";

display_heading2(_("Receipts"));
display_so_receipt($soid);
echo "</td></tr></table>";


echo "<br></center>";
br(1);
is_voided_display(ST_SERVICEORDER, $soid, _("This service order has been voided."));

//10012018::Ticket#505: Modify Quick view of Service Order
echo "<center>";
echo "<table>";

echo "<tr valign=top><td>";
display_heading2(_("Issue Details"));
display_so_issue_item_details($soid);
echo "</td></tr>";

echo "<tr><td>";
display_heading2(_("Delivery/Return Details"));
display_so_delivery_items($soid);
echo "</td></tr>";

echo "<tr><td>";
display_heading2(_("Receipt Details"));
display_so_receipt_item_details($soid);
echo "</td></tr>";

echo "</table>";


echo "<br></center>";
br(1);


end_page(true, false, false, ST_SERVICEORDER, $soid);

?>
