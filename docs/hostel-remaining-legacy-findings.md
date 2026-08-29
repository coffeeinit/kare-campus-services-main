# Remaining Hostel Legacy Findings

This document records behavior extracted from the archived PHP source before implementing replacements. It is a reference map, not executable legacy code.

## additional_payment.php
Source: `hostels.kalasalingam.ac.in/additional_payment.php`
Lines: 241
2: include_once("header.php");
4: if(session_status()===PHP_SESSION_NONE){session_start();}
5: $roles=$_SESSION['role'];
32: Payment Approval<small></small> <!-- Edit Here -->
41: <a href="additional_payment.php">Payment Approval</a> <font color="red"></font> <!-- Edit Here -->
57: require_once("database/connect.php");
62: $db->mquery('Payment_details','REG_NO, PAYMENT_ID, TRANS_DATE, PAYMENT_AMOUNT, STATUS, MODE',
73: <th>PAYMENT ID</th>
92: $htm=$htm."<td>".$row->PAYMENT_ID."</td>";
94: $htm=$htm."<td>".$row->PAYMENT_AMOUNT."</td>";
99: $htm=$htm.'<td><!--<a href="javascript:void(0)" onclick="Accept(\''.$row->PAYMENT_ID.'\');" >Approve</a> -->
100: &nbsp;&nbsp;<a href="javascript:void(0)" onclick="Decline(\''.$row->PAYMENT_ID.'\');">Decline</a>
123: and year=(select top 1 year from current_year where type=\'admission\' and institution like fee_mismatch.institution)
240: <?php include_once("jscript_core.php"); ?>
241: <?php include_once("footer.php"); ?>

## aw_leave_rep.php
Source: `hostels.kalasalingam.ac.in/aw_leave_rep.php`
Lines: 163
1: <?php $parent_menu="hrm";$menu_name="aw_leave_appl_rep";
2: include_once("header.php");
3: //include_once("assets/rc4.php");
4: if(session_status()===PHP_SESSION_NONE){session_start();}
6: $roles=$_SESSION['role'];
33: Leave Applications<small></small> <!-- Edit Here -->
42: <a href="#">Leave Applications</a> <font color="red"></font> <!-- Edit Here -->
46: <?php echo $_SESSION['hostel_id'];?>
50: <?php echo $_SESSION['sid'];?>
66: //print_r($_SESSION['hostel_id']);
67: require_once("database/connect.php");
70: $uname=$_SESSION['sid'];
82: <form class="well form-horizontal" action="" method="post">
92: <th style="text-align:center;">Leave History</th>
110: <td><button class="btn btn-warning" onclick="leave_rep(\''.$row->regno.'\');">Click Here</button></td>
120: <button class="btn btn-warning" onclick="leave_rep(\'ALL\');">Click Here for all Leave History</button>
144: function leave_rep(regno)
146: var htm='<form action="aw_report.php" method="post" target="_blank" id="fa_submmit">';
150: htm+=' <input type="hidden" value="leave" name="report">';
155: window.location="aw_leave_rep.php";
162: <?php include_once("jscript_core.php"); ?>
163: <?php include_once("footer.php"); ?>

## billdesk_query_test.php
Source: `hostels.kalasalingam.ac.in/billdesk_query_test.php`
Lines: 178
66: $ch = curl_init();
67: curl_setopt($ch, CURLOPT_POST, 1);
68: curl_setopt($ch, CURLOPT_POSTFIELDS, $toSend);
69: curl_setopt($ch, CURLOPT_URL, $postUrl);
70: curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
71: curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
72: curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
74: $out = curl_exec($ch);
77: die(curl_error($ch));
78: curl_close($ch); // close cURL handler
86: require_once("database/connect.php");
102: $rdata=$db->update('Payment_Details',$u_fields,'PAYMENT_ID=\''.$tid.'\'');
112: $rdata=$db->update('Allocation_table',$m_fields,'(reg_no=(select top 1 reg_no from payment_details where PAYMENT_ID=\''.$tid.'\')) and payment_id=\''.$tid.'\'');
117: // update sis bill
118: include 'sis_bill.php';
141: $rdata=$db->update('Payment_Details',$u_fields,'PAYMENT_ID=\''.$tid.'\'');
151: $rdata=$db->update('Allocation_table',$m_fields,'(reg_no=(select top 1 reg_no from payment_details where PAYMENT_ID=\''.$tid.'\')) and payment_id=\''.$tid.'\'');

## call_api.php
Source: `hostels.kalasalingam.ac.in/call_api.php`
Lines: 101
11: $ch = curl_init($apiUrl);
28: curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
29: curl_setopt($ch, CURLOPT_POST, true);
30: curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
31: curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Content-Length: ' . strlen(json_encode($data))]);
33: $response = curl_exec($ch);
34: if (curl_errno($ch)) {
35: //echo "cURL error: " . curl_error($ch);
37: $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
43: curl_close($ch);
52: $ch = curl_init($apiUrl);
71: curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
72: curl_setopt($ch, CURLOPT_POST, true);
73: curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
74: curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Content-Length: ' . strlen(json_encode($data))]);
76: $response = curl_exec($ch);
77: if (curl_errno($ch)) {
78: //echo "cURL error: " . curl_error($ch);
80: $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
86: curl_close($ch);

## chk_status.php
Source: `hostels.kalasalingam.ac.in/chk_status.php`
Lines: 141
2: include_once("header.php");
54: <form name="report" action="#" class="well form-horizontal" method="post"  id="report">
122: function leave_rep(regno)
124: var htm='<form action="aw_report.php" method="post" target="_blank" id="fa_submmit">';
128: htm+=' <input type="hidden" value="leave" name="report">';
140: <?php include_once("jscript_core.php"); ?>
141: <?php include_once("footer.php"); ?>

## coe_api.php
Source: `hostels.kalasalingam.ac.in/coe_api.php`
Lines: 111
7: require_once("database/connect.php");

## fa_leave_rep.php
Source: `hostels.kalasalingam.ac.in/fa_leave_rep.php`
Lines: 163
1: <?php $parent_menu="hrm";$menu_name="leave_appl_rep";
2: include_once("header.php");
3: //include_once("assets/rc4.php");
4: if(session_status()===PHP_SESSION_NONE){session_start();}
6: $roles=$_SESSION['role'];
33: Leave Applications<small></small> <!-- Edit Here -->
42: <a href="#">Leave Applications</a> <font color="red"></font> <!-- Edit Here -->
46: <?php echo $_SESSION['hostel_id'];?>
50: <?php echo $_SESSION['sid'];?>
66: //print_r($_SESSION['hostel_id']);
67: require_once("database/connect.php");
70: $uname=$_SESSION['sid'];
82: <form class="well form-horizontal" action="" method="post">
92: <th style="text-align:center;">Leave History</th>
110: <td><button class="btn btn-warning" onclick="leave_rep(\''.$row->regno.'\');">Click Here</button></td>
120: <button class="btn btn-warning" onclick="leave_rep(\'ALL\');">Click Here for all Leave History</button>
144: function leave_rep(regno)
146: var htm='<form action="fa_report.php" method="post" target="_blank" id="fa_submmit">';
150: htm+=' <input type="hidden" value="leave" name="report">';
155: window.location="fa_leave_rep.php";
162: <?php include_once("jscript_core.php"); ?>
163: <?php include_once("footer.php"); ?>

## gate.php
Source: `hostels.kalasalingam.ac.in/gate.php`
Lines: 305
5: if(session_status()===PHP_SESSION_NONE){session_start();}
7: if(isset($_SESSION['role']))
9: $roles=$_SESSION['role'];
11: if(!in_array("gate", unserialize($roles))
67: <form id="close_button" style="display:none" method="post" action="#" onmousemove="reg_focus();" onclick="reg_focus();">
97: <label><h3>LEAVE / PERMISSION</h3></label>
159: url: "ajax/gate.php?reg_no="+regno,
285: url: 'refresh_session.php',
295: var client="<?php echo $_SESSION['sid']; ?>";

## gateqr.php
Source: `hostels.kalasalingam.ac.in/gateqr.php`
Lines: 318
5: if(session_status()===PHP_SESSION_NONE){session_start();}
7: if(isset($_SESSION['role']))
9: $roles=$_SESSION['role'];
11: if(!in_array("gate", unserialize($roles))
40: <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
62: <!--<form method="post" action="#" onmousemove="reg_focus();" onclick="reg_focus();">-->
63: <button class="btn btn-success" id="open_button" onclick="openFullscreen()">Open QR Scanner</button>
65: <form id="close_button" style="display:none" method="post" action="#"  >
95: <label><h3>LEAVE / PERMISSION</h3></label>
123: let html5QrcodeScanner = new Html5QrcodeScanner(
125: { fps: 10, qrbox: {width: 250, height: 250} },
128: html5QrcodeScanner.render(onScanSuccess, onScanFailure);
184: url: "ajax/gate.php?reg_no="+regno,
310: url: 'refresh_session.php',

## newmailfunction.php
Source: `hostels.kalasalingam.ac.in/newmailfunction.php`
Lines: 84
7: require_once("database/connect.php");
13: (select emailid, min(last_access_date) as min_date, max(last_access_date) as max_date
31: function sent_mail($url, $to, $cc=null, $bcc=null, $subject=null, $body=null)
58: $ch = curl_init($url);
59: curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
60: curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // follow redirects response
61: curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
62: curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
63: $result = curl_exec($ch);
64: curl_close($ch);
68: require_once("database/connect.php");

## select.php (Hostel)
Source: `hostels.kalasalingam.ac.in/select.php`

The Hostel version is the accommodation selection and payment handoff form. Its semester/year, bed type, room type, Hostel, diet, mess type, and payable amount inputs are mapped to `hostel_application_preferences`; payment handoff remains a separate integration boundary.

## select.php (Transport)
Source: `transport.kalasalingam.ac.in/select.php`
Lines: 428
2: //session_start();
4: //unset($_SESSION['sid']);
5: //session_destroy();
11: include_once("header.php");
12: session_start();
13: $_SESSION['page_load']=0;
16: //include "covid_spl_booking_chk.php";
17: require_once("database/connect.php");
20: $key=$_SESSION['sid'];
22: $db->squery('Payment_declined',' COUNT(REG_NO) AS cnt',' (MODE = \'Offline\') and (REG_NO=\''.$key.'\')');
41: amt_paid_for in ('Yearly',(select top 1 sem from transport_registration_config where status=1) + 'Semester')
50: $db->squery('transport_registration','*',' reg_id=\''.$key.'\' and academic_year=(SELECT top 1 year FROM current_year WHERE (type =\'admission\')) '.$condition2);
52: //echo"Haii"; print_r($_SESSION);
65: //echo"Haii"; print_r($_SESSION);
110: <?php //print_r($_SESSION); ?>
111: <form name="selectForm" class="well form-horizontal" action="payment.php " method="post"  id="selectForm" onsubmit="return chk();">
117: <label class="control-label col-sm-3">Select Destination</label>
120: <!--<select name="btype" id="btype" class="form-control selectpicker" style="width:100%;" onchange="get(this.value);">-->
121: <input list="points" class="form-control" id="boarding" name="boarding" style="width:100%; min-width:100px;" placeholder="Select Boarding Point">
124: //session_start();
156: <label class="control-label col-sm-3">Select the Route</label>
159: <select name="route" id ="route" class="form-control selectpicker" onchange="change(this.value);" style="width:100%;" >
160: <option value='NA' >-- Select Destination First --</option>
169: if(strtoupper($_SESSION['user']['designation'])!="STUDENT")
186: <label class="control-label col-sm-3">Payment Option</label>
190: <select name="pay_opt" id="pay_opt" class="form-control selectpicker" style="width:100%;" onchange="pay_opt_sel(this.value);">
191: <option value='Full'>Full Payment</option>
204: <select id="concession" name="concession" class="form-control selectpicker" style="width:100%;" onchange="change(this.value);">
218: <label class="control-label col-sm-3">Payment Made For</label>
222: <select name="p_for" id="p_for" class="form-control selectpicker" style="width:100%;" onchange="change(this.value);">
225: //if(isset($_SESSION['curr_sem']) and $_SESSION['curr_sem']=="EVEN")
248: <label class="control-label col-sm-3">Payment Mode</label>
251: <select id="pay_sel" name="pay_sel" class="form-control selectpicker" style="width:100%;" onchange="change_mode();">
275: <h4>If you are using offline mode, confirm your payment with the University Account Section with in 48 hours along with your allotment Slip.<br>
287: <button type="submit" class="btn btn-warning" name="submit"  align="center">Click here for payment<span class="glyphicon glyphicon-send"></span></button>
291: * On selecting destination, select the location if available or select the next near by location from your station(Direction from University to Location). <br><br>
342: alert("Select proper boarding point."); // don't allow form submission
348: alert("Please Select the proper Route Information");
427: <?php include_once("jscript_core.php"); ?>
428: <?php include_once("footer.php"); ?>

## test.php
Source: `hostels.kalasalingam.ac.in/test.php`
Lines: 25
3: //echo 'Curl: ', function_exists('curl_init') ? 'Enabled' : 'Disabled';
21: //$rdata=$db->update('Payment_Details',$u_fields,'PAYMENT_ID=\''.$txn_id.'\'');
