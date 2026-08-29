# Untracked Hostel AJAX Findings

## assign_allot.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/assign_allot.php`
Lines: 24
8: $sql="update Allocation_table set Allocation_table.warden_id=rooms.assist_warden from Allocation_table inner join rooms on
9: Allocation_table.SID=rooms.SlNo and Allocation_table.STATUS like 'PAID'";
21: echo $htm;

## attenqr.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/attenqr.php`
Lines: 113
15: $regno=$_GET['reg_no'];
22: $db->squery('allotment_view','regno, name, institution, room_no, hostel_id ','status=\'PAID\' and regno=\''.$regno.'\'');
32: $data["room_no"]=$dat->room_no;
33: $data["hostel_id"]=$dat->hostel_id;
44: $data["room_no"]='NA';
45: $data["hostel_id"]='NA';
62: echo 'Exception';
78: <form action="qratatten_back.php" method="post">
90: <label>Room</label>
91: <input class="form-control" type="text" name="room" value="'.$data["hostel_id"].' / '.$data["room_no"].'" readonly>
111: echo $htm;

## change_room_details.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/change_room_details.php`
Lines: 85
5: $rooms=explode('-', $_GET['room_no']);
6: $room = $rooms[1];
9: $hostel=$_GET['hostel'];
10: $room_type=$_GET['room_type'];
12: $db->mquery('allotment_view','regno, room_type',"hostel_name='$hostel' and room_no='$room' and status='PAID'");
16: $db_room_type="";
24: $db_room_type=$row->room_type;
36: $db->squery('rooms','room_type',"hostel_name='$hostel' and room_no='$room'");
39: $db_room_type=$data->room_type;
41: $db_room_type="";
44: if(strtoupper($room_type)==strtoupper($db_room_type))
48: echo "No Students in this room now. Do you wish to continue?";
54: echo $cnt . " Students are already avaliable in this room -- ".$HTML.". Do you wish to continue?";
58: echo $cnt." Student is already avaliable in this room -- ".$HTML.". Do you wish to continue?";
67: echo "Room Type Mis-match and no Students in this room now. Do you wish to continue?";
73: echo $cnt . " Room Type Mis-match and no Students are already avaliable in this room -- ".$HTML.". Do you wish to continue?";
77: echo $cnt." Room Type Mis-match and no Student is already avaliable in this room -- ".$HTML.". Do you wish to continue?";

## get_bed_details.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/get_bed_details.php`
Lines: 150
7: $hostel=$_GET['val'];
13: $db->mquery('rooms','*',' hostel_name like \''.$hostel.'\'','room_no');
15: $HTML= '<h3> Details for '.$hostel.'</h3>';
22: $HTML=$HTML.'<input type="hidden" name="hostel_id" value="'.$row->hostel_id.'">
23: <input type="hidden" name="hostel_name" value="'.$row->hostel_name.'">
26: <th style="width:19%">Hostel</th>
28: <th style="width:5%">Room No.</th>
29: <th style="width:25%">Room Type</th>
30: <th style="width:8%">No. of Beds</th>
34: <th style="width:10%">Update Required?</th>
40: <select class="form-control" name="hostel[]">
41: <option value ="'.$row->hostel_id.'#'.$row->hostel_name.'">'.$row->hostel_name.'</option>
44: $db->mquery('rooms','distinct hostel_id, hostel_name','','hostel_name');
48: $HTML=$HTML. '<option value ="'.$row2->hostel_id.'#'.$row2->hostel_name.'">'.$row2->hostel_name.'</option>';
51: $HTML=$HTML. '</select>
55: <select class="form-control" name="gender[]">
60: </select>
63: <input class="form-control" name="room_no[]" required type="text" value="'.$row->room_no.'">
66: <input type="hidden" name="hostel_row[]" value="'.$row->SlNo.'">
67: <select class="form-control" name="room_type[]">
68: <option value ="'.$row->room_type.'">'.$row->room_type.'</option>
74: <option value="AC Attached (DLX Room)">AC Attached (DLX Room)</option>
75: <option value="AC (DLX Room)">AC (DLX Room)</option>
76: <option value="Non-AC Attached (DLX Room)">Non-AC Attached (DLX Room)</option>
77: <option value="Non-AC (DLX Room)">Non-AC (DLX Room)</option>
80: </select>
83: <select class="form-control" name="no_of_beds[]">
84: <option value ="'.$row->no_of_beds.'">'.$row->no_of_beds.'</option>
101: </select>
105: <select class="form-control" name="stud_year[]">
117: </select>
120: <select class="form-control" name="priority[]">
126: </select>
129: <select class="form-control" name="status[]">
134: </select>
137: <label><input type="checkbox" name=update_rows[] value="'.$i.'">Update?</label>
147: echo $HTML;

