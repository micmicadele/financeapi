   <!-- Define header and footer blocks before your content -->
   <header>
       <div style='position:absolute; width:500mm; height:5mm; left:24mm; top:0mm; font-size:18px;'>
           <b>{{ $header->branch_location }}</b>
       </div>
       <div
           style='position:absolute; width:300mm; height:6mm; left:0mm; top:6mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
       </div>
       <div
           style='position:absolute; width:320mm; height:6mm; left:15mm; top:6mm; vertical-align:middle; background:#E3E3E3; font-size:16px; padding-left:33px;'>
           <b>CONTRACT RECEIVABLE MONITORING - EXPANSION</b>
       </div>
       <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
           Period From
           {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
       </div>

       <div style='position:absolute; width:20mm; height:6mm; left:4mm; top:0mm;'>
           <img src="eg_icon.png" width=70 height=70 />
       </div>

       <div style='position:absolute; width:100mm; height:5mm; left:313mm; top:16mm; font-size:16px; color:red;'>
           {{ $header->draft }}
       </div>

       <div style="position:absolute; width:328mm; height:7mm; left:0mm; top:24mm;">

           <table style='font-size:11px;'>
               <tr>
                   <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Contract<br />Number
                   </th>
                   <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Contract<br />Date
                   </th>
                   <th colspan='7' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Beginning Balance
                   </th>
                   <th colspan='4' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Cash Receipt Journal
                   </th>
                   <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Adjustment Entry
                   </th>
                   <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Cancelled Amount
                   </th>
                   <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Ending Balance
                   </th>
                   <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                       Remarks
                   </th>
               </tr>
               <tr>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Forward</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Recall</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Restruc</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Transfer</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Upgrd</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Downgrd</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>SJ</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>FP</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>DP</th>
                   <th width='17mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Inst
                   </th>
               </tr>
           </table>
       </div>
   </header>
