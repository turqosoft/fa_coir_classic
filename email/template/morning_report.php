<!DOCTYPE html>
<!-- 17052018 - Ticket#716: Show sales order in morning report against service order and purchase order -->
<!-- 30092021 - Changed start date of report generation to April 2020 -->
<html>
<head>

	<?php 
	   $conn = mysqli_connect($hostname, $username, $password, $db);
	   if (!$conn) {
		  die("Connection failed: " . $conn->connect_error);
	   }
    ?>

<title>berryERP Morning Report</title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<style type="text/css">
    /* CLIENT-SPECIFIC STYLES */
    body, table, td, a{-webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%;} /* Prevent WebKit and Windows mobile changing default text sizes */
    table, td{mso-table-lspace: 0pt; mso-table-rspace: 0pt;} /* Remove spacing between tables in Outlook 2007 and up */
    img{-ms-interpolation-mode: bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */

    /* RESET STYLES */
    img{border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none;}
    table{border-collapse: collapse !important;}
    body{height: 100% !important; margin: 0 !important; padding: 0 !important; width: 100% !important;}

    /* iOS BLUE LINKS */
    a[x-apple-data-detectors] {
        color: inherit !important;
        text-decoration: none !important;
        font-size: inherit !important;
        font-family: inherit !important;
        font-weight: inherit !important;
        line-height: inherit !important;
    }

    /* MOBILE STYLES */
    @media screen and (max-width: 525px) {

        /* ALLOWS FOR FLUID TABLES */
        .wrapper {
          width: 100% !important;
            max-width: 100% !important;
        }

        /* ADJUSTS LAYOUT OF LOGO IMAGE */
        .logo img {
          margin: 0 auto !important;
        }

        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */
        .mobile-hide {
          display: none !important;
        }

        .img-max {
          max-width: 100% !important;
          width: 100% !important;
          height: auto !important;
        }

        /* FULL-WIDTH TABLES */
        .responsive-table {
          width: 100% !important;
        }

        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */
        .padding {
          padding: 10px 5% 15px 5% !important;
        }

        .padding-meta {
          padding: 30px 5% 0px 5% !important;
          text-align: center;
        }

        .padding-copy {
             padding: 10px 5% 10px 5% !important;
          text-align: center;
        }

        .no-padding {
          padding: 0 !important;
        }

        .section-padding {
          padding: 50px 15px 50px 15px !important;
        }

        /* ADJUST BUTTONS ON MOBILE */
        .mobile-button-container {
            margin: 0 auto;
            width: 100% !important;
        }

        .mobile-button {
            padding: 15px !important;
            border: 0 !important;
            font-size: 16px !important;
            display: block !important;
        }

    }

    #morning {
    	font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
    	border-collapse: collapse;
    	width: 100%;
	}
	#morning td, #morning th {
	    border: 1px solid #ddd;
	    padding: 8px;
	}

	#morning tr:nth-child(even){background-color: #f2f2f2;}

	#morning tr:hover {background-color: #ddd;}

	#morning th {
	    padding-top: 12px;
	    padding-bottom: 12px;
	    text-align: left;
	    background-color: #4CAF50;
	    color: white;
	}

    /* ANDROID CENTER FIX */
    div[style*="margin: 16px 0;"] { margin: 0 !important; }
</style>
</head>
<body style="margin: 0 !important; padding: 0 !important;">

<!-- HIDDEN PREHEADER TEXT -->
<div style="display: none; font-size: 1px; color: #fefefe; line-height: 1px; font-family: Helvetica, Arial, sans-serif; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden;">
    Good Morning Classic Coir
</div>

