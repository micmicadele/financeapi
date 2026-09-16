 <!-- Define header and footer blocks before your content -->
 <header>
     <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
         <td>
             <div><b>JOURNAL VOUCHER SUMMARY</b></div>
             <div style="text-transform: uppercase;"><b>{{ $header['branch_name'] }}</b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>FOR THE MONTH OF
                     {{$header['month'] . ' '. $header['year'] }} </b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>PERIOD COVERAGE: </b>{{ $header['period'] }}</div>
         </td>
     </table>
     <table style='font-size:11px; width:100%;'>
         <tr>
             <th width='20mm' height='16'
                 style='text-align: center;padding:0mm;border-right: .01mm solid #000;border-left: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 ACCOUNT CODE
             </th>
             <th width='121.5mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 ACCOUNT NAME
             </th>
             <th width='29mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 DEBIT
             </th>
             <th width='29mm' height='16'
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 CREDIT
             </th>
         </tr>
     </table>
 </header>
