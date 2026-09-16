 <!-- Define header and footer blocks before your content -->
 <header>
       <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
                <td>
                    <div><b>DEBIT / CREDIT MEMO</b></div>
                    <div><b>{{ $header['branch_name'] }}</b></div>

                    <div style="text-transform: uppercase;font-size:12px"><b>FOR THE MONTH OF {{$header['month']}} </b></div>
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
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 NUMBER
             </th>
             <th width='59mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 NAME
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 TYPE
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 REFERENCE
             </th>
             <th width='59mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 REMARKS
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 SD
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 ADV NO.
             </th>
             <th width='59mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 PARTICULARS
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 FIRST </br> DUE DATE
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 AMOUNT
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 MONTHLY </br> DUE
             </th>
             <th width='15mm' height='16' rowspan="2"
                 style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                 bgcolor='#f2f2f2'>
                 RUNNING </br> BALANCE
             </th>

     </table>
 </header>
