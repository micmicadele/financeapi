<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>RRF</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th {
            border: 1px solid black;
            text-align: center;
        }

        td {
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', [
        'footer_details' => [
            'print_name' => 'Revolving Fund Voucher',
            'covered_period' => 'RFV # ' . trim($header->rrf_number),
            'draft' => false,
        ],
    ])
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
            <table style="font-size:12px; text-align:center;">
                @php
                    $logo = 'eg.png';
                    if (trim($header->company) == 'VENTURES') {
                        $logo = 'batven.png';
                    } elseif (trim($header->company) == 'CREMATORY') {
                        $logo = 'ecc.png';
                    } elseif (trim($header->company) == 'MORTUARY') {
                        $logo = 'chapels.png';
                    } elseif (trim($header->company) == 'KIA') {
                        $logo = 'plmi.png';
                    } elseif (trim($header->company) == 'GARDEN PAWS') {
                        $logo = 'pet.png';
                    }
                @endphp
                <tr>
                    <td colspan="6">
                        <table style="font-size: 12px; width: 100%">
                            <tr>
                                <td colspan=2>
                                    <div style="font-weight: bold; text-transform: uppercase;">REPLENISHMENT OF
                                        REVOLVING FUND VOUCHER</div>
                                </td>
                            </tr>
                            <!-- <tr>
                            <td colspan=2>
                                <img src="{{ $logo }}" width="auto" height="50" />
                            </td>
                        </tr> -->
                            <tr>
                                <td style="width: 75%">
                                    <div style="text-transform: uppercase; font-weight: bold;">
                                        {{ trim($header->business_name) }}</div>
                                    <div style="text-transform: uppercase;">{{ trim($header->branch_address) }}</div>
                                </td>
                                @if (($header?->type ?? '') != 'VIEW')
                                    <td>
                                        <div><b> NO. {{ trim($header->rrf_number) }}</b></div>
                                    </td>
                                @else
                                    <td>
                                        <div><b> NO. {{ trim($header->refno) }}</b></div>
                                    </td>
                                @endif

                            </tr>
                        </table>

                    </td>
                </tr>

                @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')

                {{-- data --}}
                @php
                    $row_count = 0;
                    $page_num = 1;
                    $first_page_limit = 35;
                    $other_pages_limit = 42;
                    $total_vp = 0;
                @endphp

                @foreach ($body as $rfv_head)
                    @php
                        $total_vp += floatval($rfv_head->rfvamount);
                        $limit = $page_num === 1 ? $first_page_limit : $other_pages_limit;
                    @endphp

                    @if (count($rfv_head->details) > 0)
                        @php $row_count++; @endphp
                        @if ($row_count > $limit)
            </table>
            <div style="page-break-after: always;"></div>
            <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                <table style="font-size:12px; text-align:center;">
                    @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')
                    @php
                        $row_count = 1;
                        $page_num++;
                        $limit = $other_pages_limit;
                    @endphp
                    @endif
                    <tr style="font-size: 12px; line-height: 1.2;">
                        <td width="20mm" align="center">{{ $rfv_head->rfvnum }}</td>
                        <td width="18mm" align="right" style="padding-right:2mm;">
                            {{ number_format(floatval($rfv_head->rfvamount), 2) }}
                        </td>
                        <td width="48mm" align="left" style="padding-left:2mm;">
                            {{ trim($rfv_head->payee) }}
                        </td>
                        <td width="118mm" align="left" style="padding-left:2mm;">
                            {{ trim($rfv_head->remarks) }}
                        </td>
                        <td width="25mm" align="left">{{ $rfv_head->details[0]->acctcode }}</td>
                        <td width="25mm" align="right" style="padding-right:2mm;">
                            {{ number_format(floatval($rfv_head->details[0]->total), 2) }}
                        </td>
                    </tr>
                    @php
                        if (strlen(trim($rfv_head->remarks)) > 72 || strlen(trim($rfv_head->payee)) > 28) {
                            $row_count++;
                        }
                    @endphp
                    {{-- Remaining details --}}
                    @foreach ($rfv_head->details->skip(1) as $account)
                        @php
                            $row_count++;
                            $limit = $page_num === 1 ? $first_page_limit : $other_pages_limit;
                        @endphp
                        @if ($row_count > $limit)
                </table>

                <div style="page-break-after: always;"></div>
                <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                    <table style="font-size:12px; text-align:center;">
                        @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')
                        @php
                            $row_count = 1;
                            $page_num++;
                            $limit = $other_pages_limit;
                        @endphp
                        @endif
                        <tr style="font-size: 12px; line-height: 1.2;">
                            <td colspan="4"></td>
                            <td width="25mm" align="left">{{ $account->acctcode }}</td>
                            <td width="25mm" align="right" style="padding-right:2mm;">
                                {{ number_format(floatval($account->total), 2) }}
                            </td>
                        </tr>
                        @endforeach
                    @else
                        @php
                            $row_count++;
                            $limit = $page_num === 1 ? $first_page_limit : $other_pages_limit;
                        @endphp
                        @if ($row_count > $limit)
                    </table>

                    <div style="page-break-after: always;"></div>
                    <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                        <table style="font-size:12px; text-align:center;">
                            @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')
                            @php
                                $row_count = 1;
                                $page_num++;
                                $limit = $other_pages_limit;
                            @endphp
                            @endif
                            <tr style="font-size: 12px; line-height: 1.2;">
                                <td width="20mm" align="center">{{ $rfv_head->rfvnum }}</td>
                                <td width="18mm" align="right" style="padding-right:2mm;">
                                    {{ number_format(floatval($rfv_head->rfvamount), 2) }}
                                </td>
                                <td width="48mm" align="left" style="padding-left:2mm;">
                                    {{ trim($rfv_head->payee) }}
                                </td>
                                <td width="118mm" align="left" style="padding-left:2mm;">
                                    {{ trim($rfv_head->remarks) }}
                                </td>
                                <td width="25mm"></td>
                                <td width="25mm"></td>
                            </tr>
                            @php
                                if (strlen(trim($rfv_head->remarks)) > 72 || strlen(trim($rfv_head->payee)) > 28) {
                                    $row_count++;
                                }
                            @endphp
                            @endif
                            @endforeach

                            <tr>
                                <td colspan="6">
                                    <table style="font-size:12px; text-align:center;">
                                        <tr>
                                            <td colspan="4">
                                                <table style="font-size: 14px; width: 100%;">
                                                    <td>
                                                        <div style="font-weight: bold; text-transform: uppercase;">
                                                            REPLENISHMENT
                                                            OF REVOLVING FUND VOUCHER (SUMMARY)</div>
                                                    </td>
                                                </table>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th width="50mm">CODE</th>
                                            <th width="160mm">ACCOUNT NAME</th>
                                            <th width="25mm">DEBIT</th>
                                            <th width="25mm">CREDIT</th>
                                        </tr>
                                        @php
                                            $total_debit = 0;
                                            $total_credit = 0;
                                        @endphp
                                        @foreach ($final as $summary)
                                            <tr style="font-size: 12px; line-height: 1.2;">
                                                <td width="48mm" align="left" style="padding-left:2mm;">
                                                    {{ $summary['acctcode'] }}</td>
                                                <td width="158mm" align="left" style="padding-left:2mm;">
                                                    {{ $summary['acctname'] }}</td>
                                                <td width="23mm" align="right" style="padding-right:2mm;">
                                                    {{ floatval($summary['debit']) > 0 ? number_format($summary['debit'], 2) : '' }}
                                                </td>
                                                <td width="23mm" align="right" style="padding-right:2mm;">
                                                    {{ floatval($summary['credit']) > 0 ? number_format($summary['credit'], 2) : '' }}
                                                </td>
                                            </tr>
                                            @php
                                                $total_debit += floatval($summary['debit']);
                                                $total_credit += floatval($summary['credit']);
                                            @endphp
                                        @endforeach

                                        @php
                                            $total_credit += floatval($total_vp);

                                            $vp_code_eg = ['EGMPC', 'MORTUARY', 'GARDEN PAWS'];
                                        @endphp
                                        <tr>
                                            <td width="48mm" align="left" style="padding-left:2mm;">
                                                {{ in_array($header->company, $vp_code_eg) ? '200 100' : '200 200' }}
                                            </td>
                                            <td width="158mm" align="left" style="padding-left:2mm;">VOUCHERS PAYABLE
                                            </td>
                                            <td width="23mm" align="right" style="padding-right:2mm;"> &nbsp;</td>
                                            <td width="23mm" align="right" style="padding-right:2mm;">
                                                {{ floatval($total_vp) > 0 ? number_format($total_vp, 2) : '' }}
                                            </td>
                                        </tr>
                                        <tr style="border-top:1px solid black;">
                                            <td width="48mm" align="left" style="padding-left:2mm;">&nbsp;</td>
                                            <td width="158mm" align="left" style="padding-left:2mm;">TOTAL</td>
                                            <td width="23mm" align="right" style="padding-right:2mm;">
                                                {{ floatval($total_debit) > 0 ? number_format($total_debit, 2) : '' }}
                                            </td>
                                            <td width="23mm" align="right" style="padding-right:2mm;">
                                                {{ floatval($total_credit) > 0 ? number_format($total_credit, 2) : '' }}
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                    </div>

                    {{-- Signatories --}}
                    <table border="1" width="100%"
                        style="position:fixed; font-size:12px; text-align:center; top: 175mm!important;">
                        <tr>
                            <th width="80mm">Prepared By</th>
                            <th width="80mm">Checked By</th>
                            <th width="80mm">Noted By</th>
                        </tr>
                        <tr>
                            <td width="80mm" style="vertical-align: bottom; height:20mm;">
                                {{ $signatories->rrfpreparedby }}
                                </br>{{ $signatories->rrfpreparedbyposition }}
                            </td>
                            <td width="80mm" style="vertical-align: bottom; height:20mm;">
                                {{ $signatories->rrfcheckedby }}
                                </br>{{ $signatories->rrfcheckedbyposition }}
                            </td>
                            <td width="80mm" style="vertical-align: bottom; height:20mm;">
                                {{ $signatories->rrfnotedby }}
                                </br>{{ $signatories->rrfnotedbyposition }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
    </page>
</body>

</html>
