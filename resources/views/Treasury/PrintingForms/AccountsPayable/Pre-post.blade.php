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

        <div style="position:absolute; width:100%; height:7mm; left:0mm; top:0mm;">

            @include('Treasury.PrintingForms.AccountsPayable.components.pre-post-header')

            <table width="100%" style="font-size:10px; margin-top:5px; table-layout: fixed; border:1px solid black">

                @for ($j = 1; $j <= 500; $j++)
                    @if (!empty($mytable[$j][0]))
                        <tr style="line-height: 1.2">
                            @for ($k = 0; $k <= $cols; $k++)
                                <td style="word-break: break-all; text-align: left; border:1px solid black;"
                                    @if ($k == 0) @style("word-break: break-all; text-align: left; border:1px solid black; padding-left: 5px;")
                                    @elseif($k == 1) @style("text-align: right; padding-right: 5px; word-break: break-all; text-align: right; border:1px solid black;")
                                    @elseif($k == 2)
                                    @elseif($k == 3)
                                    @else @style("text-align: right; padding-right: 5px; word-break: break-all; text-align: right; border:1px solid black;") @endif>
                                    {{ $mytable[$j][$k] }}
                                </td>
                            @endfor
                        </tr>

                        {{-- @if ($counter > 5)
                            @php
                                $counter = 1;
                            @endphp
                        @endif
                        @php
                            $counter++;
                        @endphp --}}
                    @endif
                @endfor

            </table>

            <table width="100%"
                style="font-size:10px; margin-top:5px; table-layout: fixed; border-top:1px solid black">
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
            <table style="font-size:12px; margin-top:5mm;" width="100%">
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
            </table>

        </div>
    </page>
</body>

</html>
