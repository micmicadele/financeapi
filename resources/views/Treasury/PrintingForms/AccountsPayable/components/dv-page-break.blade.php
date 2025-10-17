 <footer style="height: auto;">
     <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
         <tr>
             <td style='text-align: left; width: 90%; font-size:9px;'>
                 Treasury | Date Printed: <b>{{ $header->dateprinted }}</b>
                 {{ $header->remi ? '| ' . $header->remi : '' }}
             </td>
             <td style="text-align: right; width: 10%; font-size:9px;">
                 <strong class="page-number"></strong>
             </td>
         </tr>
     </table>
 </footer>

 </table>
 <div style="page-break-after: always;"></div>
 <header>
     <table style="width: 100%; margin-top:5mm;">
         <tr>
             <td
                 style="background-color:#666666; text-align: left; font-size: 18px; font-weight: bold; padding-left:15px; height:10mm; width:7%;">
             </td>
             <td
                 style="background-color:#999999; text-align: left; font-size: 18px; font-weight: bold; padding-left:15px; height:10mm; width:93%;">
                 DISBURSEMENT VOUCHER
             </td>
         </tr>
     </table>

     <table style="width: 100%;">
         <tr>
             <td style="width: 50%"> <img style="margin: 15px;" src={{ $logo }} height=80 width="auto" /></td>
             <td style="width: 50%; text-align:right; padding-right:10mm;">
                 <span style='font-size:30px;'>No. {{ $header->dvnumber }}</span>
             </td>
         </tr>
     </table>

     <div style='margin-left:7mm;'>
         <span style='font-size:20px; font-weight:bolder;'>
             <b>{{ strtoupper(strtolower($header->branchName)) }}</b>
         </span>
         <p style='font-size:8px;'>{{ strtoupper(strtolower($header->branchAddress)) }}</p>
     </div>
 </header>
 {{-- dv details --}}
 <table style="width: 100%; padding-left:7mm; font-size:12px;">
     <tr>
         <td style="width: 14%"> Date Prepared</td>
         <td style="width:1%;">:</td>
         <td style="width: 85%; text-align:left; padding-right:10mm;">
             {{ $header->dvdate }}
         </td>

     </tr>

     <tr>
         <td style="width: 14%"> Payee</td>
         <td style="width:1%;">:</td>
         <td style="width: 85%; text-align:left; padding-right:10mm;">
             {{ $header->payee }}
         </td>
     </tr>

     <tr>
         <td style="width: 14%"> Due Date</td>
         <td style="width:1%;">:</td>
         <td style="width: 85%; text-align:left; padding-right:10mm;">
             {{ $header->duedate }}
         </td>
     </tr>

     <tr>
         <td style="width: 14%"> Term</td>
         <td style="width:1%;">:</td>
         <td style="width: 85%; text-align:left; padding-right:10mm;">
             {{ $header->terms }}
         </td>
     </tr>
 </table>

 <span style="text-decoration:underline; font-size:13px; margin-left:7mm; margin">PARTICULARS</span>
 <p style="font-size:13px; padding-left:7mm; margin">{{ $header->particulars }}</p>
 <table style="width: 100%; padding-left:7mm; padding-right:7mm; font-size:12px;">

     <tr style="text-align: center;">
         <th style="width:15%; border: 1px solid black;">Account Code</th>
         <th style="width:55%; border: 1px solid black;">Account Title</th>
         <th style="width:15%; border: 1px solid black;">Debit</th>
         <th style="width:15%; border: 1px solid black;">Credit</th>
     </tr>