## hostel_details.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/hostel_details.php`
Lines: 185
7: $hostel=$_GET['val'];
8: if($hostel=='All')
10: $hostel='%';
13: $key=$_GET['key'];
19: $sql='row_id, hostel_id, hostel_name, gender, room_type, room_capacity, no_of_beds, status, h_priority,
20: (SELECT     COUNT(REG_NO) AS Expr1
21: FROM          Allocation_table
22: WHERE      (SID = bed_details.row_id)) AS room_booked,
23: (SELECT     COUNT(REG_NO) AS Expr1
24: FROM          Allocation_table
25: WHERE      (SID = bed_details.row_id) and status=\'PAID\') AS allotted,
26: (SELECT     COUNT(REG_NO) AS Expr1
27: FROM          Allocation_table
28: WHERE      (SID = bed_details.row_id) and status<>\'PAID\') AS held';
29: $db->mquery('bed_details',$sql,"HOSTEL_NAME like '$hostel' and status='1'",'gender,hostel_id,room_type');
32: $HTML= '<h3> Details for '.$_GET['val'].'</h3>';
35: <td>Hostel Name</th>
36: <th>Bed Type</th>
37: <th>Room Type</th>
39: <th>Total Beds</th>
40: <th>Beds Confirmed</th>
41: <th>Beds Held</th>
42: <th>Beds Free</th>
46: $B=$row->no_of_beds-($row->allotted+$row->held);
48: <td><!--<a href="#" onclick="hostel_detailed(\''.$row->hostel_id.'\',\''.$hostel.'\')">-->'.$row->hostel_name.'</a></td>
49: <td>'.$row->room_capacity.'</td>
50: <td>'.$row->room_type.'</td>
52: <td>'.$row->no_of_beds.'</td>
60: echo $HTML;
64: //$room=$_GET['room'];
69: //$db->mquery('room_selector','*','(room_type=\''.$room.'\') and (hostel_name like \''.$hostel.'\') ','CASE IsNumeric(room_no) WHEN 1 THEN Replicate(\'0\', 4 - Len(room_no)) + room_no ELSE room_no END');
70: if($_GET['val']=='All')
72: $db->mquery_group('room_selector',' hostel_name, room_type, no_of_beds as room_no, SUM(no_of_beds) AS no_of_beds, SUM(occupied) AS occupied',' (hostel_name like \''.$hostel.'\')
74: ','hostel_name, room_type, no_of_beds');
79: $db->mquery('room_selector','*',' (hostel_name like \''.$hostel.'\')
81: ','room_type, room_no');
84: $htm="<h4>Details of ".$_GET['val']."  </h4><table class='table table-striped table-bordered'>
87: <!--<th>Room Id</th>-->";
88: if($_GET['val']=="All")
91: <th style='text-align:center;'>Hostel</th>
92: <th style='text-align:center;'>Bed Type</th>
96: $htm=$htm."<th style='text-align:center;'>Room No</th>";
98: <th style='text-align:center;'>Room Type</th>
99: <th style='text-align:center;'>Room Capacity</th>
101: <th style='text-align:center;'>Free Beds</th>
109: if($_GET['val']=="All")
111: $htm=$htm."<td>".$row->hostel_name."</td>";
112: $htm=$htm."<td style='text-align:center;'>".$row->room_no."</td>";
116: $htm=$htm."<td style='text-align:center;'>".$row->room_no."</td>";
119: $htm=$htm."<td style='text-align:left;'>".$row->room_type."</td>";
120: $htm=$htm."<td style='text-align:center;'>".$row->no_of_beds."</td>";
122: $htm=$htm."<td style='text-align:center;'>".($row->no_of_beds-$row->occupied)."</td>";
130: if($_GET['val']=='All')
133: $db->mquery_group('room_selector',' hostel_name, SUM(no_of_beds) AS no_of_beds, SUM(occupied) AS occupied',' (hostel_name like \''.$hostel.'\') ','hostel_name');
136: $htm=$htm."<h4>All Hostel Details</h4><table class='table table-striped table-bordered'>
142: <th style='text-align:Left;'>Hostel</th>
143: <th style='text-align:center;'>No of Beds</th>
145: <th style='text-align:center;'>Free Beds</th>
152: $htm=$htm."<td style='text-align:left;'>".$row->hostel_name."</td>";
153: $htm=$htm."<td style='text-align:center;'>".$row->no_of_beds."</td>";
155: $htm=$htm."<td style='text-align:center;'>".($row->no_of_beds-$row->occupied)."</td>";
157: $tfree=$tfree+($row->no_of_beds-$row->occupied);
176: echo "error in connection";
179: echo $htm;

## regn.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/regn.php`
Lines: 357
3: $reg_no=$_GET['regno'];
4: //$key=$_GET['key'];
16: $db->squery('registration left outer join login on registration.regno = login.uid','
37: $db->squery('Allotment','*','reg_no=\''.$reg_no.'\' and year=
38: (select top 1 year from current_year where type=\'admission\' and institution like \''.$data_2->institution.'\')
39: ','allocation_date desc');
74: <td>Hostel</td> <td>'.$data->hostel_name.'</td>
77: <td>Room Number</td> <td>'.$data->room_no.'</td>
80: <td>Room Type</td> <td>'.$data->allotment_type . ' Beded, '. $data->room_type.'</td>
86: <td>Payment Amount</td> <td>
91: <td>Registration Date</td> <td>'.$data->allocation_date.'</td>
97: <td>Payment Details</td> <td>';
99: $db->mquery('Payment_details','*',"
104: $htm=$htm. '<br><br><a href="print_bill.php?tn_kare_id='.$row_bill->PAYMENT_ID.'" target="_balnk">Click Here to Print Online Payment Acknowledgement dt.'.$row_bill->CONFORM_DATE.' </a>';
112: <td>Allocation Status</td> <td>'. "Room Not Yet Booked" .'</td>
119: <td>Allocation Status</td> <td>'. $data->status.'</td>
122: if($data->payment_status=='Success' and $data->status=='PAID' and $data->completion_status=='Completed')
144: <h4><a href="print_bill.php?tn_kare_id='.$data->pay_payment_id.'" target="_balnk">Click Here to Print the bill. </a>
148: elseif($data->payment_status!='DD_Request')
151: $db->mquery('payment_declined','*','REG_NO=\''.$reg_no.'\' and year=(select top 1 year from current_year where type=\'admission\') and mode=\'ATOM\'','CONFORM_DATE DESC');
175: $htm=$htm.'<td><a href="#" onclick="del(\''.$row->PAYMENT_ID.'\')">Re Request</a></td>';
182: $trans_id=$row->PAYMENT_ID;
183: $trans_amt=$row->PAYMENT_AMOUNT;
208: elseif($data->payment_status=='DD_Request')
211: $db->squery('payment_details','*','REG_NO=\''.$reg_no.'\' and year=(select top 1 year from current_year where type=\'admission\') and mode=\'DD\'','CONFORM_DATE DESC');
256: $db->mquery('payment_declined','*','REG_NO=\''.$reg_no.'\' and year=(select top 1 year from current_year where type=\'admission\')','CONFORM_DATE DESC');
279: $htm=$htm.'<td><a href="#" onclick="del(\''.$row->PAYMENT_ID.'\')">Re Request</a></td>';
285: $trans_id=$row->PAYMENT_ID;
286: $trans_amt=$row->PAYMENT_AMOUNT;
311: echo "<center>".$s_details[0]." / ".$s_details[1]." / ".$s_details[2]."</center><br><br>";
315: echo "<center>Not Yet Registered!</center><br><br>";
319: $htm=$htm.'<tr>No Room Registration Details Available</td>
332: function del(regno)
337: success: function(data){
342: //alert("Updated");
347: window.location.href = window.location.pathname + window.location.search + window.location.hash;
356: echo $htm;

## update_fee.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/update_fee.php`
Lines: 431
3: $reg_no=$_GET['regno'];
5: //$key=$_GET['key'];
17: $db->squery('registration left outer join login on registration.regno = login.uid','
39: $db->squery('Allotment','*','reg_no=\''.$reg_no.'\' and year=
40: (select top 1 year from current_year where type=\'admission\' and institution like \''.$s_details[6].'\')
41: ','allocation_date desc');
45: //$payid=$data->pay_payment_id;
72: <td>Hostel</td> <td>'.$data->hostel_name.'</td>
75: <td>Room Number</td> <td>'.$data->room_no.'</td>
78: <td>Room Type</td> <td>'.$data->allotment_type . ' Beded, '. $data->room_type.'</td>
84: <td>Payment Amount</td> <td>'.$data->due.'</td>
87: <td>Registration Date</td> <td>'.$data->allocation_date.'</td>
95: <td>Payment Details</td> <td>'.$data->completion_status . " / AMT PAID".$data->amount_paid.'</td>
100: <td>Allocation Status</td> <td>'. "Room Not Yet Booked" .'</td>
107: <td>Allocation Status</td> <td>'. $data->status.'</td>
133: $db->mquery('payment_declined','*','REG_NO=\''.$reg_no.'\' ','CONFORM_DATE DESC');
157: $htm=$htm.'<td><a href="#" onclick="del(\''.$row->PAYMENT_ID.'\')">Re Request</a></td>';
165: //$trans_id=$row->PAYMENT_ID;
166: //$trans_amt=$row->PAYMENT_AMOUNT;
229: $db->mquery('payment_declined','*','REG_NO=\''.$reg_no.'\' ','CONFORM_DATE DESC');
252: $htm=$htm.'<td><a href="#" onclick="del(\''.$row->PAYMENT_ID.'\')">Re Request</a></td>';
258: $trans_id=$row->PAYMENT_ID;
259: $trans_amt=$row->PAYMENT_AMOUNT;
284: echo "<center>".$s_details[0]." / ".$s_details[1]." / ".$s_details[2]."</center><br><br>";
288: echo "<center>Not Yet Registered!</center><br><br>";
292: $htm=$htm.'<tr>No Room Registration Details Available</td>
305: function del(regno)
310: success: function(data){
315: //alert("Updated");
320: window.location.href = window.location.pathname + window.location.search + window.location.hash;
328: $db->mquery('Payment_details  left outer join Allocation_table
329: on Payment_details.REG_NO=Allocation_table.REG_NO and Payment_details.year=Allocation_table.year','
330: Payment_details.REG_NO,
331: Payment_details.year,
332: Payment_details.PAYMENT_ID,
333: Payment_details.TRANS_DATE,
334: Payment_details.STATUS,
335: Payment_details.MODE,
336: Payment_details.PAYMENT_AMOUNT,
337: Payment_details.BANK_REF_ID,
338: Allocation_table.payment_id as pid ','Payment_details.REG_NO=\''.$reg_no.'\'','Payment_details.TRANS_DATE desc');
348: <th>Payment_id</th>
362: <td>'.$row3->PAYMENT_ID.'</td>
363: <td>'.($row3->PAYMENT_ID==$row3->pid ? 'Yes':'No').'</td>
364: <td>'.$row3->PAYMENT_AMOUNT.'</td>
378: <form action="update_fee_status_back.php" method="post">
386: <div class="col-md-6">Current Payment ID</div>
394: <div class="col-md-6">Payment ID to be updated</div>
399: <div class="col-md-6">Payment Date</div>
406: <select class="form-control" name="pay_mode">
409: </select>
413: <div class="col-md-6">Primary / Second Payment</div>
415: <select class="form-control" name="isprimary">
417: <option value="Second">Second payment/Additional Payment</option>
418: </select>
422: <input type="submit" value="Update" >
430: echo $htm;

## xls.php
Source: `/tmp/hostel_legacy_reaudit/hostels.kalasalingam.ac.in/ajax/xls.php`
Lines: 114
9: $hostel=$_GET['val'];
12: $filename = "$hostel".date("dmY").".xls"; // File Name
14: if($hostel=="All")
16: $hostel='%';
27: if($hostel=="PAYLATER")
30: $hostel='%';
37: header("Content-Disposition: attachment; filename=\"$filename\"");
38: header("Content-Type: application/vnd.ms-excel");
39: $sql="SELECT     appl_no, regno, name, mobile, institution, degree, course, ALLOTMENT_TYPE as bed_type,
40: joining_batch as curr_year, father, father_mobile,ROOM_NO, ROOM_TYPE, MESS_ID, completion_status,
41: due, amount_paid, hostel_name, STATUS, payment_made_for, food_diet, faculty_advisor, warden_id
43: WHERE     (STATUS = 'PAID') and hostel_name like '$hostel'  order by hostel_name, len(ROOM_NO), ROOM_NO, ROOM_TYPE ";
46: SELECT     HOSTEL_NAME AS HOSTEL_ID, ROOM_TYPE, ALLOTMENT_TYPE, ROOM_NO, REG_NO, MESS AS MESS_ID, PAYMENT_AMOUNT,ASST_WARDEN, PAY_STATUS, CASE WHEN ALLOC_STATUS IS NULL THEN \'BOOKING CANCELLED\' ELSE ALLOC_STATUS END AS ALLOC_STATUS,
47: (SELECT     COUNT(REG_NO) AS cntt
49: WHERE      (ROOM_NO = Allotment.ROOM_NO) AND (HOSTEL_NAME = Allotment.HOSTEL_NAME)) AS cnt,
51: FROM         Allotment where HOSTEL_NAME =\''.$hostel.'\' and
52: ROOM_NO in (select room_no from roomdetails where '.$aw.')
53: GROUP BY HOSTEL_NAME, ROOM_TYPE, ALLOTMENT_TYPE, ROOM_NO, REG_NO, MESS, PAYMENT_AMOUNT, ASST_WARDEN, PAY_STATUS, ALLOC_STATUS,  name, institution, degree, curr_year
55: CASE IsNumeric(room_no) WHEN 1 THEN Replicate(\'0\', 4 - Len(room_no)) + room_no ELSE room_no END
66: echo "Sl.No.\tRoom_No\tApplication_No\tReg_No\tName\tMobile_No\tInstitution\tDegree\tCourse\tYear\tFather\tFather_Mobile\tbed_type\tRoom_Type\tMess_Type\tFood_Diet\tPayment_For\tAmout_Due\tAmount_Paid\tHostel_Name\t Status\tPayment_Status\tFA ID\tWarden ID\r\n";
75: $row_xl[]=$row['ROOM_NO'];
88: $row_xl[]=$row['bed_type'];
89: $row_xl[]=$row['ROOM_TYPE'];
94: $row_xl[]=$row['payment_made_for'];
99: $row_xl[]=$row['hostel_name'];
108: echo implode("\t", array_values($row_xl)) . "\r\n";
