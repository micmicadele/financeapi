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

      <div style='position:absolute; width:100mm; height:5mm; left:0mm; top:24mm; font-size:12px;'>
          <b>{{ $mother_key }}</b>
      </div>

      <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:21mm; font-size:12px;">
          <b>{{ $header['period_covered'] }}</b>
      </div>

      <div style="position:absolute; width:100%; left:0mm; top:30mm; height:7mm; font-size:11px;">

          <table width="100%" cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
              <tr>
                  <th width="20mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      Date
                  </th>
                  <th width="30mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      Contract No.
                  </th>
                  <th width="65mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      Buyer's Name
                  </th>
                  <th width="15mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      # of <br />Lots
                  </th>
                  <th colspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      Contract Receivable
                  </th>
                  <th width="25mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      PCF
                  </th>
                  <th width="25mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      Sales
                  </th>
                  <th width="30mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                      Remarks
                  </th>
              </tr>

              <tr>
                  <th width="25mm" height="15" style="text-align:center" bgcolor="#df2f2f2">
                      Lot Price
                  </th>
                  <th width="25mm" height="15" style="text-align:center" bgcolor="#df2f2f2">
                      Doc Fee
                  </th>
              </tr>
          </table>
      </div>
  </header>
