 {{-- add footer --}}

 @include('Finance.components.page-footer', ['footer_remarks' => ''])

 <div style="page-break-after: always; "></div>

 <table border='1' style='width:100%; font-size:11px; color:#222;'>
     <tr>
         <th rowspan='2' width='50mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Contract<br />Group
         </th>
         <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Contract<br />Type
         </th>
         <th colspan='7' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Beginning Balance
         </th>
         <th colspan='4' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Cash Receipt Journal
         </th>
         <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Adjustment Entry
         </th>
         <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Cancelled Amount
         </th>
         <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Ending <br /> Balance
         </th>
     </tr>
     <tr>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Forward
         </th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Recall
         </th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Restruc
         </th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Transfer
         </th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Upgrd
         </th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             Downgrd
         </th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
             SJ
         </th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Cash</th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>FP</th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>DP</th>
         <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Inst</th>
     </tr>
 </table>

 <table style="position:relative; width:100%; height:7mm; left:0mm; top:1mm; font-size:12px;">
