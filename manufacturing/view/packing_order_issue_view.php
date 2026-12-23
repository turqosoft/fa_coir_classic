<?php
/**********************************************************************
 Added::01062018::Ticket#737: Packing management
 ***********************************************************************/
$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/session.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
page(_($help_context = "View Packing Order Issue"), true, false, "", $js);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/manufacturing/includes/db/pack_db.inc");
include_once($path_to_root . "/manufacturing/includes/pack_order_issue_ui.inc");

//-------------------------------------------------------------------------------------------------

if ($_GET['trans_no'] != "")
{
	$pk_order_issue_no = $_GET['trans_no'];
}
//-------------------------------------------------------------------------------------------------
display_heading($systypes_array[ST_PACKING_ISSUE] . " # " . $pk_order_issue_no);

display_pak_order_issue($pk_order_issue_no);

display_pak_order_issue_details($pk_order_issue_no);
//-------------------------------------------------------------------------------------------------

end_page(true, false, false, ST_PACKING_ISSUE, $wo_issue_no);