  <!-- Define header and footer blocks before your content -->
  <header>
      <div
          style="position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
      </div>
      <div
          style="text-align:center;position:absolute; width:328mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;">
          &nbsp;&nbsp;&nbsp;<b>CONTRACT RECEIVABLE MONITORING - PLAN</b>
      </div>
      <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:4mm;">
          <img src="eg_icon.png" width=70 height=70 />
      </div>
      </div>
      <br />
      <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:0mm; top:11mm; font-size:12px;">
          <b>{{ $header->branch_location }}</b>
      </div>
      {{-- <div
        style="position:absolute; width:80mm; height:5mm; text-align:right; right:0mm; top:14mm; font-size:11px;">
        {{ $header->branch_address }}
    </div> --}}

      <div style="position:absolute; left:5mm; top:26mm; font-size:11px">
          <b>As of {{ date('Y-m-d', strtotime($header->date_from)) }} -
              {{ date('Y-m-d', strtotime($header->date_to)) }}</b>
      </div>
      {{-- <div style="position:absolute; left:5mm; top:30mm; font-size:11px">
        <b>As of {{ $header->cutoff }}</b>
    </div> --}}

      <div style="position:absolute; width:328mm; height:7mm; left:0mm; top:36mm;">
          <table style='font-size:11px;'>
              <tr>
                  <th rowspan='2' width='70' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Contract<br />Number
                  </th>
                  <th rowspan='2' width='70' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Contract<br />Date
                  </th>
                  <th colspan='3' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Beginning Balance
                  </th>
                  <th colspan='4' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash Receipt
                      Journal
                  </th>
                  <th rowspan='2' width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Adjustment Entry
                  </th>
                  <th rowspan='2' width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Cancelled Amount
                  </th>
                  <th rowspan='2' width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Ending Balance
                  </th>
                  <th rowspan='2' width='145' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Remarks
                  </th>
              </tr>
              <tr>
                  <th rowspan='2' width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Forward
                  </th>
                  <th rowspan='2' width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      Recall
                  </th>
                  <th rowspan='2' width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                      SJ
                  </th>
                  <th width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash</th>
                  <th width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>FP</th>
                  <th width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>DP</th>
                  <th width='68' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Inst</th>
              </tr>
          </table>
      </div>
  </header>
