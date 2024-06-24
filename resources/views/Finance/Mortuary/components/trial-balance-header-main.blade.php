  <!-- Define header and footer blocks before your content -->
  <header>
      <div
          style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
      </div>
      <div
          style="text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
          &nbsp;&nbsp;&nbsp;<b>{{ $header['title'] }}</b>
      </div>
      <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;">
          <img src="eg_logo.png" width=250 height=70 />
      </div>

      <br />

      <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
          <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
          <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
      </div>

      <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:21mm; font-size:12px;">
          <b>{{ $header['period_covered'] }}</b>
      </div>

      <div style="position:absolute; width:100%; left:0mm; top:30mm; height:7mm; font-size:11px;">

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
  </header>
