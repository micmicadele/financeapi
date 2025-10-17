<table style="font-size:12px; text-align:left;" width="100%">
    <tr>
        <td colspan="2">
            <div style="font-weight: bold; text-transform: uppercase;">PETTY CASH VOUCHER</div>
        </td>
    </tr>
    <tr>
        <td colspan="2">
            <table style="width: 100%">
                <td style="width: 50%;" align="left">
                    <img style="margin: 5px;" src={{ $logo }} height=50 width="auto" />
                </td>
                <td style="width: 50%;">
                    <div style="text-transform: uppercase;">
                        <strong>{{ $header['branch']->BusName }}</strong>
                        <p style="font-size: 12px;">{{ $header['branch']->BrAddress }}</p>
                    </div>
                </td>
            </table>
        </td>
    </tr>
    <tr>
        <td colspan="2">
            <table style="width: 100%">
                <td style="width: 80%;">
                    &nbsp;
                </td>
                <td style="width: 20%;">
                    No.
                    <strong>{{ $header->pcvnum }}</strong>

                </td>
            </table>
        </td>
    </tr>
</table>

<table style="font-size:12px; text-align:left;" width="100%">
    <tr>
        <td style="width: 75%">
            <table style="width: 100%">
                <tr>
                    <td style="width: 20%;">
                        Pay To
                    </td>
                    <td style="width: 2%;">
                        :
                    </td>
                    <td style="width: 78%;">
                        {{ $header->payee }}
                    </td>
                </tr>

                <tr>
                    <td style="width: 20%;">
                        Amount in Words
                    </td>
                    <td style="width: 2%;">
                        :
                    </td>
                    <td style="width: 78%;">
                        {{ toWORDS(floatval($header->pcvamount)) }}
                    </td>
                </tr>

                <tr>
                    <td style="width: 20%;">
                        In Payment for
                    </td>
                    <td style="width: 2%;">
                        :
                    </td>
                    <td style="width: 78%;">
                        {{ $header->particular }}
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 25%">
            <table style="width: 100%">
                <tr>
                    <td style="width: 20%;">
                        Date
                    </td>
                    <td style="width: 3%;">
                        :
                    </td>
                    <td style="width: 77%;">

                        {{ date('F d, Y', strtotime($header->pcvdate)) }}
                    </td>
                </tr>
                <tr>
                    <td style="width: 20%;">
                        Amount
                    </td>
                    <td style="width: 3%;">
                        :
                    </td>
                    <td style="width: 77%;">

                        {{ number_format($header->pcvamount, 2) }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>



<table style="font-size:12px; margin-top:0mm;" width="100%">
    <tr style="line-height: 1.2">
        <th style="text-align: center; width: 15%; border:1px solid black">
            Account Code
        </th>
        <th style="text-align: center; width: 40%; border:1px solid black   ">
            Account Name
        </th>
        <th style="text-align: center; width: 15%; border:1px solid black">
            ATC
        </th>
        <th style="text-align: center; width: 15%; border:1px solid black">
            Debit
        </th>
        <th style="text-align: center; width: 15%; border:1px solid black">
            Credit
        </th>
    </tr>


    @foreach ($header->body as $codes)
        <tr style="line-height: 1.2">
            <td style="text-align: left; border-right:1px solid black; border-left:1px solid black; padding-left: 5px;">
                {{ $codes->acctcode }}
            </td>
            <td style="text-align: left; border-right:1px solid black; padding-left: 5px;">
                {{ $codes->acctname }}
            </td>
            <td style="text-align: center; border-right:1px solid black">
                {{ $codes?->atc_code }}
            </td>
            <td style="text-align: right; border-right:1px solid black; padding-right: 5px;">
                {{ $codes->debit > 0 ? number_format($codes->debit, 2) : '' }}
            </td>
            <td style="text-align: right; border-right:1px solid black; padding-right: 5px;">
                {{ $codes->credit > 0 ? number_format($codes->credit, 2) : '' }}
            </td>
        </tr>
    @endforeach
    @php
        $loop_white_space = 8 - count($header->body);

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
            <strong>{{ number_format($header->body->sum('debit'), 2) }}</strong>
        </td>
        <td style="text-align: right; border:1px solid black; padding-right: 5px;">
            <strong>{{ number_format($header->body->sum('credit'), 2) }}</strong>
        </td>
    </tr>
</table>

{{-- Signatories --}}
<table style="font-size:10px; margin-top:0mm;" width="100%">
    <tr>
        <th style="text-align: left; width: 25%;" colspan="2">
            Prepared by :
        </th>
        <th style="text-align: left; width: 25%;" colspan="2">
            Checked By :
        </th>
        <th style="text-align: left; width: 25%;" colspan="2">
            Approved by :
        </th>
        <th style="text-align: left; width: 25%;" colspan="2">
            Received By :
        </th>
    </tr {{-- per line above the name must have space so that i dont look like one straight line --}}>
    <tr>
        <td style="width: 25%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
        <td style="width: 25%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
        <td style="width: 25%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
        <td style="width: 25%; height: 7mm;" colspan="2">
            &nbsp;
        </td>
    </tr>
    <tr style="font-style: italic; font-size: 10px;">
        <td style="width: 23%; border-top:0.5px solid black;">
            {{ $header->signatories['preparedBy']['name'] ?? '' }}
        </td>
        <td style="width: 2%; ">
            &nbsp;
        </td>
        <td style="width: 23%; border-top:0.5px solid black;">
            {{ $header->signatories['checkedBy']['name'] ?? '' }}
        </td>
        <td style="width: 2%; ">
            &nbsp;
        </td>
        <td style="width: 23%; border-top:0.5px solid black;">
            {{ $header->signatories['approvedBy']['name'] ?? '' }}
        </td>
        <td style="width: 2%; ">
            &nbsp;
        </td>
        <td style="width: 23%; border-top:0.5px solid black;">
            {{ $header->signatories['receivedBy']['name'] ?? '' }}
        </td>
    </tr>


</table>
