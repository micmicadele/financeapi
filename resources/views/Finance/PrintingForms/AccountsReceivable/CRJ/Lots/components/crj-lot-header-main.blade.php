    <header>
        <div
            style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
        </div>
        <div
            style="text-align:left; position:absolute; width:300mm; height:8mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
            &nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b>
        </div>

        <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
            <img src="eg_logo.png" width=250 height=70 />
        </div>

        <br />

        <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
            <b>{{ $header->branch_name }}</b> <br />
            <p style="font-size:8px!important;">{{ $header->branch_address }}</p>
        </div>

        <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:20mm; font-size:12px;">
            For the period
            {{ date('m/d/Y', strtotime($header->start_period)) }} to {{ date('m/d/Y', strtotime($header->end_period)) }}
        </div>

        <div style="position:absolute; width:100%; height:7mm; left:0mm; top:27mm;">
            <table width="100%">
                <tr>
                    <td align='left'><b style='font-size:10px;'>ORIGINAL LOTS</b></td>
                    <td align='right'>
                        <b style='font-size:10px;'>OR SOURCE: {{ $header->or_brname }} [{{ $header->or_brcode }} ]</b>
                    </td>
                </tr>
            </table>

            {{-- @include('Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.' . $header->tbl_header) --}}
            <table border=1 style='font-size:11px; color:#222;'>
                <tr>
                    <td width=60 align="center">OR Date</td>
                    <td width=60 align="center">OR No.</td>
                    <td width=70 align="center">Contract No.</td>
                    <td width=160 align="center">Payee</td>
                    <td width=80 align="center">Pay For</td>
                    <td width=80 align="center">Principal</td>
                    <td width=80 align="center">Interest</td>
                    <td width=10 align="center">&nbsp;</td>
                    <td width=90 align="center">Acct Code</td>
                    <td width=60 align="center">Debit</td>
                    <td width=60 align="center">Credit</td>
                    <td width=60 align="center">EVAT</td>
                </tr>
            </table>

        </div>
    </header>
