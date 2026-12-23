<?php
/**********************************************************************
 * 26052017::Ticket#280-Export to Excel - Supplier transaction inquiry results
***********************************************************************/
$page_security = 'SA_SUPPLIERANALYTIC';

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/db/supp_trans_db.inc");
include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");

include_once($path_to_root . "/includes/ui/ui_view.inc");


//----------------------------------------------------------------------------------------------------

print_supplier_transactions();


//----------------------------------------------------------------------------------------------------

function print_supplier_transactions()
{
    	global $path_to_root, $systypes_array;

    	$from = $_POST['PARAM_0'];
    	$to = $_POST['PARAM_1'];
    	$fromsupp = $_POST['PARAM_2'];
    	$type= $_POST['PARAM_3'];
    	$comments = $_POST['PARAM_4'];
		$destination = $_POST['PARAM_5'];
		//$type = 'ALL_TEXT';//Invoice or payment or all.....
		
		include_once($path_to_root . "/reporting/Classes/PHPExcel.php");
		
// 	if ($destination)
// 		include_once($path_to_root . "/reporting/includes/excel_report.inc");
// 	else
// 		include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	if ($fromsupp == ALL_TEXT)
		$supp = _('All');
	else
		$supp = get_supplier_name($fromsupp);
    	$dec = user_price_dec();

    	$objReader = PHPExcel_IOFactory::createReader('Excel2007');
    	$objPHPExcel = $objReader->load("templates/template_purchase_trans.xlsx");
    	
    	$objPHPExcel->getActiveSheet()->setCellValue('I3', $from);//From Date
    	$objPHPExcel->getActiveSheet()->setCellValue('I4', $to);//To Date
    	$objPHPExcel->getActiveSheet()->setCellValue('B5', $supp);//To Date
    	

    	$sql = get_sql_for_supplier_inquiry($type, $from, $to, $fromsupp);
    	$result = db_query($sql, ' Could not get supplier transactions');
    	$row= 9;
    	global $systypes_array;
    	$debit_total = 0;
    	$credit_total = 0;
    	while ($myrow2=db_fetch($result)) {
    	    $objPHPExcel->getActiveSheet()->setCellValue('A' . $row, htmlspecialchars_decode($systypes_array[$myrow2["type"]]));
    	    $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, $myrow2['trans_no']);
    	    $objPHPExcel->getActiveSheet()->setCellValue('C' . $row, $myrow2['reference']);
    	    $objPHPExcel->getActiveSheet()->setCellValue('D' . $row, htmlspecialchars_decode($myrow2['supp_name']));
    	    $objPHPExcel->getActiveSheet()->setCellValue('E' . $row, htmlspecialchars_decode($myrow2['supp_reference']));
    	    $objPHPExcel->getActiveSheet()->setCellValue('F' . $row, sql2date($myrow2['tran_date']));
    	    $objPHPExcel->getActiveSheet()->setCellValue('G' . $row, sql2date($myrow2['due_date']));
    	    
    	    $value = $myrow2["TotalAmount"];
    	    $objPHPExcel->getActiveSheet()->setCellValue('H' . $row, $value>0 ? price_format($value) : '');
    	    $objPHPExcel->getActiveSheet()->setCellValue('I' . $row, $value<0 ? price_format(abs($value)) : '');
    	    if ($value > 0) 
    	        $debit_total += $value;
    	    else 
    	        $credit_total += abs($value);
    	    
    	    $row++;
    	}
    	$row++;
    	$objPHPExcel->getActiveSheet()->setCellValue('G' . $row, "TOTAL");
    	$objPHPExcel->getActiveSheet()->setCellValue('H' . $row, price_format($debit_total));
    	$objPHPExcel->getActiveSheet()->setCellValue('I' . $row, price_format($credit_total));
    	
    	
    	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    	$fileName = uniqid('').".xlsx";
    	$filePath = company_path(). '/pdf_files';
    	$objWriter->save($filePath . "/" . $fileName);
    	if (file_exists($filePath . "/" . $fileName)) {
    	    meta_forward($path_to_root.'/reporting/prn_redirect.php', "xls=1&filename=$fileName&unique=$fileName");
    	    exit();
    	}
    	
}

?>
