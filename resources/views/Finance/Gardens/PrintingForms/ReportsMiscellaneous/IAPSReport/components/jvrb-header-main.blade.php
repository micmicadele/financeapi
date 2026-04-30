 <!-- Define header and footer blocks before your content -->
   <header>
        <div style='position:absolute; width:100%; height:5mm; left:0mm; top:0mm; font-size:12px;'><b>JOURNAL VOUCHER SUMMARY- {{ $header['branch_name'] }}</b></div>
        <div style='position:absolute; width:100%; height:5mm; left:0mm; top:3mm; font-size:12px;'><b>FOR THE MONTH OF {{$header['month']}} </b></div>
        <div style='position:absolute; width:100%; height:5mm; left:0mm; top:7mm; font-size:12px;'><b>PERIOD COVERAGE: </b>{{ $header['period'] }}</div>
    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:11mm;">
     <table  style='font-size:11px; width:100%;' >
         <tr>
              <th width='20mm'  height='16'  style='text-align: center;padding:0mm;border-right: .01mm solid #000;border-left: .01mm solid #000;border-bottom: .01mm solid #000;' bgcolor='#f2f2f2'>
                       ACCOUNT CODE
              </th>
              <th width='121.5mm' height='16'   style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;' bgcolor='#f2f2f2'>
                       ACCOUNT NAME
              </th>
              <th width='29mm' height='16'   style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;' bgcolor='#f2f2f2'>
                      DEBIT
              </th>
              <th width='29mm' height='16'   style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;' bgcolor='#f2f2f2'>
                     CREDIT
              </th>
         </tr>
    </table>
    </div>
 </header>
