 <!-- Define header and footer blocks before your content -->
   <header>
            <table style="font-size: 15px; border-bottom: solid 1px black; width: 100%;">
                <td>
                    <div style="font-size: 17px;"><b>{{ $header['branch_name'] }}</b></div>
                    <div>Schedule of Sales and Discount of Senior Citizen</div>
                     <div>{{$header['covered_period']}}</div>
                </td>
            </table>
     <table border=1 style='font-size:10px; color:#222;'>
         <tr>
              <th width='35mm'  height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       Transaction Date
                   </th>
                   <th width='50mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      Name of Senior Citizen
                   </th>
                   <th width='35mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       OSCA ID No.
                   </th>
                   <th width='17mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                     OR Number
                   </th>
                   <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                     Gross Sales
                   </th>
                    <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                     Discount
                   </th>
                    <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                     Net Sales
                   </th>
         </tr>
     </table>
 </header>
