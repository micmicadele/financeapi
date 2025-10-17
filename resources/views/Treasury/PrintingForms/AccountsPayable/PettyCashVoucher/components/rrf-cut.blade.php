</table>

@include('Finance.components.page-footer', ['footer_details' => (array) $header])

<div style="page-break-after: always; "></div>

<div style="position:relative; width:100%; left:0mm; height:7mm; font-size:11px;">

    <table style="font-size:11px; text-align:center; width: 100%;">
        <tr>
            <td colspan="6">
                <table style="font-size: 14px; width: 100%;">
                    <td style="text-align: left; vertical-align: top; width: 70%;">
                        <div style="font-weight: bold; text-transform: uppercase;">
                            REPLENISHMENT OF PETTY CASH FUND
                        </div>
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

    <table border="1" style='border:1px solid black; margin-top:10px; font-size:11px; font-weight:600;'>
        <tr style='color:#000; font-size:11px; font-weight:800; text-align:center;'>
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

<table
    style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; border-collapse: collapse;">
    <style>
        .cell-padding {
            padding-left: 6px;
            padding-right: 6px;
        }
    </style>
