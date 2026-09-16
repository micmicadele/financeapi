 <!-- Define header and footer blocks before your content -->
 <header>
     <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
         <td>
             <div><b>{{$header['title']}}</b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>{{$header['branch_name']}}</b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>FOR THE MONTH OF
                     {{$header['month'].' '. $header['year']}} </b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>PERIOD COVERAGE: </b>{{ $header['period'] }}</div>
         </td>
     </table>
     <table style='font-size:10px; color:#222;'>
         <tr>
             <th width='20mm' height='16' rowspan="2"
                 style='text-align: center;padding:0mm;border-right: .01mm solid #000;border-left: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 DATE
             </th>
             <th width='10mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 CONTRACT NUMBER
             </th>
             <th width='90mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 BUYER / CUSTOMER
             </th>
             <th width='17mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 O.R NUMBER
             </th>
             <th width='17mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 CHECK NUMBER
             </th>
             <th width='23mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 CASH IN BANK
             </th>
             <th width='23mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 FULL PAYMENT
             </th>
             <th width='22mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 INSTALLMENT
             </th>
             <th width='22mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 DOWNPAYMENT
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 EVAT
             </th>
             <th width='85mm' height='16' colspan="3" style='text-align: center;' bgcolor='#f2f2f2'>
                 SUNDRIES
             </th>
         </tr>
         <tr>
             <th width='22mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>ACCT. CODE</th>
             <th width='22mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>DEBIT</th>
             <th width='22mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>CREDIT</th>
         </tr>
     </table>
 </header>