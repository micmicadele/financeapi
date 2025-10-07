  <!-- Define header and footer blocks before your content -->
  <header>
      <table style="font-size:12px; text-align:center; width: 100%;">
          <tr>
              <td colspan="6">
                  <table style="font-size: 14px; width: 100%;">
                      <td style="text-align: left; vertical-align: top; width: 70%;">
                          <div style="font-weight: bold; text-transform: uppercase;">
                              REPLENISHMENT OF PETTY CASH FUND
                          </div>
                          <img src="{{ $logo }}" width="60" height="60" />
                          <div style="text-transform: uppercase;">
                              <b>{{ trim($header['branch_details']->BrLoc) }}</b><br />
                              {{ trim($header['branch_details']->BrAddress) }}
                          </div>
                      </td>
                      <td style="text-align: center; vertical-align: bottom; width: 30%;">
                          <div>
                              <b> NO. {{ $header['rrfnum'] }}</b>
                          </div>
                      </td>
                  </table>
              </td>
          </tr>
      </table>

      <div style="position:absolute; width:100%; left:0mm; top:37mm; height:7mm; font-size:11px;">

          <table border="1" style='border:1px solid black; font-size:12px; font-weight:600;'>
              <tr style='color:#000; font-size:12px; font-weight:800; text-align:center;'>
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
