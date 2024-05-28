  <!-- Define header and footer blocks before your content -->
  <header>
      <div
          style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
      </div>
      <div
          style="text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
          &nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b>
      </div>
      <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;">
          <img src="eg_logo.png" width=250 height=70 />
      </div>
      </div>
      <br />
      <div style="position:absolute; width:80mm; height:5mm; text-align:left; right:0mm; top:11mm; font-size:12px;">
          <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
          <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
      </div>

      <div style='position:absolute; width:100mm; height:5mm; left:0mm; top:24mm; font-size:12px;'>
          <b>{{ $mother_key }}</b>
      </div>

      <div style="position:absolute; width:80mm; height:5mm; text-align:left; right:0mm; top:21mm; font-size:12px;">
          <b>{{ $header['period_covered'] }}</b>
      </div>

      <div style="position:absolute; width:255mm; left:0mm; top:30mm; height:7mm; font-size:11px;">

          <table border=0 cellspacing=0 cellpadding=0 style='font-size:12px; font-weight:600;'>
              <tr style='background-color:#00f; color:#fff; font-size:15px; font-weight:800; text-align:center;'>
                  <td width=60>OR Date</td>
                  <td width=60>OR No.</td>
                  <td width=80>Contract No.</td>
                  <td width=60>Pay For</td>
                  <td width=80>Principal</td>
                  <td width=80>Interest</td>
                  <td width=10>&nbsp;</td>
                  <td width=90>Acct Code</td>
                  <td width=80>Debit</td>
                  <td width=80>Credit</td>
                  <td width=60>EVAT</td>
              </tr>
          </table>

      </div>
  </header>
