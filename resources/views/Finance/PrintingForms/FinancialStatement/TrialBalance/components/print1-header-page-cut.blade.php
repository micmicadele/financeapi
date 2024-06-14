 {{-- add footer --}}
 <div style="position: fixed; bottom: 0px; left: 0px; top:185mm; right: 0px;">
     <table style='width: 100%;'>
         <tr style="border-top: solid 1px #A7A7A7;">
             <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
             </td>
             <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
             </td>
         </tr>
     </table>
 </div>
 <div style="page-break-after: always; "></div>
 <div
     style="position:absolute; width:15mm; height:8mm; left:0mm; top:-15mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
 </div>
 <div
     style="text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:-15mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
     &nbsp;&nbsp;&nbsp;<b>SALES JOURNAL</b>
 </div>
 <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:-8mm;">
     <img src="eg_logo.png" width=250 height=70 />
 </div>

 <br />

 <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:-5mm; font-size:12px;">
     <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
     <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
 </div>

 <div style='position:absolute; width:100mm; height:5mm; left:0mm; top: 8mm; font-size:12px;'>
     <b>{{ $mother_key }}</b>
 </div>

 <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:5mm; font-size:12px;">
     <b>{{ $header['period_covered'] }}</b>
 </div>

 <div style=" position:relative; width:255mm; left:0mm; top:8mm; height:7mm; font-size:11px;">

     <table width="100%" cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
         <tr>
             <th width='238' height='8' rowspan='2' style='text-center' bgcolor='#C0C0C0'>
                 Accounting
                 Title</th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Beginning
                 Balance</th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Sales Journal
             </th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Cash
                 Receipts<br />Journal</th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Voucher
                 Register<br />Book</th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Check
                 Register<br />Book</th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Journal
                 Voucher</th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Total Balance
             </th>
             <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Ending
                 Balance</th>
         </tr>
         <tr>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit</th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit</th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit</th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
             </th>
             <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
             </th>
         </tr>
     </table>
 </div>
 <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; font-size:12px;">