<!-- HEADER -->
<table border="0" cellpadding="0" cellspacing="0" width="100%">

	<!-- Overdue Sales Orders -->
	
	        <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td>
                        <!-- COPY -->
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td align="center" style="font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">
                                		Overdue Sales Orders
                                </td>
                            </tr>
                           
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;" class="padding">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td style="padding: 10px 0 0 0; border-top: 1px dashed #aaaaaa;">
                        <table cellspacing="0" cellpadding="0" border="0" width="100%" id="morning">
                            	<th>Sl#</th><th>Reference</th><th>Order Date</th><th>Due Date</th><th>Overdue Days</th>
                				<?php 
                				$sql = "SELECT
                            			sorder.order_no,
                            			sorder.reference,
                            			debtor.name,
                            			branch.br_name,sorder.customer_ref, sorder.ord_date,
                            			sorder.delivery_date,
                            			sorder.deliver_to,
                            			         sorder.dimension_id,
                                        CASE line.package_quantity
                                        WHEN 0 THEN Sum(line.unit_price*line.quantity*(1-line.discount_percent))+freight_cost+service_charge
                                        ELSE Sum(line.unit_price*line.quantity*line.package_quantity*(1-line.discount_percent))+freight_cost+service_charge
                                        END AS OrderValue,
                            			sorder.type,
                                        DATEDIFF(CURDATE(), sorder.delivery_date) as days,
                            			debtor.curr_code,
                            			Sum(line.qty_sent) AS TotDelivered,
                            			Sum(line.quantity) AS TotQuantity, Sum(line.package_quantity) as TotPackageQuantity
                            		FROM 0_sales_orders as sorder, 0_sales_order_details as line, 0_debtors_master as debtor, 0_cust_branch as branch  
                                    WHERE sorder.order_no = line.order_no
                            			AND sorder.trans_type = line.trans_type
                            			AND sorder.trans_type = '30'
                                        AND sorder.ord_date >= '2020-04-01'
                            			AND sorder.debtor_no = debtor.debtor_no
                            			AND sorder.branch_code = branch.branch_code
                            			AND debtor.debtor_no = branch.debtor_no 
                                        AND sorder.delivery_date < CURDATE()
                                        AND IF (line.package_quantity > 0, line.package_sent * line.qty_sent < line.package_quantity * line.quantity,
                                                                            line.qty_sent < line.quantity) 
                                            GROUP BY sorder.order_no,
                            					sorder.debtor_no,
                            					sorder.branch_code,
                            					sorder.customer_ref,
                            					sorder.ord_date,
                            					sorder.deliver_to";
                				$result = mysqli_query($conn, $sql);
                					   $slno = 0;
                					   if (mysqli_num_rows($result) > 0) {
                					       while($row = mysqli_fetch_assoc($result)) {
                					           //if ($row['OverDue']>0)
                					           //{
                					               $slno++;
                					               echo "<tr>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $slno . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['reference'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['ord_date'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['delivery_date'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['days'] . "</td>";
                    					           echo "</tr>";
                					           //}
                					       }
                					   }
                                ?>
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
	
	
	<!-- Sales Orders Due in the next 10 days-->
    
            <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td>
                        <!-- COPY -->
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td align="center" style="font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">
                                		Sales Orders Due in the Next 10 Days
                                </td>
                            </tr>
                           
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;" class="padding">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td style="padding: 10px 0 0 0; border-top: 1px dashed #aaaaaa;">
                        <table cellspacing="0" cellpadding="0" border="0" width="100%" id="morning">
                            	<th>Sl#</th><th>Reference</th><th>Order Date</th><th>Due Date</th>
                				<?php 
                				    $sql = "SELECT
                            			sorder.order_no,
                            			sorder.reference,
                            			debtor.name,
                            			branch.br_name,sorder.customer_ref, sorder.ord_date,
                            			sorder.delivery_date,
                            			sorder.deliver_to,
                            			         sorder.dimension_id,
                                        CASE line.package_quantity
                                        WHEN 0 THEN Sum(line.unit_price*line.quantity*(1-line.discount_percent))+freight_cost+service_charge
                                        ELSE Sum(line.unit_price*line.quantity*line.package_quantity*(1-line.discount_percent))+freight_cost+service_charge
                                        END AS OrderValue,
                            			sorder.type,
                            			debtor.curr_code,
                            			Sum(line.qty_sent) AS TotDelivered,
                            			Sum(line.quantity) AS TotQuantity, Sum(line.package_quantity) as TotPackageQuantity

						
                            		FROM 0_sales_orders as sorder, 0_sales_order_details as line, 0_debtors_master as debtor, 0_cust_branch as branch  
                                    WHERE sorder.order_no = line.order_no
                            			AND sorder.trans_type = line.trans_type
						AND sorder.delivery_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 10 DAY)
                            			AND sorder.trans_type = '30'
                                        AND sorder.ord_date >= '2020-04-01'
                            			AND sorder.debtor_no = debtor.debtor_no
                            			AND sorder.branch_code = branch.branch_code
                            			AND debtor.debtor_no = branch.debtor_no 
                                        AND IF (line.package_quantity > 0, line.package_sent * line.qty_sent < line.package_quantity * line.quantity,
                                                                            line.qty_sent < line.quantity) 
                                            GROUP BY sorder.order_no,
                            					sorder.debtor_no,
                            					sorder.branch_code,
                            					sorder.customer_ref,
                            					sorder.ord_date,
                            					sorder.deliver_to";
                					   $result = mysqli_query($conn, $sql);
                					   $slno = 0;
                					   if (mysqli_num_rows($result) > 0) {
                					       while($row = mysqli_fetch_assoc($result)) {
                					               $slno++;
                					               echo "<tr>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $slno . "</td>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['reference'] . "</td>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['ord_date'])) . "</td>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['delivery_date'])) . "</td>";
                					               echo "</tr>";
                					       }
                					   }
                                ?>
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    
    
    <!-- Overdue Purchase Orders -->
    
        <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td>
                        <!-- COPY -->
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td align="center" style="font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">
                                		Overdue Purchase Orders
                                </td>
                            </tr>
                           
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;" class="padding">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td style="padding: 10px 0 0 0; border-top: 1px dashed #aaaaaa;">
                        <table cellspacing="0" cellpadding="0" border="0" width="100%" id="morning">
                            	<th>Sl#</th><th>Reference</th><th>Sales Order</th><th>Supplier</th><th>Order Date</th><th>Due Date</th><th>Overdue Days</th>
                				<?php 
                				    $sql = "SELECT 
                                		porder.order_no, 
                                		porder.reference,porder.sales_order,porder.dimension_id, '' as tmp,
                                		supplier.supp_name, 
                                		location.location_name,
                                		porder.requisition_no, 
                                		porder.ord_date, porder.required_by,
                                        DATEDIFF(CURDATE(), porder.required_by) as days,
                                		supplier.curr_code,
                                		Sum(line.unit_price*line.quantity_ordered) AS OrderValue,
                                		Sum(line.delivery_date < CURDATE()
                                		AND (line.quantity_ordered > line.quantity_received)) As OverDue,
                                so.reference as so_ref
                                		FROM 0_purch_orders as porder
                        LEFT JOIN 0_sales_orders so ON porder.sales_order = so.order_no, 
                        0_purch_order_details as line, 0_suppliers as supplier, 0_locations as location WHERE porder.order_no = line.order_no
                                        AND porder.ord_date >= '2020-04-01'                                		
                                        AND porder.supplier_id = supplier.supplier_id
                                		AND location.loc_code = porder.into_stock_location
                                		AND (line.quantity_ordered > line.quantity_received)
                                    AND porder.reference <> 'auto'   
                                    GROUP BY porder.order_no 
                                    ORDER BY porder.order_no DESC";
                					   $result = mysqli_query($conn, $sql);
                					   $slno = 0;
                					   if (mysqli_num_rows($result) > 0) {
                					       while($row = mysqli_fetch_assoc($result)) {
                					           if ($row['OverDue']>0)
                					           {
                					               $slno++;
                					               echo "<tr>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $slno . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['reference'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['so_ref'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['supp_name'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['ord_date'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['required_by'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['days'] . "</td>";
                    					           echo "</tr>";
                					           }
                					       }
                					   }
                                ?>
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    

    <!-- Purchase Orders Due in the next five days-->
    
        <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td>
                        <!-- COPY -->
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td align="center" style="font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">
                                		Purchase Orders Due in the Next 10 Days
                                </td>
                            </tr>
                           
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;" class="padding">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td style="padding: 10px 0 0 0; border-top: 1px dashed #aaaaaa;">
                        <table cellspacing="0" cellpadding="0" border="0" width="100%" id="morning">
                            	<th>Sl#</th><th>Reference</th><th>Sales Order</th><th>Supplier</th><th>Order Date</th><th>Due Date</th>
                				<?php 
                				    $sql = "SELECT 
                                		porder.order_no, 
                                		porder.reference,porder.sales_order,porder.dimension_id, '' as tmp,
                                		supplier.supp_name, 
                                		location.location_name,
                                		porder.requisition_no, 
                                		porder.ord_date, porder.required_by, 
                                		supplier.curr_code,
                                		Sum(line.unit_price*line.quantity_ordered) AS OrderValue,
                                		Sum(line.delivery_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 10 DAY)
                                		AND (line.quantity_ordered > line.quantity_received)) As NearDue,
                            so.reference as so_ref
                                		FROM 0_purch_orders as porder
                        LEFT JOIN 0_sales_orders so ON porder.sales_order = so.order_no, 
                        0_purch_order_details as line, 0_suppliers as supplier, 0_locations as location WHERE porder.order_no = line.order_no
                                        AND porder.ord_date >= '2020-04-01'                                		
                                        AND porder.supplier_id = supplier.supplier_id
                                		AND location.loc_code = porder.into_stock_location
                                		AND (line.quantity_ordered > line.quantity_received)
                                    AND porder.reference <> 'auto'   
                                    GROUP BY porder.order_no 
                                    ORDER BY porder.order_no DESC";
                					   $result = mysqli_query($conn, $sql);
                					   $slno = 0;
                					   if (mysqli_num_rows($result) > 0) {
                					       while($row = mysqli_fetch_assoc($result)) {
                					           if ($row['NearDue']>0)
                					           {
                					               $slno++;
                					               echo "<tr>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $slno . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['reference'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['so_ref'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['supp_name'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['ord_date'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['required_by'])) . "</td>";
                    					           echo "</tr>";
                					           }
                					       }
                					   }
                                ?>
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>

    <!-- Over Due Service Orders-->
    
        <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td>
                        <!-- COPY -->
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td align="center" style="font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">
                                		Overdue Service Orders
                                </td>
                            </tr>
                           
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;" class="padding">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td style="padding: 10px 0 0 0; border-top: 1px dashed #aaaaaa;">
                        <table cellspacing="0" cellpadding="0" border="0" width="100%" id="morning">
                            	<th>Sl#</th><th>Reference</th><th>Sales Order</th><th>Supplier</th><th>Order Date</th><th>Due Date</th><th>Overdue Days</th>
                				<?php 
                				    $sql = "SELECT
                            		sorder.order_no,
                            		sorder.reference,sorder.sales_order,sorder.dimension_id, '' as tmp,
                            		supplier.supp_name,
                            		location.location_name,
                                        sorder.is_closed,
                            		sorder.ord_date,
                                    sorder.required_by,
                                    DATEDIFF(CURDATE(), sorder.required_by) as days,
                            		supplier.curr_code,
                                    sorder.total AS OrderValue,
                            		Sum(line.required_by < CURDATE()
                            		AND (line.quantity_ordered > line.quantity_received)) As OverDue,
                                    Sum(line.quantity_ordered) as qty_ordered,
                                    Sum(line.quantity_received) as qty_received,
                        so.reference as so_ref
                            		FROM 0_service_orders as sorder 
                    LEFT JOIN 0_sales_orders so ON sorder.sales_order = so.order_no,
                    0_service_order_details as line, 0_suppliers as supplier, 0_locations as location WHERE sorder.order_no = line.order_no
                                    AND sorder.ord_date >= '2020-04-01'                            		
                                    AND sorder.supplier_id = supplier.supplier_id
                            		AND location.loc_code = sorder.into_stock_location  
                                    AND sorder.is_closed=0 
                                    AND line.quantity_ordered > line.quantity_received  
                                    GROUP BY sorder.order_no";
                					   $result = mysqli_query($conn, $sql);
                					   $slno=0;
                					   if (mysqli_num_rows($result) > 0) {
                					       while($row = mysqli_fetch_assoc($result)) {
                					           if ($row['OverDue']>0)
                					           {
                					               $slno++;
                					               echo "<tr>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $slno . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['reference'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['so_ref'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['supp_name'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['ord_date'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['required_by'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['days'] . "</td>";
                    					           echo "</tr>";
                					           }
                					       }
                					   }
                                ?>
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>

    <!-- Service Orders Due in the Next 5 Days -->
    
        <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td>
                        <!-- COPY -->
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td align="center" style="font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">
                                		Service Orders Due in the Next 10 Days
                                </td>
                            </tr>
                           
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;" class="padding">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td style="padding: 10px 0 0 0; border-top: 1px dashed #aaaaaa;">
                        <table cellspacing="0" cellpadding="0" border="0" width="100%" id="morning">
                            	<th>Sl#</th><th>Reference</th><th>Sales Order</th><th>Supplier</th><th>Order Date</th><th>Due Date</th>
                				<?php 
                				    $sql = "SELECT
                            		sorder.order_no,
                            		sorder.reference,sorder.sales_order,sorder.dimension_id, '' as tmp,
                            		supplier.supp_name,
                            		location.location_name,
                                        sorder.is_closed,
                            		sorder.ord_date,
                                    sorder.required_by,
                            		supplier.curr_code,
                                    sorder.total AS OrderValue,
                            		Sum(line.required_by BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 10 DAY)
                            		AND (line.quantity_ordered > line.quantity_received)) As NearDue,
                                    Sum(line.quantity_ordered) as qty_ordered,
                                    Sum(line.quantity_received) as qty_received,
                        so.reference as so_ref
                            		FROM 0_service_orders as sorder
                LEFT JOIN 0_sales_orders so ON sorder.sales_order = so.order_no,
                0_service_order_details as line, 0_suppliers as supplier, 0_locations as location WHERE sorder.order_no = line.order_no
                            AND sorder.ord_date >= '2020-04-01'                             		
                            AND sorder.supplier_id = supplier.supplier_id
                            		AND location.loc_code = sorder.into_stock_location  
                                    AND sorder.is_closed=0 
                                    AND line.quantity_ordered > line.quantity_received  
                                    GROUP BY sorder.order_no";
                					   $result = mysqli_query($conn, $sql);
                					   $slno = 0;
                					   if (mysqli_num_rows($result) > 0) {
                					       while($row = mysqli_fetch_assoc($result)) {
                					           if ($row['NearDue']>0)
                					           {
                					               $slno++;
                					               echo "<tr>";
                					               echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $slno . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['reference'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['so_ref'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . $row['supp_name'] . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['ord_date'])) . "</td>";
                    					           echo "<td align='left' style='font-family: Arial, sans-serif; color: #333333; font-size: 12px;'>" . date("d-m-Y", strtotime($row['required_by'])) . "</td>";
                    					           echo "</tr>";
                					           }
                					       }
                					   }
                                ?>
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>


    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 15px;">
            <table border="0" cellpadding="0" cellspacing="0" width="800" class="responsive-table">
                <tr>
                    <td>
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <!-- COPY -->
                                <td align="center" style="font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Have a Nice Day!</td>
                            </tr>
                            
                            
                        </table>
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
    <tr>
        <td bgcolor="#ffffff" align="center" style="padding: 20px 0px;">
            <!--[if (gte mso 9)|(IE)]>
            <table align="center" border="0" cellspacing="0" cellpadding="0" width="800">
            <tr>
            <td align="center" valign="top" width="800">
            <![endif]-->
            <!-- UNSUBSCRIBE COPY -->
            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center" style="max-width: 800px;" class="responsive-table">
                <tr>
                    <td align="center" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">
                        Turqosoft
                        <br>
                        
                        <span style="font-family: Arial, sans-serif; font-size: 12px; color: #444444;">&nbsp;&nbsp;</span>
                        
                    </td>
                </tr>
            </table>
            <!--[if (gte mso 9)|(IE)]>
            </td>
            </tr>
            </table>
            <![endif]-->
        </td>
    </tr>
</table>

	<?php 
	   mysqli_close($conn);
    ?>


</body>
</html>
