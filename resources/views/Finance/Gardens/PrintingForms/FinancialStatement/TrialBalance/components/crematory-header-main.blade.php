  <!-- Define header and footer blocks before your content -->
  <header>
      <div
          style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
      </div>

      <div
          style='text-align:left; position:absolute; width:300mm; height:8mm; left:16mm; top:0mm; background:#E3E3E3; font-size:20px; '>
          <b>TRIAL BALANCE - CREMATORY</b>
      </div>

      <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;">
          <img src="eg_logo.png" width=250 height=70 />
      </div>

      <br />

      <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
          <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
          <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
      </div>

      <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:21mm; font-size:12px;">
          <b>{{ $header['period_covered'] }}</b>
      </div>

      <div style="position:absolute; width:100%; height:7mm; left:0mm; top:27mm;">

          <table border=1 style='width:100%; font-size:10px; color:#222;'>
              <tr>
                  <th width="60mm" rowspan="2" height='8' style="text-align: center" bgcolor="#f2f2f2">
                      ACCOUNT TITLE
                  </th>
                  <th colspan="2" height='8' style="text-align: center" bgcolor="#f2f2f2">
                      BEGINNING BALANCE
                  </th>
                  <th colspan="2" height='8' style="text-align: center" bgcolor="#f2f2f2">
                      CASH RECEIPTS JOURNAL
                  </th>
                  <th colspan="2" height='8' style="text-align: center" bgcolor="#f2f2f2">
                      DISBURSEMENT VOUCHER
                  </th>
                  <th colspan="2" height='8' style="text-align: center" bgcolor="#f2f2f2">
                      JOURNAL VOUCHER
                  </th>
                  <th colspan="2" height='8' style="text-align: center" bgcolor="#f2f2f2">
                      CHECK REGISTER BOOK
                  </th>
                  <th colspan="2" height='8' style="text-align: center" bgcolor="#f2f2f2">
                      ENDING BALANCE
                  </th>
              </tr>
              <tr>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">DEBIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">CREDIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">DEBIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">CREDIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">DEBIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">CREDIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">DEBIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">CREDIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">DEBIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">CREDIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">DEBIT</th>
                  <th width="20mm" height='8' style="text-align: center" bgcolor="#f2f2f2">CREDIT</th>
              </tr>
          </table>
      </div>
  </header>
