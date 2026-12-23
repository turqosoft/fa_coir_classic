<?php
/**********************************************************************
***********************************************************************/
$page_security = 'SA_ITEMSVALREP';
// ----------------------------------------------------------------
// date_:	05-02-2018
// Title:	Stock Info Sheet
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");
include_once($path_to_root . "/includes/db/manufacturing_db.inc");

//----------------------------------------------------------------------------------------------------

print_stock_check();

function getStockMasterItems($category, $item_like)
{
    $sql = "SELECT ".TB_PREF."stock_master.*, " .TB_PREF."stock_category.description as cat_description,
            itt.name as item_tax_type
		FROM ".TB_PREF."stock_master,
			".TB_PREF."stock_category,
			".TB_PREF."item_tax_types itt
		WHERE ".TB_PREF."stock_master.category_id=".TB_PREF."stock_category.category_id
        AND ".TB_PREF."stock_master.tax_type_id=itt.id
		AND (".TB_PREF."stock_master.mb_flag='B' OR ".TB_PREF."stock_master.mb_flag='M')";
    if ($category != 0)
        $sql .= " AND ".TB_PREF."stock_master.category_id = ".db_escape($category);
    if($item_like)
    {
        $regexp = null;
                
        if(sscanf($item_like, "/%s", $regexp)==1)
            $sql .= " AND ".TB_PREF."stock_master.description RLIKE ".db_escape($regexp);
        else
            $sql .= " AND ".TB_PREF."stock_master.description LIKE ".db_escape($item_like);
    }
    $sql .= " ORDER BY ".TB_PREF."stock_master.category_id,
		".TB_PREF."stock_master.stock_id";
            
    error_log("rep3031.php::SQL:: " . $sql);
    return db_query($sql,"No stock master list were returned");
}

//----------------------------------------------------------------------------------------------------

function print_stock_check()
{
    //global $path_to_root, $pic_height;
    global $path_to_root;
    global $datasheet_types;
    global $datasheet_criteria;

    	$category = $_POST['PARAM_0'];
    	$pictures = $_POST['PARAM_1'];
    	$datasheet = $_POST['PARAM_2'];
    	$like     = $_POST['PARAM_3']; 
    	$comments = $_POST['PARAM_4'];
	$orientation = $_POST['PARAM_5'];
	$destination = $_POST['PARAM_6'];

	if ($destination)
		include_once($path_to_root . "/reporting/includes/excel_report.inc");
	else
		include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$orientation = ($orientation ? 'L' : 'P');
	if ($category == ALL_NUMERIC)
		$category = 0;
	if ($category == 0)
		$cat = _('All');
	else
		$cat = get_category_name($category);

// 	if ($check)
// 	{
// 		$cols = array(0, 75, 225, 250, 295, 345, 390, 445,	515);
// 		$headers = array(_('Stock ID'), _('Description'), _('UOM'), _('Quantity'), _('Check'), _('Demand'), $available, _('On Order'));
// 		$aligns = array('left',	'left',	'left', 'right', 'right', 'right', 'right', 'right');
// 	}
// 	else
// 	{
// 		$cols = array(0, 75, 225, 250, 315, 380, 445,	515);
// 		$headers = array(_('Stock ID'), _('Description'), _('UOM'), _('Quantity'), _('Demand'), $available, _('On Order'));
// 		$aligns = array('left',	'left',	'left', 'right', 'right', 'right', 'right');
// 	}
    //$cols = array(0, 75, 225, 250, 295, 345, 390, 445,	515);
    $cols = array(0, 30, 225, 250, 290, 320, 345, 370, 400, 425, 450, 475, 500);
    $headers = array(_('Stock ID'), _('Description'), _('UOM'), _('Class'), _('Tax'), _('Length'), _('Width'), _('  Unit'), _('Weight(Kg)'), _('Size'),  _('  Unit'), _('Weight/Sq.Mtr.'));
    $aligns = array('left',	'left',	'left', 'left', 'right', 'right', 'right', 'center', 'right', 'right', 'left', 'right');


    	$params =   array( 	0 => $comments,
    				1 => array('text' => _('Category'), 'from' => $cat, 'to' => ''));

	if ($pictures)
		$user_comp = user_company();
	else
		$user_comp = "";

   	$rep = new FrontReport(_('Stock Info Sheets'), "StockCheckSheet", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $res = getStockMasterItems($category, $like);
	$catt = '';
	while ($trans=db_fetch($res))
	{
		if ($catt != $trans['cat_description'])
		{
			if ($catt != '')
			{
				$rep->Line($rep->row - 2);
				$rep->NewLine(2, 3);
			}
			$rep->TextCol(0, 1, $trans['category_id']);
			$rep->TextCol(1, 2, $trans['cat_description']);
			$catt = $trans['cat_description'];
			$rep->NewLine();
		}
		$rep->NewLine();
		$dec = get_qty_dec($trans['stock_id']);
		$rep->TextCol(0, 1, $trans['stock_id']);
		
		
		$rep->TextCol(1, 2, htmlspecialchars_decode($trans['description']).($trans['inactive']==1 ? " ("._("Inactive").")" : ""), -1);
		$rep->TextCol(2, 3, $trans['units']);
		$rep->TextCol(3, 4, $datasheet_types[$trans['item_class']]);
		$rep->TextCol(4, 5, $trans['item_tax_type']);
		
		$rep->TextCol(5, 6, $trans['item_length']);
		$rep->TextCol(6, 7, $trans['item_width']);
		$rep->TextCol(7, 8, $trans['dimension_units']);
		
		$rep->TextCol(8, 9, $trans['unit_weight']);
		//$rep->TextCol(9, 10, $trans['m_size']);
		$rep->TextCol(9, 10, round2($trans['m_size'], 3));
		
		$rep->TextCol(10, 11, $trans['m_units']);
		$rep->TextCol(11, 12, $trans['dimension_weight']);
		
		
		
		//$rep->TextCol(2, 3, $trans['units']);
		//$rep->TextCol(2, 3, $trans['units']);
		
		//If show datasheet is selected
		if ($datasheet)
		{
		    $rep->NewLine(2);
		    $rep->TextCol(0, 2, _("Data Sheet"));
		    $datasheet_items = get_datasheet_item($trans['stock_id']);
		    while ($ds=db_fetch($datasheet_items))
		    {
		        $rep->NewLine();
		        $rep->TextCol(0, 1, $ds['component']);
		        $rep->TextCol(1, 2, htmlspecialchars_decode($ds['description']), -1);
		        $rep->TextCol(2, 3, $ds['units']);
		        $rep->TextCol(3, 4, $datasheet_types[$ds['datasheet_type']]);
		        $rep->TextCol(4, 5, $datasheet_criteria[$ds['quantity_criteria']]);
		        $rep->TextCol(5, 6, $ds['quantity']);
		        $rep->TextCol(7, 8, $datasheet_criteria[$ds['weight_criteria']]);
		        $rep->TextCol(8, 9, $ds['weight']);
		    }
		    $rep->NewLine(2);
		}
		
		$pic_height = 50;
		if ($pictures)
		{
			$image = company_path() . '/images/'
				. item_img_name($trans['stock_id']) . '.jpg';
			if (file_exists($image))
			{
				$rep->NewLine();
				if ($rep->row - $pic_height < $rep->bottomMargin)
					$rep->NewPage();
				$rep->AddImage($image, $rep->cols[1], $rep->row - $pic_height, 0, $pic_height);
				$rep->row -= $pic_height;
				$rep->NewLine();
			}
		}
	}
	$rep->Line($rep->row - 4);
	$rep->NewLine();
    $rep->End();
}

?>
