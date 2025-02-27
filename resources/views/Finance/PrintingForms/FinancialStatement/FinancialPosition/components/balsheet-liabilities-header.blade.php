   <!-- Define header and footer blocks before your content -->
   <header>
       <div
           style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
       </div>

       <div
           style='text-align:left; position:absolute; width:268mm; height:8mm; left:16mm; top:0mm; background:#E3E3E3; font-size:20px; '>
           <b>STATEMENT OF FINANCIAL POSITION &nbsp; {{ $header['draft'] }}</b>
       </div>

       <div style='position:absolute; width:80mm; height:12mm; left:4mm; top:8mm;'>
           <img src="eg_logo.png" width=250 height=70 />
       </div>

       <br />

       <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
           <b>{{ strtoupper($header['branch_details']?->BrLoc) }}</b> <br />
           <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']?->BrAddress) }}</p>
       </div>

       <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:20mm; font-size:12px;">
           <b>For the month of {{ $header['period_covered'] }}</b>
       </div>

       <div style="position:absolute; width:100%; height:7mm; left:0mm; top:27mm;">

           <table border=1 style='font-size:11px; color:#222; width:100%;'>
               <tr>
                   <th width='240' height='20' style='text-align:center' bgcolor='#E3E3E3'>
                       LIABILITIES AND SHAREHOLDERS EQUITY
                   </th>
                   <th width='130' height='20' style='text-align:center' bgcolor='#E3E3E3'>
                       {{ $header['start_period'] }}
                   </th>
                   <th width='130' height='20' style='text-align:center' bgcolor='#E3E3E3'>
                       {{ $header['end_period'] }}
                   </th>
                   <th width='130' height='20' style='text-align:center' bgcolor='#E3E3E3'>
                       INCREASE <br /> (DECREASE)
                   </th>
               </tr>
           </table>
       </div>
   </header>
