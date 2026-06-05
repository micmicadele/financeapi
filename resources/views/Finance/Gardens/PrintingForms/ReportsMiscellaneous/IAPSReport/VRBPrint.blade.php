<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>VRB</title>

<head>
    <!-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> -->

    <style>
    /** Define the margins of your page **/
    @page {
        margin: 70px 25px;
    }

    body {
        font-family: 'Poppins', sans-serif;
    }

    header {
        position: fixed;
        top: -60px;
        left: 0px;
        right: 0px;
        height: 50px;
    }

    footer {
        position: fixed;
        bottom: -60px;
        left: 0px;
        right: 0px;
        height: 20px;
    }

    .page-number:before {
        content: "Page: "counter(page);
    }
    </style>
</head>

<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details'
    => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.vrb-header-main')
    @php
    // initialize

    $rowcounter = 1;
    $titlecounter = 1;
    $subrowcounter = 1;
    $subtitlecounter = 1;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->
        <table style="font-size:11px; position:relative;  height:7mm;top:9mm; color:#222;" cellpadding="0 1"
            cellspacing="0 1">
            @foreach ($body as $title => $data)
            @php
            $totalCredit = 0;
            $totalDebit = 0;
            @endphp
            @if($title != 'First')
            <tr>
                <td colspan="4" style="text-align: center;">
                    <b><u>{{$title}}</u></b>
                </td>
            </tr>
            @endif
            @if($title == 'DETAILED REPORT FOR DIRECT COST')
            @foreach ($data as $item => $sub)
            @php
            $subTotalCredit = 0;
            $subTotalDebit = 0;
            @endphp
            <tr colspan=4>
                <td><u>{{$item}}</u></td>
            </tr>
            @foreach ($sub as $subData)
            <tr>
                <td>{{$subData['AcctCode']}}</td>
                <td>{{$subData['AcctName']}}</td>
                <td style="text-align: right;">{{number_format($subData['Debit'], 2)}}</td>
                <td style="text-align: right;">{{number_format($subData['Credit'], 2)}}</td>
            </tr>
            @php
            $subTotalCredit += $subData['Credit'];
            $subTotalDebit += $subData['Debit'];

            @endphp
            @if($subrowcounter == count($sub))
            <tr>
                <td colspan="4">
                    <div style="border-bottom: .01mm solid #000;"></div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: right;">
                    <b>
                        SUBTOTAL
                    </b>
                </td>
                <td style="text-align: right;">

                    {{number_format($subTotalDebit, 2)}}

                </td>
                <td style="text-align: right;">

                    {{number_format($subTotalCredit, 2)}}

                </td>
            </tr>
            @php
            $subrowcounter = 0;
            @endphp
            @endif
            @php
            $subrowcounter++;
            @endphp
            @endforeach
            @php
            $totalDebit += $subTotalDebit;
            $totalCredit += $subTotalCredit;
            @endphp
            @if($subtitlecounter == count($data))
            <tr>
                <td colspan="4">
                    <div style="border-bottom: .01mm solid #000;"></div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: right;">
                    <b>
                        TOTAL
                    </b>
                </td>
                <td style="text-align: right;">

                    {{number_format($totalDebit, 2)}}

                </td>
                <td style="text-align: right;">

                    {{number_format($totalCredit, 2)}}

                </td>
            </tr>
            <tr>
                <td colspan="4">
                    <div style="page-break-after: always;"></div>
                </td>
            </tr>
            @endif
            @php
            $subtitlecounter++;
            @endphp
            @endforeach
            @else
            @foreach ($data as $item)
            <tr>
                <td width='20mm'>
                    {{$item['AcctCode'] }}
                </td>
                <td width='121.5mm'>
                    {{$item['AcctName']}}
                </td>
                <td style="text-align: right;" width='29mm'>
                    {{ $item['Debit'] == 0 ? '' :number_format($item['Debit'],2)}}
                </td>
                <td style="text-align: right;" width='29mm'>
                    {{ $item['Credit'] == 0 ? '' : number_format($item['Credit'],2)}}
                </td>
            </tr>
            @php
            $totalCredit += $item['Credit'];
            $totalDebit += $item['Debit'];
            $rowcounter++;
            @endphp
            @if($rowcounter > count($data))
            <tr>
                <td colspan="4">
                    <div style="border-bottom: .01mm solid #000;"></div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: right;">
                    <b>
                        TOTAL
                    </b>
                </td>
                <td style="text-align: right;">

                    {{number_format($totalDebit, 2)}}

                </td>
                <td style="text-align: right;">

                    {{number_format($totalCredit, 2)}}

                </td>
            </tr>
            @if($titlecounter < count($body)) <tr>
                <td colspan="4">
                    <div style="page-break-after: always;"></div>
                </td>
                </tr>
                @endif

                @php
                $rowcounter = 1;
                @endphp
                @endif

                @endforeach
                @endif
                @php
                $titlecounter++;
                @endphp
                @endforeach
        </table>
        </div>
    </page>

</body>

</html>