 {{-- add footer --}}
 @include('Finance.components.page-footer', ['footer_remarks' => ''])

 <div style="page-break-after: always; "></div>

 <div
     style="position:absolute; width:15mm; height:8mm; left:0mm; top:-15mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
 </div>

 <div
     style="text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:-15mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
     &nbsp;&nbsp;&nbsp;<b> {{ $header['title'] }}</b>
 </div>

 <br />

 <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:-5mm; font-size:12px;">
     <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
     <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
 </div>

 <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:5mm; font-size:12px;">
     <b>{{ $header['period_covered'] }}</b>
 </div>

 <div style=" position:relative; width:255mm; left:0mm; top:8mm; height:7mm; font-size:11px;">

     <table width="100%" cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
         <tr>
             <th width='250' rowspan='2' align='center'>ACCOUNT TITLE</th>
             <th colspan='2' align='center'>BEGINNING BALANCE</th>
             <th colspan='2' align='center'>SALES JOURNAL</th>
             <th colspan='2' align='center'>CASH RECEIPTS JOURNAL</th>
             <th colspan='2' align='center'>DISBURSEMENT VOUCHER</th>
             <th colspan='2' align='center'>JOURNAL VOUCHER</th>
             <th colspan='2' align='center'>CHECK REGISTER BOOK</th>
             <th colspan='2' align='center'>ENDING BALANCE</th>
         </tr>
         <tr>
             <th width='69' align='center'>DEBIT</th>
             <th width='69' align='center'>CREDIT</th>
             <th width='69' align='center'>DEBIT</th>
             <th width='69' align='center'>CREDIT</th>
             <th width='69' align='center'>DEBIT</th>
             <th width='69' align='center'>CREDIT</th>
             <th width='69' align='center'>DEBIT</th>
             <th width='69' align='center'>CREDIT</th>
             <th width='69' align='center'>DEBIT</th>
             <th width='69' align='center'>CREDIT</th>
             <th width='69' align='center'>DEBIT</th>
             <th width='69' align='center'>CREDIT</th>
             <th width='69' align='center'>DEBIT</th>
             <th width='69' align='center'>CREDIT</th>
         </tr>
     </table>
 </div>
 <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; font-size:12px;">
