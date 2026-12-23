<?php
/*
 * 04042017::Ticket#242 - Print Sales order in Excel
 * 17042017::Ticket#259 - Remove html special characaters in Sales Order Excel
 * 10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';

// ----------------------------------------------------------------
// Creator:	Yukti
// date_:	04/04/2017
// Title:	Print Sales Orders
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/inventory/includes/db/items_category_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");

include_once($path_to_root . "/includes/number_to_word.inc");

/** PHPExcel_IOFactory */
//require_once dirname(__FILE__) . '/../Classes/PHPExcel/IOFactory.php';
//include_once($path_to_root . "/reporting/Classes/PHPExcel/IOFactory.php");
include_once($path_to_root . "/reporting/Classes/PHPExcel.php");


//----------------------------------------------------------------------------------------------------

print_so_issue();

//----------------------------------------------------------------------------------------------------
function valueFormat($inputvalue, $currency, $dec=0) {
    if ($currency != LOCAL_CURRENCY) {
        return number_format2($inputvalue, $dec);
    } else {
        return formatInIndianStyle($inputvalue);
    }
}

//----------------------------------------------------------------------------------------------------
function print_so_issue() {
    global $path_to_root;
    
    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $email = $_POST['PARAM_3'];
    $orientation = $_POST['PARAM_5'];
    
    $dec = user_price_dec();
    
    //$objReader = PHPExcel_IOFactory::createReader('Excel5');
    $objReader = PHPExcel_IOFactory::createReader('Excel2007');
    $objPHPExcel = $objReader->load("templates/template_so_issue.xlsx");
    
    $myrow = get_service_order_issue($from);
    $objPHPExcel->getActiveSheet()->setCellValue('B8', $myrow['issue_no']);
    $objPHPExcel->getActiveSheet()->setCellValue('B9', $myrow['reference']);
    $objPHPExcel->getActiveSheet()->setCellValue('E8', sql2date($myrow["issue_date"]));
    
    
    
    $so = get_service_order($myrow['order_no']);//supp_name
    $objPHPExcel->getActiveSheet()->setCellValue('A10', $objPHPExcel->getActiveSheet()->getCell('A10') . "  " . htmlspecialchars_decode($so['supp_name']));
    $objPHPExcel->getActiveSheet()->setCellValue('A13', $objPHPExcel->getActiveSheet()->getCell('A13') . "  " . $so['sales_order']);
    $objPHPExcel->getActiveSheet()->setCellValue('A14', $objPHPExcel->getActiveSheet()->getCell('A14') . "  " . $so['order_no'] . "   Ref#" . htmlspecialchars_decode($so['reference']));
    
    
//     label_cell($myrow["issue_no"]);
//     label_cell($myrow["reference"]);
//     label_cell(get_trans_view_str(ST_SERVICEORDER,$myrow["order_no"]));
//     label_cell($myrow["stock_id"] . " - " . $myrow["description"]);
//     label_cell($myrow["location_name"]);
//     label_cell($myrow["WorkCentreName"]);
//     label_cell(sql2date($myrow["issue_date"]));
    
    
//     $myrow = get_sales_order_header($from, ST_SALESORDER);
//     $params['bankaccount'] = $baccount['id'];
//     $branch = get_branch($myrow["branch_code"]);
    
    
    
//     $objPHPExcel->getActiveSheet()->setCellValue('I3', $myrow['order_no']);
//     $objPHPExcel->getActiveSheet()->setCellValue('K3', "Our Order#" . $myrow['order_no']);
//     $objPHPExcel->getActiveSheet()->setCellValue('J3', sql2date($myrow['ord_date']));
//     $objPHPExcel->getActiveSheet()->setCellValue('I5', $myrow['customer_ref']);
//     $objPHPExcel->getActiveSheet()->setCellValue('B12', $myrow['delivery_address']);
//     $supp_address = '';
//     if ($myrow['address'] != null) {
//         $supp_address = $myrow['notify_address'];
//     } else if ($myrow['address'] != $myrow['delivery_address']) {
//         $supp_address = $myrow['address'];
//     }
//     $objPHPExcel->getActiveSheet()->setCellValue('I12', $supp_address);
    
//     $objPHPExcel->getActiveSheet()->setCellValue('K17', $myrow['area']);
//     $objPHPExcel->getActiveSheet()->setCellValue('B20', $precarriageby);//PRE CARRIAGE BY
//     $objPHPExcel->getActiveSheet()->setCellValue('D20', $placeofreceipt);//PLACE OF RECEIPT BY PRE-CARRIER
//     $objPHPExcel->getActiveSheet()->setCellValue('B22', $vesselflightno);//VESSEL/FLIGHT#
//     $objPHPExcel->getActiveSheet()->setCellValue('D22', $portofloading);//Port of loading
//     $objPHPExcel->getActiveSheet()->setCellValue('B24', $portofdischarge);//Port of discharge
//     $objPHPExcel->getActiveSheet()->setCellValue('D24', $finaldestination);//Final Destination
    
    //Write line items
    $row = 17;
    
    $result = get_service_order_issue_details($from);
    $slno = 1;
    while ($myrow = db_fetch($result))
    {
        $item_info = get_item_short_info($myrow["stock_id"]);
        $objPHPExcel->getActiveSheet()->setCellValue('A' . $row, htmlspecialchars_decode($slno));
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, htmlspecialchars_decode($item_info['description']));
        $objPHPExcel->getActiveSheet()->setCellValue('C' . $row, htmlspecialchars_decode($item_info['category']));
        $objPHPExcel->getActiveSheet()->setCellValue('D' . $row, htmlspecialchars_decode($myrow["qty_issued"]));
        $objPHPExcel->getActiveSheet()->setCellValue('E' . $row, htmlspecialchars_decode($myrow["units"]));
        $slno++;
        $row++;
    }
    

    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, "Excel2007");
    $fileName = uniqid('').".xlsx";
    $filePath = company_path(). '/pdf_files';
    //$objWriter->save(str_replace('.php', '.xls', __FILE__));
//     $objWriter->save(str_replace('.php', '.xls', $filePath . "/" . $fileName));
    $objWriter->save($filePath . "/" . $fileName);
    if (file_exists($filePath . "/" . $fileName)) {
        //meta_forward($path_to_root.'/reporting/prn_redirect.php', "xls=1&filename=$this->filename&unique=$this->unique_name");
        meta_forward($path_to_root.'/reporting/prn_redirect.php', "xls=1&filename=$fileName&unique=$fileName");
        exit();
    }
}