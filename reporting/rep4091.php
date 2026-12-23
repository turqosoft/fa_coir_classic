<?php
//18032017::Work order detailed report with images
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_MANUFTRANSVIEW' : 'SA_MANUFBULKREP';
// ----------------------------------------------------------------
// Title:	Work Orders
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");

//----------------------------------------------------------------------------------------------------
print_workorder_detail();

//----------------------------------------------------------------------------------------------------

function print_workorder_detail()
{
	global $path_to_root, $SysPrefs, $dflt_lang;
	
	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$email = $_POST['PARAM_2'];
	$comments = $_POST['PARAM_3'];
	$orientation = $_POST['PARAM_4'];


	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$fno = explode("-", $from);
	$tno = explode("-", $to);
	$from = min($fno[0], $tno[0]);
	$to = max($fno[0], $tno[0]);

	//YIS::Original cols
	//$cols = array(4, 60, 190, 255, 320, 385, 450, 515);
	//YIS::Modified::19082015
	//$cols = array(4, 60, 190, 255, 320, 400, 475, 515);
	//$cols = array(4, 60, 320, 400, 475);//Use this for displaying work center
	$cols = array(4, 60, 320, 420);

	//array(_("Item Code"), _("Item Description"), _("From Location"), _("Work Centre"), _("Total Quantity"));
	// $headers in doctext.inc
	$aligns = array('left',	'left',	'left', 'left');

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');

	if ($email == 0)
		$rep = new FrontReport(_('WORK ORDER DETAIL'), "WorkOrderDetailBulk", user_pagesize(), 9, $orientation);
   	if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
	    error_log(sprintf(_("YIS::rep4091.php::print_workorder_detail()::Getting Work Order:: %s "), $i));
	    $myrow2 = get_work_order($i);
		if ($myrow === false)
			continue;
		$date_ = sql2date($myrow2["date_"]);
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('WORK ORDER DETAIL');
			$rep->filename = "WorkOrderDetail" . $myrow2['wo_ref'] . ".pdf";
		}
		//$rep->SetHeaderType('Header2');
		$rep->SetHeaderType('Workorder_Header2_Detail');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$rep->SetCommonData($myrow2, null, null, '', ST_WORKORDER_DETAIL, $contact);
		$rep->NewPage();

		$newrow = $rep->row;
		
		$item_result = get_item($myrow2['stock_id']);
		$category_description = $item_result['category_description'];
		$rep->TextCol(0, 4,	$category_description, -2);
		$rep->NewLine(1);
		
		$str = $myrow2['stock_id'];
		//$rep->TextCol(0, 1,	$str, -2);
		
		$rep->TextCol(0, 2, $myrow2['StockItemName'], -2);
		$rep->TextCol(2, 3,	$myrow2['location_name'], -2);
		
		$dec = get_qty_dec($myrow2["stock_id"]);
			
		$rep->TextCol(3, 4,	$myrow2['units_reqd'] . " " . $item_result['units'], -2);
			
		$rep->NewLine(2);
		$currentfontsize =$rep->fontSize;
		//Size
		$rep->Font('bold');
		$rep->fontSize = 15;
			
		$rep->TextCol(0, 1,	"Size: ", -2);
		$rep->Font();
		$rep->TextColLines(1, 3, $item_result['item_size'], -2);
		$rep->NewLine();
		//Color
		$rep->Font('bold');
		$rep->TextCol(0, 1,	"Color: ", -2);
		$rep->Font();
		$rep->TextColLines(1, 3, $item_result['item_color'], -2);
		$rep->NewLine();
		//Base
		$rep->Font('bold');
		$rep->TextCol(0, 1,	"Base: ", -2);
		$rep->Font();
		$rep->TextColLines(1, 3, $item_result['item_base'], -2);
		$rep->NewLine();
		
		$rep->fontSize = $currentfontsize;
		
		$memo = get_comments_string(ST_WORKORDER, $i);
		if ($memo != "")
		{
			$rep->NewLine();
			$rep->TextColLines(1, 4, $memo, -2);
		}
		
		$rep->NewLine(2);
		$img_height = 250;
		/*
		 * Now print the image of the product if available
		 */
		$image = company_path(). "/images/" . item_img_name($myrow2['stock_id']) . ".jpg";
		if (file_exists($image))
		{
		    //$rep->NewLine();
		    if ($rep->row - $img_height < $rep->bottomMargin)
		        $rep->NewPage();
		        $rep->AddImage($image, $rep->cols[1], $rep->row - $img_height, 0, $img_height);
		        $rep->row -= $img_height;
		        $rep->NewLine();
		}
	}
	if ($email == 0)
		$rep->End();
}

?>