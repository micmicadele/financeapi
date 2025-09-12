<table style="font-size: 12px; width: 100%">
    <tr>
        <td colspan=2>
            <div style="font-weight: bold; text-transform: uppercase;">
                {{ strtoupper($header->memoType) }} MEMO
                {{ $header->dsp_message }}
            </div>
        </td>
    </tr>
    <tr>
        <td colspan=2>
            <img src="{{ $logo }}" width="auto" height="50" />
        </td>
    </tr>
    <tr>
        <td style="width: 75%">
            <div style="text-transform: uppercase; font-weight: bold;">{{ trim($header->branch->BusName) }}</div>
            <div style="text-transform: uppercase;">{{ trim($header->branch->BrAddress) }}</div>
        </td>
        <td>
            <div><b> NO. {{ trim($header->dmcm_no) }}</b></div>
        </td>
    </tr>
</table>

<table style="font-size:10px; text-align:left;" width="100%">
    <tr>
        <td style="width: 75%">
            <table style="width: 100%;">
                <tr>
                    <td style="width: 20%;">
                        <b>Name</b>
                    </td>
                    <td style="width: 2%;">
                        :
                    </td>
                    <td style="width: 78%;">
                        {{ $header->empname }}
                    </td>
                </tr>
                <tr>
                    <td style="width: 20%;">
                        <b>Div/Dept</b>
                    </td>
                    <td style="width: 3%;">
                        :
                    </td>
                    <td style="width: 77%;">
                        {{ $header->division . '/' . $header->department }}
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 25%">
            <table style="width: 100%; ">
                <tr>
                    <td style="width: 20%;">
                        <b> Date</b>
                    </td>
                    <td style="width: 2%;">
                        :
                    </td>
                    <td style="width: 78%;">
                        {{ $header->TransDate }}
                    </td>
                </tr>
                <tr>
                    <td style="width: 20%;">
                        <b>Reference</b>
                    </td>
                    <td style="width: 3%;">
                        :
                    </td>
                    <td style="width: 77%;">
                        {{ $header->reference }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td>
            <table>
                <tr>
                    <td style="width: 100%;">
                        We have {{ $header->memoType }}ED your account for the following:
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>


<table style="font-size:12px; margin-top:1mm;" width="100%">
    <tr style="line-height: 1.2;">
        <th style="text-align: center; width: 15%; border:1px solid black">
            ADV NO.
        </th>
        <th style="text-align: center; width: 40%; border:1px solid black">
            PARTICULARS
        </th>
        <th style="text-align: center; width: 15%; border:1px solid black">
            MONTHLY DUE
        </th>
        <th style="text-align: center; width: 15%; border:1px solid black">
            AMOUNT
        </th>
    </tr>

    @php
        $myamount = $tamount = 0;
    @endphp

    @foreach ($body as $codes)
        @php
            if ($header->memoType == 'DEBIT') {
                $myamount = round(floatval($codes['debit']), 2);
            }
            if ($header->memoType == 'CREDIT') {
                $myamount = round(floatval($codes['credit']), 2);
            }
        @endphp

        <tr style="line-height: 1.2;">
            <td
                style="text-align: center; border-right:1px solid black; border-left:1px solid black; padding-left: 5px;">
                {{ $codes['advnumber'] }}
            </td>
            <td style="text-align: left; border-right:1px solid black; padding-left: 5px;">
                {{ $codes['particular'] }}
            </td>
            <td style="text-align: right; border-right:1px solid black; padding-right: 5px;">
                {{ $codes['monthly_due'] > 0 ? number_format($codes['monthly_due'], 2) : '-' }}
            </td>
            <td style="text-align: right; border-right:1px solid black; padding-right: 5px;">
                {{ $myamount > 0 ? number_format($myamount, 2) : '-' }}
            </td>
        </tr>

        @php
            $tamount += $myamount;
        @endphp
    @endforeach

    @php
        $loop_white_space = 8 - count($body);

        for ($i = 0; $i < $loop_white_space; $i++) {
            echo '<tr>
                <td style="text-align: left; border-right:1px solid black; border-left:1px solid black">
                    &nbsp;
                </td>
                <td style="text-align: left; border-right:1px solid black">
                    &nbsp;
                </td>
                <td style="text-align: center; border-right:1px solid black">
                    &nbsp;
                </td>
                <td style="text-align: right; border-right:1px solid black">
                    &nbsp;
                </td>
            </tr>';
        }
    @endphp

    {{-- Total of debit credit --}}
    <tr>
        <td colspan="3" style="text-align: right; border:1px solid black; padding-right: 5px;">
            <strong>Total</strong>
        </td>
        <td style="text-align: right; border:1px solid black; padding-right: 5px;">
            <strong>{{ number_format($tamount, 2) }}</strong>
        </td>
    </tr>
</table>


<p style="font-size:10px; text-align:left; margin-top: 10px;" width="100%">
    Remarks: <b>{{ $header->remarks }}</b>
</p>

{{-- Signatories --}}
<table style="font-size:12px; margin-top:2mm;" width="100%">
    <tr>
        <th style="text-align: left; width: 20%;" colspan="2">
            Prepared by :
        </th>
        <th style="text-align: left; width: 20%;" colspan="2">
            Checked By :
        </th>
        <th style="text-align: left; width: 20%;" colspan="2">
            Approved by :
        </th>
        <th style="text-align: left; width: 20%;" colspan="2">
            Received By :
        </th>
        <th style="text-align: left; width: 20%;" colspan="2"> </th>
    </tr>
    <tr>
        <td style="width: 20%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
        <td style="width: 20%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
        <td style="width: 20%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
        <td style="width: 20%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
        <td style="width: 20%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
    </tr>

    <tr style="font-style: italic; font-size: 10px; text-align: center;">
        <td style="width: 20%; border-top:0.5px solid black;">
            {{ $signatories['sign1'] ?? '' }}

        <td style="width: 2%; ">
            &nbsp;
        </td>
        <td style="width: 20%; border-top:0.5px solid black;">
            {{ $signatories['sign2'] ?? '' }}

        </td>
        <td style="width: 2%; ">
            &nbsp;
        </td>
        <td style="width: 20%; border-top:0.5px solid black;">
            {{ $signatories['sign3'] ?? '' }}

        </td>
        <td style="width: 2%; ">
            &nbsp;
        </td>
        <td style="width: 20%; border-top:0.5px solid black;">
            {{ $header->empname ?? '' }}

        </td>
        <td style="width: 2%; ">
            &nbsp;
        </td>
        <td style="width: 20%; border-top:0.5px solid black;">
            FOR 201 FILE
        </td>
    </tr>

</table>
