 <!-- Define header and footer blocks before your content -->
 <header>
     <div
         style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
     </div>

     <div
         style='text-align:left; position:absolute; width:187mm; height:8mm; left:16mm; top:0mm; background:#E3E3E3; font-size:20px; '>
         <b>GENERAL LEDGER TRANSACTIONS</b>
     </div>

     <div style='position:absolute; width:80mm; height:12mm; left:4mm; top:8mm;'>
         <img src="eg_logo.png" width=250 height=70 />
     </div>

     <br />

     <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
         <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
         <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
     </div>

     <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:20mm; font-size:12px;">
         <b>{{ $header['cut_off_date'] }}</b>
     </div>

     <div style="position:absolute; width:100%; height:7mm; left:0mm; top:28mm;">
         <table border='1' style='font-size:11px; color:#222;'>
             <tr>
                 <th width='24mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Account Entry</th>
                 <th width='25mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Reference#</th>
                 <th width='25mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Ref. Date</th>
                 <th width='60mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Particulars</th>
                 <th width='21mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Debit</th>
                 <th width='21mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Credit</th>
                 <th width='21mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Balance</th>
             </tr>
         </table>
     </div>
 </header>
