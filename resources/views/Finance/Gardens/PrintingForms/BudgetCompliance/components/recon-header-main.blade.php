 <!-- Define header and footer blocks before your content -->
   <header>
            <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
                <td>
                    <div><b>SALES TRANSACTION</b></div>
                    <div><b>RECONCILIATION OF LISTING</b></div>
                    <div style="text-transform: uppercase; font-size:12px">TIN : {{$header['TIN']}}</div>
                    <div style="text-transform: uppercase;font-size:12px"><b>OWNER'S NAME: </b>{{ $header['branch_name'] }}</div>
                    <div style="text-transform: uppercase;font-size:12px"><b>OWNER'S TRADE NAME: </b>{{ $header['branch_name'] }}</div>
                    <div style="text-transform: uppercase;font-size:12px"><b>OWNER'S ADDRESS: </b>{{ $header['branch_address'] }}</div>
                </td>
            </table>
     <table border=1 style='font-size:10px; color:#222;'>
         <tr>
              <th width='18mm'  height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       TAX<br />MONTH
                   </th>
                   <th width='15mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      TIN
                   </th>
                   <th width='70mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                       REGISTERED<br/> NAME
                   </th>
                   <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      CUSTOMER<br/> NAME
                   </th>
                   <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      ADDRESS
                   </th>
                    <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      GROSS<br/> SALES
                   </th>
                    <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      EXEMPT<br/> SALES
                   </th>
                    <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      ZERO RATED<br/> SALES
                   </th>
                   <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      TAXABLE<br/> SALES
                   </th>
                   <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      OUTPUT<br/> TAX
                   </th>
                   <th width='20mm' height='16' style='text-align: center;' bgcolor='#f2f2f2'>
                      GROSS TAXABLE<br/> SALES
                   </th>
         </tr>
     </table>
 </header>
