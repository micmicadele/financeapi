<!doctype html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Petty Cash Voucher Summary</title>
    <style>
        @page {
            margin: 100px 24px 45px;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            color: #222;
        }

        header {
            position: fixed;
            top: -78px;
            left: 0;
            right: 0;
        }

        .report-title {
            margin: 0 0 5px;
            font-size: 18px;
            font-weight: bold;
        }

        .report-branch {
            margin-bottom: 5px;
            font-size: 12px;
            text-transform: uppercase;
        }

        .report-period {
            font-size: 10px;
        }

        footer {
            position: fixed;
            bottom: -28px;
            left: 0;
            right: 0;
        }

        .page-number:before {
            content: "Page " counter(page);
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table th {
            padding: 6px 3px;
            border: 1px solid #aaa;
            background: #e9ecef;
            font-size: 8px;
            text-align: center;
        }

        .report-table td {
            padding: 6px 3px;
            border: 1px solid #ccc;
            vertical-align: top;
            line-height: 1.4;
            overflow-wrap: break-word;
        }

        .report-table tr {
            page-break-inside: avoid;
        }

        .report-table .totals td {
            background: #e9ecef;
            font-weight: bold;
            border-top: 2px solid #555;
        }

        .empty-message {
            text-align: center;
            padding: 20px;
            color: #666;
        }

        .summary {
            width: 260px;
            margin-top: 14px;
            margin-left: auto;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .summary td {
            padding: 7px;
            border-bottom: 1px solid #aaa;
            font-weight: bold;
        }

        .summary .amount {
            text-align: right;
        }
    </style>
</head>

<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details'
    => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.pcv-header-main')
    @php
    // initialize

    $totalVP=0;
    $totalDrVCost=0;
    $totalMktg=0;
    $totalGen= 0;
    $totalPark=0;
    $totalHead=0;
    $totalConfi=0;
    $totalCentral=0;
    $totalProv=0;
    $totalCr=0;
    $totalDr=0;
    use Carbon\Carbon;
    @endphp
    <table class="report-table">
        <thead>
            <tr>
                <th width="3%" rowspan="2">DAY</th>
                <th width="5%" rowspan="2">PCV NO.</th>
                <th width="17%" rowspan="2">PAYEE</th>
                <th width="6%" rowspan="2">VP</th>
                <th width="6%" rowspan="2">DIRECT<br>COST (500)</th>
                <th width="6%" rowspan="2">MKTG &amp;<br>SELLING (600)</th>
                <th width="6%" rowspan="2">GEN &amp;<br>ADMIN (700)</th>
                <th width="6%" rowspan="2">PARK<br>OPER. (800)</th>
                <th width="6%" rowspan="2">HEAD<br>OFFICE (900)</th>
                <th width="6%" rowspan="2">CONFI EXP<br>(1000)</th>
                <th width="6%" rowspan="2">CENTRAL<br>(1100)</th>
                <th width="6%" rowspan="2">PROV FOR<br>INC. TAX (1200)</th>
                <th colspan="3" width="21%">SUNDRIES</th>
            </tr>
            <tr>
                <th>ACCT. CODE</th>
                <th>DEBIT</th>
                <th>CREDIT</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($body as $data)
            @php

            $totalVP+= $data['VP'];
            $totalDrVCost += $data['drcost'];
            $totalMktg += $data['mkt'];
            $totalGen+= $data['gen'];
            $totalPark += $data['park'];
            $totalHead+=$data['head'];
            $totalConfi+=$data['confi'];
            $totalCentral+=$data['central'];
            $totalProv+=$data['prov'];
            $totalCr+=$data['nCredit'];
            $totalDr+=$data['nDebit'];

            @endphp
            <tr>
                <td style='text-align: center;'>
                    {{ Carbon::parse($data['Date'])->format('d') }}
                </td>
                <td style='text-align: center;'>
                    {{ $data['PCVNum'] }}
                </td>
                <td style='text-align: left;'>
                    {{ ($data['Payee']) }}
                </td>
                <td style='text-align: right;'>
                    {{ $data['VP'] == 0 ? '' : number_format($data['VP'],2) }}
                </td>
                <td style='text-align: right;'>
                    {{ $data['drcost'] == 0 ? '' : number_format($data['drcost'],2) }}
                </td>

                <td style='text-align: right;'>
                    {{ $data['mkt']  == 0 ? '' : number_format($data['mkt'],2)}}
                </td>

                <td style='text-align: right;'>
                    {{ ($data['gen']) == 0 ? '' :number_format( $data['gen'],2) }}
                </td>

                <td style='text-align: right;'>
                    {{ ($data['park']) ==0 ? '' :number_format($data['park'],2) }}
                </td>

                <td style='text-align: right;'>
                    {{ ($data['head']) == 0? '' :number_format($data['head'],2)}}
                </td>

                <td style='text-align: right;'>
                    {{ ($data['confi']) == 0? '' :number_format( $data['confi'],2) }}
                </td>

                <td style='text-align: right;'>
                    {{ ($data['central']) == 0 ? '' : number_format($data['central'],2)}}
                </td>

                <td style='text-align: right;'>
                    {{ ($data['prov']) == 0 ? '' : number_format($data['prov'],2) }}
                </td>
                <td style='text-align: left;'>
                    @if(!empty($data['AcctCode']) && count($data['AcctCode']) > 0)
                    @foreach ($data['AcctCode'] as $acc)
                    {{$acc}} <br />

                    @endforeach
                    @endif
                </td>
                <td style='text-align: right;'>
                    @foreach ($data['cDebit'] as $debit)
                    {{$debit != '' && $debit > 0 ? number_format($debit,2) : '--'}} <br />
                    @endforeach
                </td>

                <td style='text-align: right;'>
                    @foreach ($data['cCredit'] as $credit)
                    {{$credit != ''  && $credit > 0 ? number_format($credit,2) : '--'}} <br />
                    @endforeach
                </td>
            </tr>
            @endforeach
            @if(count($body) === 0)
            <tr>
                <td colspan="15" class="empty-message">No petty cash vouchers found for this period.</td>
            </tr>
            @endif
            <tr class="totals">
                <td colspan="3" align='right'><b>TOTAL : </b></td>
                <td align='right'>{{number_format($totalVP,2)}}</td>
                <td align='right'>{{number_format($totalDrVCost,2)}}</td>
                <td align='right'>{{number_format($totalMktg,2)}}</td>
                <td align='right'>{{number_format($totalGen,2)}}</td>
                <td align='right'>{{number_format($totalPark,2)}}</td>
                <td align='right'>{{number_format($totalHead,2)}}</td>
                <td align='right'>{{number_format($totalConfi,2)}}</td>
                <td align='right'>{{number_format($totalCentral,2)}}</td>
                <td align='right'>{{number_format($totalProv,2)}}</td>
                <td></td>
                <td align="right">{{ number_format($totalDr, 2) }}</td>
                <td align="right">{{ number_format($totalCr, 2) }}</td>
            </tr>
        <tr class="totals">
            @php
            $totalDebits = $totalDrVCost + $totalMktg + $totalGen + $totalPark + $totalHead + $totalConfi
            + $totalCentral + $totalProv + $totalDr;
            $totalCredits = $totalVP + $totalCr;
            @endphp
            <td colspan="13" align="right">TOTAL DEBITS</td>
            <td align="right">{{number_format($totalDebits,2)}}</td>
            <td></td>
        </tr>
        <tr class="totals">
            <td colspan="13" align="right">TOTAL CREDITS</td>
            <td></td>
            <td align="right">{{number_format($totalCredits,2)}}</td>
        </tr>
        </tbody>
    </table>


</body>

</html>