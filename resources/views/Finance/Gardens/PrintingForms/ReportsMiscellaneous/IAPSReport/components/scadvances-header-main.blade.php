 <!-- Define header and footer blocks before your content -->
 <header>
     <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
         <td>
             <div><b>SCHEDULE OF ADVANCES FROM/TO DISBURSEMENT VOUCHER</b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>{{ $header['branch_name'] }}</b></div>

             <div style="text-transform: uppercase;font-size:12px"><b>FOR THE MONTH OF
                     {{$header['month'].' '. $header['year']}} </b></div>
             <div style="text-transform: uppercase;font-size:12px"><b>PERIOD COVERAGE: </b>{{ $header['period'] }}</div>
         </td>
     </table>

 </header>
