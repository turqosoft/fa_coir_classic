<?php
/**********************************************************************
    Copyright (C) YIS
***********************************************************************/
$path_to_root = "..";
$page_security = 'SA_ATTACHDOCUMENT';

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");
include_once($path_to_root . "/admin/db/transactions_db.inc");

if (isset($_GET['trans_no'])) {
    $trans_no = $_GET['trans_no'];
}
if (isset($_GET['type_id'])) {
    $type_id = $_GET['type_id'];
}

if (isset($_POST['po_no'])) {
    $trans_no = $_POST['po_no'];
}
if (isset($_POST['po_id'])) {
    $type_id= $_POST['po_id'];
}


if (isset($_GET['dl']))
	$download_id = $_GET['dl'];
else
	$download_id = find_submit('download');

if ($download_id != -1)
{
	$row = get_attachment($download_id);
	if ($row['filename'] != "")
	{
		if(in_ajax()) {
			$Ajax->redirect($_SERVER['PHP_SELF'].'?dl='.$download_id);
		} else {
			$type = ($row['filetype']) ? $row['filetype'] : 'application/octet-stream';	
    		header("Content-type: ".$type);
	    	header('Content-Length: '.$row['filesize']);
    		header('Content-Disposition: attachment; filename='.$row['filename']);
    		echo file_get_contents(company_path()."/attachments/".$row['unique_name']);
	    	exit();
		}
	}	
}

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(100, 200);
    
page(_($help_context = "Download Attachments"), true, false, "", $js);
        

simple_page_mode(true);
//----------------------------------------------------------------------------------------
if (isset($_GET['filterType'])) // catch up external links
	$_POST['filterType'] = $_GET['filterType'];
if (isset($_GET['trans_no']))
	$_POST['trans_no'] = $_GET['trans_no'];

function trans_view($trans)
{
	//return get_trans_view_str($trans["type_no"], $trans["trans_no"]);
    return $trans["trans_no"];
}

function download_link($row)
{
  	return button('download'.$row["id"], _("Download"), _("Download"), ICON_DOWN);
}

function delete_link($row)
{
  	return button('Delete'.$row["id"], _("Delete"), _("Delete"), ICON_DELETE);
}

function display_rows($type, $trans_no)
{
    $sql = get_sql_for_attached_documents($type, $trans_no);
	$cols = array(
		_("#") => array('fun'=>'trans_view', 'ord'=>''),
	    _("Description") => array('name'=>'description'),
	    _("Filename") => array('name'=>'filename'),
	    _("Size") => array('name'=>'filesize'),
	    _("Filetype") => array('name'=>'filetype'),
	    _("Date Uploaded") => array('name'=>'tran_date', 'type'=>'date'),
	    	array('insert'=>true, 'fun'=>'download_link')
	    );	
		$table =& new_db_pager('trans_tbl', $sql, $cols);

		$table->width = "60%";

		display_db_pager($table);
}

//----------------------------------------------------------------------------------------

start_form(true);

hidden('po_no',$trans_no);
hidden('po_id',$type_id);

display_rows($type_id, $trans_no);

end_form();

//end_page();
end_page(true, false, false, $_GET['type_id'], $_GET['trans_no']);

?>
