<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PCV</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }
    </style>
</head>

@php
    $logo = 'eg.png';

    if (trim($header->branch->Company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($header->branch->Company) == 'CREMATORY') {
        $logo = 'ecc.png';
    } elseif (trim($header->branch->Company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($header->branch->Company) == 'KIA') {
        $logo = 'plmi.png';
    } elseif (trim($header->branch->Company) == 'GARDEN PAWS') {
        $logo = 'pet.png';
    }

    $counter = 1;
    $total_count = count($mytable) - 1;
@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include('Treasury.PrintingForms.AccountsPayable.components.pre-post-header')


        <table style="font-size:9px; table-layout: auto; border:1px solid black; top:30mm;">
            <tr style="line-height: 1.2">
                <th height="11mm"
                    style="width:8mm; text-align: center; border:1px solid black; padding-left: 3px; padding-right: 3px;">
                    PCV <br /> No.
                </th>
                @for ($k = 1; $k <= $cols; $k++)
                    <th
                        @if ($k == 1) style="text-align: center; border:1px solid black; padding-left: 5px; padding-right: 5px; width:10mm;"
                        @elseif($k == 2)
                            style="text-align: center; border:1px solid black; padding-left: 1px; padding-right: 1px; width:20mm;"
                        @elseif($k == 3)
                            style="text-align: center; border:1px solid black; padding-left: 1px; padding-right: 1px; width:30mm;"
                        @else
                            style="text-align: center; border:1px solid black; padding-left: 1px; padding-right: 1px; width:15mm;" @endif>
                        {{ $mytable[0][$k] }}
                    </th>
                @endfor
            </tr>

            @for ($j = 1; $j <= 500; $j++)
                @if (!empty($mytable[$j][0]))
                    <tr style="line-height: 1.2">
                        @for ($k = 0; $k <= $cols; $k++)
                            <td style="word-break: break-all; text-align: left; border:1px solid black;"
                                @if ($k == 0) @style("width:8mm; word-break: break-all; text-align: left; border:1px solid black; padding-left: 3px; padding-right: 3px;")
                                    @elseif($k == 1) @style("width:10mm;text-align: right; padding-right: 5px; padding-left: 5px; word-break: break-all; text-align: right; border:1px solid black;")
                                    @elseif($k == 2) @style("width:20mm;")
                                    @elseif($k == 3)@style("width:30mm; border:1px solid black;")
                                    @else @style("width:10mm; text-align: right; padding-right: 5px; word-break: break-all; text-align: right; border:1px solid black;") @endif>
                                {{ $mytable[$j][$k] }}
                            </td>
                        @endfor
                    </tr>
                @endif
            @endfor

            <tr style="line-height: 1.2">
                @for ($k = 0; $k <= $cols; $k++)
                    <td style="word-break: break-all; text-align: right; border:1px solid black; padding-right: 5px; font-weight: bold;"
                        @if ($k == 0) @elseif($k == 1) align="right"
                            @elseif($k == 3) @elseif($k == 2) @else align="right" @endif>
                        @if ($k == 1 || $k > 3)
                            {{ number_format(floatval($mytable[1000][$k]), 2) }}
                        @else
                            {{ $mytable[1000][$k] }}
                        @endif
                    </td>
                @endfor
            </tr>
        </table>

        {{-- Signatories --}}
        {{-- <table style="font-size:12px; margin-top:5mm;" width="100%">
            <tr>
                <th style="text-align: left; width: 33%;" colspan="2">
                    Prepared by :
                </th>
                <th style="text-align: left; width: 33%;" colspan="2">
                    Checked By :
                </th>
                <th style="text-align: left; width: 33%;" colspan="2">
                    Noted by :
                </th>
            </tr>
            <tr>
                <td style="width: 33%; height: 7mm;" colspan="2">
                    &nbsp;
                </td>

                <td style="width: 33%; height: 7mm;" colspan="2">
                    &nbsp;
                </td>
                <td style="width: 33%; height: 7mm;" colspan="2">
                    &nbsp;
                </td>
                <td style="width: 33%; height: 7mm;" colspan="2">
                    &nbsp;
                </td>
            </tr>
            <tr style="font-style: italic; font-size: 10px; text-align: center;">
                <td style="width: 33%; border-top:0.5px solid black;">
                    {{ $signatories['preparedBy']['name'] ?? '' }}
                    <br />
                    {{ $signatories['preparedBy']['position'] ?? '' }}
                </td>
                <td style="width: 2%; ">
                    &nbsp;
                </td>
                <td style="width: 33%; border-top:0.5px solid black;">
                    {{ $signatories['checkedBy']['name'] ?? '' }}
                    <br />
                    {{ $signatories['checkedBy']['position'] ?? '' }}
                </td>
                <td style="width: 2%; ">
                    &nbsp;
                </td>
                <td style="width: 33%; border-top:0.5px solid black;">
                    {{ $signatories['notedBy']['name'] ?? '' }}
                    <br />
                    {{ $signatories['notedBy']['position'] ?? '' }}
                </td>
                <td style="width: 2%; ">
                    &nbsp;
                </td>
            </tr>
        </table> --}}

        <table style="table-layout: auto; font-size:10px; margin-top:10mm;">
            <thead>
                <tr style="line-height: 1.1">
                    <th width="90">Account Code</th>
                    <th width="300">Account Name</th>
                    <th width="70" style="text-align:right;">Debit</th>
                    <th width="70" style="text-align:right;">Credit</th>
                    <th width="40"></th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totaldebit = 0;
                    $totalcredit = 0;
                    $sumrowcnt = 1;
                    $count = 0;
                @endphp

                @foreach ($sumbody as $row)
                    @php
                        $acctcode = trim($row['acctcode']);
                        $acctname = $row['acctname'] ?? 'NOT DEFINED';
                        $debit = isset($row['debit']) ? round(floatval($row['debit']), 2) : 0;
                        $credit = isset($row['credit']) ? round(floatval($row['credit']), 2) : 0;
                        $totaldebit += $debit;
                        $totalcredit += $credit;
                        $cdebit = $debit == 0 ? '' : number_format($debit, 2);
                        $ccredit = $credit == 0 ? '' : number_format($credit, 2);
                    @endphp

                    @if ($count == 0)
                        <tr style="line-height: 1.1">
                            <td width=90>{{ $acctcode }}</td>
                            <td width=300>{{ $acctname }}</td>
                            <td width=70 align='right'>{{ $cdebit }}</td>
                            <td width=70 align='right'>{{ $ccredit }}</td>
                            <td width=40>&nbsp;</td>
                            <td rowspan=" {{ $norows }} ">
                                <b>Prepared:</b><br /><br /><br /> {{ str_repeat('_', 30) }}
                                <br />{{ $signatories['preparedBy']['name'] ?? '' }}<br />&nbsp;<br />&nbsp;
                                <b>Checked:</b><br /><br /><br /> {{ str_repeat('_', 30) }}
                                <br />{{ $signatories['checkedBy']['name'] ?? '' }}<br />&nbsp;<br />&nbsp;
                                <b>Noted:</b><br /><br /><br /> {{ str_repeat('_', 30) }}
                                <br />{{ $signatories['notedBy']['name'] ?? '' }}<br />&nbsp;<br />&nbsp;
                            </td>
                        </tr>
                    @else
                        <tr style="line-height: 0.8">
                            <td width="90">{{ $acctcode }}</td>
                            <td width="300">{{ $acctname }}</td>
                            <td width="70" style="text-align:right;">{{ $cdebit }}</td>
                            <td width="70" style="text-align:right;">{{ $ccredit }}</td>
                            <td width="40"></td>
                        </tr>
                    @endif
                    @php
                        $count++;
                    @endphp
                @endforeach

                <tr style="font-weight:bold;">
                    <td colspan="2" style="text-align:right;">TOTAL</td>
                    <td style="text-align:right;">{{ number_format($totaldebit, 2) }}</td>
                    <td style="text-align:right;">{{ number_format($totalcredit, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>

    </page>
</body>

</html>
