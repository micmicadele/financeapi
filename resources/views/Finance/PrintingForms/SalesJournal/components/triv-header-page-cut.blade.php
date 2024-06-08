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

 <div style=" position:relative; width:265mm; left:0mm; top:8mm; height:7mm; font-size:11px;">

     <table width="100%" cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
         <tr>
             <th width="20mm" style="text-align:center" bgcolor="#C0C0C0">
                 Date
             </th>
             <th width="30mm" style="text-align:center" bgcolor="#C0C0C0">
                 Contract No.
             </th>
             <th colspan=2 width="80mm" style="text-align:center" bgcolor="#C0C0C0">
                 Buyer's Name
             </th>

             <th colspan="2" width="50mm" style="text-align:center" bgcolor="#C0C0C0">
                 Contract Receivable
             </th>
             <th colspan=2 width="50mm" style="text-align:center" bgcolor="#C0C0C0">
                 Sales
             </th>
             <th width="30mm" style="text-align:center" bgcolor="#C0C0C0">
                 Remarks
             </th>
         </tr>
     </table>
 </div>
 <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; font-size:12px;">
