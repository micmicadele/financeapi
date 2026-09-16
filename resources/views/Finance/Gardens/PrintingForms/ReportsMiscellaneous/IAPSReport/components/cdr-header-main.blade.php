 <!-- Define header and footer blocks before your content -->
 <header>
     <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
         <td>
             <div><b>CHECK REGISTER BOOK</b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>{{ $header['branch_name'] }}</b></div>

             <div style="text-transform: uppercase;font-size:12px"><b>FOR THE MONTH OF
                     {{$header['month'].' '. $header['year']}} </b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>PERIOD COVERAGE: </b>{{ $header['period'] }}</div>
         </td>
     </table>
     <table style='font-size:10px; color:#222;'>
         <tr>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;padding:0mm;border-right: .01mm solid #000;border-left: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 DATE
             </th>
             <th width='105.5mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 PAYEE
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 RFV #
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 DV #
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 CHECK #
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 AMOUNT
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 STATUS
             </th>
     </table>
 </header>
