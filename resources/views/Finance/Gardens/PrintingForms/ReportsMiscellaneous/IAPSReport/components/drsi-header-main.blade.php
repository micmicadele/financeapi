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
             <th width='33mm'
                 style='text-align: center;padding:0mm;border-right: .01mm solid #000;border-left: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 DATE
             </th>

             <th width='33mm' style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 REFERENCE DOC
             </th>
             <th width='33mm' style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 REFERENCE NO
             </th>
             <th width='85mm' style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 SUPPLIER
             </th>
             <th width='85mm' style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 PARTICULARS
             </th>
             <th width='33mm' style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 JV NUMBER
             </th>
             <th width='33mm' style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 DV NUMBER
             </th>
     </table>
 </header>
