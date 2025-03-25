   <!-- Define header and footer blocks before your content -->
   <header>
        <div style="position:absolute;  width: 100%; height:12mm; left:2mm; top:8mm;">
            <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; font-size:12px;">
                <b>{{ $header['period_covered'] }}</b>
            </div>
            <div style="font-size:20px;">
                {{ $header['title']}}
            </div>
            <div style="font-size:10px;">
                {{ strtoupper($header['branch_details']->BrLoc) }}
            </div>

        </div>
        <div style="border: 1px solid #333333; width: 100%; margin-top: 24mm;"></div>

       <div style="position:absolute; width:100%; height:7mm; left:0mm; top:27mm;">

           <table border=1 style='font-size:11px; color:#222;'>
               <tr>
                   <th rowspan='2' width='23mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Contract<br />Number
                   </th>
                   <th rowspan='2' width='23mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Contract<br />Date
                   </th>
                   <th colspan='7' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Beginning Balance
                   </th>
                   <th colspan='4' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Cash Receipt bJournal
                   </th>
                   <th rowspan='2' width='23mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Adjustment Entry
                   </th>
                   <th rowspan='2' width='23mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Cancelled Amount
                   </th>
                   <th rowspan='2' width='23mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Ending Balance
                   </th>
                   <th rowspan='2' width='23mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Remarks
                   </th>
               </tr>
               <tr>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Forward
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Recall
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Restruc
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Transfer
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Upgrd
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Downgrd
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       SJ
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>Cash</th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>FP</th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>DP</th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>Inst</th>
               </tr>
           </table>
       </div>
   </header>
