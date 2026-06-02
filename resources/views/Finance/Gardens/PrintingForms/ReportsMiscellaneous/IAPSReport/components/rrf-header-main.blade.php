 <!-- Define header and footer blocks before your content -->
 <header>
     <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
         <td>
             <div><b>REPLENISHMENT OF REVOLVING FUND</b></div>
             <div style="text-transform: uppercase;"><b>{{ $header['branch_name'] }}</b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>FOR THE MONTH OF
                     {{$header['month'] .' '. $header['year']}} </b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>PERIOD COVERAGE: </b>{{ $header['period'] }}</div>
         </td>
     </table>
     <table style='font-size:10px; color:#222;'>
         <tr>
             <th width='19mm' height='16'
                 style='text-align: center;padding:0mm;border-right: .01mm solid #000;border-left: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 RRF #
             </th>
             <th width='19mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 RRF DATE
             </th>
             <th width='160mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 PARTICULARS
             </th>
             <th width='20mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 RRV #
             </th>
             <th width='17mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 RRV DATE
             </th>
             <th width='15mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 AMOUNT
             </th>
             <th width='70mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 CV #
             </th>
             <th width='15mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 AL #
             </th>
         </tr>
     </table>
 </header>
