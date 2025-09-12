  <!-- Define header and footer blocks before your content -->
  <header>
      <div
          style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
      </div>
      <div
          style="text-align:left; position:absolute; width:253mm; height:8mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
          &nbsp;&nbsp;&nbsp;<b>REPLENISHMENT OF PETTY CASH FUND</b>
      </div>
      <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;">
          <img src="eg_logo.png" width=250 height=70 />
      </div>
      </div>
      <br />
      <div style="position:absolute; width:200mm; height:5mm; text-align:right; right:0mm; top:11mm; font-size:12px;">
          <b>{{ strtoupper($header['branch_details']->BusName) }}</b> <br />
          <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
      </div>

      <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:0mm; top:22mm; font-size:12px;">
          <div style="display: inline-block; vertical-align: middle;">
              <span
                  style="padding:0 3px; color:#fff; display:inline-block; width:18px; height:18px; background:#000; border:1px solid #000; margin-right:1px;">
                  <b>No.</b>
              </span>
              <span
                  style="display:inline-block; width:120px; height:18px; background:#fff; color:#000; border:1px solid #000; line-height:18px; text-align:right;">
                  <b>{{ $header['rrfnum'] }}</b>
              </span>
          </div>
      </div>

      <div style="position:absolute; width:100%; left:0mm; top:30mm; height:7mm; font-size:11px;">

          <table border="1" style='border:1px solid black; font-size:12px; font-weight:600;'>
              <tr style='background-color:#9E9E9E; color:#000; font-size:12px; font-weight:800; text-align:center;'>
                  <td width=50>PCV#</td>
                  <td width=70>AMOUNT</td>
                  <td width=140>PAYEE</td>
                  <td width=220>PARTICULARS</td>
                  <td width=110>ACCOUNT CODE</td>
                  <td width=78>DEBIT</td>
                  <td width=78>CREDIT</td>
              </tr>
          </table>

      </div>
  </header>
