<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>2307</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px;
        }
    </style>
</head>

@php

    // $image = 'imgfrm2307_enu_signed.bmp';

    // if ($signatory->brcode != '001') {
    $image = 'imgfrm2307.bmp';
    // }
@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style='position:absolute; left:0mm; top:0mm;'>
            <img src={{ $image }} width=1110 height=1450 />


            {{-- PART 1 --}}
            <div style='position:absolute; left:75mm; top:49mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:30px; height:20px; border: none; background: transparent; none; align=center;">{{ $rfvDetails['dateFrom']->month }}
                </span>
            </div>
            <div style='position:absolute; left:89mm; top:49mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:30px; height:20px; border: none; background: transparent; none; align=center;">{{ $rfvDetails['dateFrom']->day }}
                </span>
            </div>
            <div style='position:absolute; left:101mm; top:49mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1.1em; width:80px; height:20px; border: none; background: transparent; none; align=center;">{{ $rfvDetails['dateFrom']->year }}
                </span>

            </div>
            <div style='position:absolute; left:195mm; top:49mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:30px; height:20px; border: none; background: transparent; align=center;">{{ $rfvDetails['dateTo']->month }}
                </span>
            </div>
            <div style='position:absolute; left:208mm; top:49mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:30px; height:20px; border: none; background: transparent; none; align=center;">{{ $rfvDetails['dateTo']->day }}
                </span>
            </div>
            <div style='position:absolute; left:221mm; top:49mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1.1em; width:80px; height:21px; border: none; background: transparent; none; align=center;">{{ $rfvDetails['dateTo']->year }}
                </span>
            </div>

            {{-- PAYEE --}}
            {{-- TIN --}}
            <div style='position:absolute; left:102mm; top:63mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayeeTIN'][0] }}
                </span>
            </div>
            <div style='position:absolute; left:127mm; top:63mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayeeTIN'][1] }}
                </span>
            </div>
            <div style='position:absolute; left:153mm; top:63mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayeeTIN'][2] }}
                </span>
            </div>
            <div style='position:absolute; left:176mm; top:63mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1.5em; width:120px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayeeTIN'][3] }}
                </span>
            </div>
            {{-- NAME & ADDRESS --}}
            <div style='position:absolute; left:20mm; top:75.5mm;'>
                <span
                    style="font-size:12px; width:270mm; height:17px; border: none; background: transparent; align=left;">
                    {{ strtoupper(strtolower(trim($rfvDetails['PayeeDetails']->RegName))) }}
                </span>
            </div>

            <div style='position:absolute; left:20mm; top:88mm;'>
                <span
                    style="font-size:12px; width:260mm; height:17px; border: none; background: transparent; align=left;">
                    {{ strtoupper(strtolower(trim($rfvDetails['PayeeDetails']->Address))) }}
                </span>
            </div>

            {{-- ZIP CODE --}}
            <div style='position:absolute; left:264mm; top:88mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=left;">
                    {{ $rfvDetails['PayeeDetails']->zipcode }}
                </span>
            </div>
            {{-- PAYOR --}}
            <div style='position:absolute; left:103mm; top:115mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayorTIN'][0] }}
                </span>
            </div>
            <div style='position:absolute; left:128mm; top:115mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayorTIN'][1] }}
                </span>
            </div>
            <div style='position:absolute; left:153mm; top:115mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayorTIN'][2] }}
                </span>
            </div>
            <div style='position:absolute; left:177mm; top:115mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1.5em; width:120px; height:17px; border: none; background: transparent; align=center;">
                    {{ $rfvDetails['PayorTIN'][3] }}
                </span>
            </div>
            {{-- NAME & ADDRESS --}}
            <div style='position:absolute; left:20mm; top:127mm;'>
                <span
                    style="font-size:12px; width:270mm; height:17px; border: none; background: transparent; align=left;">
                    {{ strtoupper(strtolower(trim($rfvDetails['PayorDetails']->RegName))) }}
                </span>
            </div>

            <div style='position:absolute; left:20mm; top:139mm;'>
                <span
                    style="font-size:12px; width:260mm; height:17px; border: none; background: transparent; align=left;">
                    {{ strtoupper(strtolower(trim($rfvDetails['PayorDetails']->Address))) }}
                </span>
            </div>

            {{-- ZIP CODE --}}
            <div style='position:absolute; left:264mm; top:139mm;'>
                <span
                    style="font-size:14px; letter-spacing: 1em; width:80px; height:17px; border: none; background: transparent; align=left;">
                    {{ $rfvDetails['PayorDetails']?->zipcode }}
                </span>
            </div>

            {{-- PART III Payments subject to WTAX --}}
            <table style='position:absolute; left:10mm; top:162mm; font-size:13px; line-height: 165%;'>
                {{-- TABLE HEADER --}}
                @php
                    $totalGross1 = $totalGross2 = $totalGross3 = $totalCredit = $totalGrosses = 0;
                @endphp
                @foreach ($rfvDetails['Details'] as $data)
                    <tr>
                        <td style="width:75mm;  height:17px; border: none;  text-align:left;">
                            {{ strtoupper(strtolower(trim($data->description))) }}

                        </td>
                        <td style="width:20mm; vertical-align:top; height:17px; border: none;  text-align:left;">
                            {{ strtoupper(strtolower(trim($data->atc))) }}

                        </td>
                        <td
                            style="width:34mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                            {{ $data->gross1 > 0 ? number_format(floatval($data->gross1), 2) : '' }}

                        </td>
                        <td
                            style="width:34mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                            {{ $data->gross2 > 0 ? number_format(floatval($data->gross2), 2) : '' }}

                        </td>
                        <td
                            style="width:34mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                            {{ $data->gross3 > 0 ? number_format(floatval($data->gross3), 2) : '' }}

                        </td>

                        <td
                            style="width:33mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                            {{ $data->gross1 + $data->gross2 + $data->gross3 > 0 ? number_format(floatval($data->gross1 + $data->gross2 + $data->gross3), 2) : '' }}

                        </td>

                        <td
                            style="width:40mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                            {{ $data->credit > 0 ? number_format(floatval($data->credit), 2) : '' }}

                        </td>

                        @php
                            $totalGross1 += $data->gross1;
                            $totalGross2 += $data->gross2;
                            $totalGross3 += $data->gross3;
                            $totalGrosses += $data->gross1 + $data->gross2 + $data->gross3;
                            $totalCredit += $data->credit;
                        @endphp
                    </tr>
                @endforeach
            </table>

            {{-- TOTALS --}}
            <table style='position:absolute; left:10mm; top:220mm; font-size:13px; line-height: 165%;'>
                <tr>
                    <td colspan="2" style="width:95mm;  height:17px; border: none;  text-align:left;">
                        &nbsp;
                    </td>
                    <td
                        style="width:34mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                        {{ $totalGross1 > 0 ? number_format(floatval($totalGross1), 2) : '' }}
                    </td>
                    <td
                        style="width:34mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                        {{ $totalGross2 > 0 ? number_format(floatval($totalGross2), 2) : '' }}
                    </td>
                    <td
                        style="width:34mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                        {{ $totalGross3 > 0 ? number_format(floatval($totalGross3), 2) : '' }}
                    </td>

                    <td
                        style="width:33mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                        {{ $totalGrosses > 0 ? number_format(floatval($totalGrosses), 2) : '' }}
                    </td>

                    <td
                        style="width:40mm; padding-right:1mm; vertical-align:top; height:17px; border: none;  text-align:right;">
                        {{ $totalCredit > 0 ? number_format(floatval($totalCredit), 2) : '' }}
                    </td>
                </tr>
            </table>


            @if ($signatory->brcode != '001')
                <div style='position:absolute; left:125mm; top:314mm;'>
                    <input type="text" name="sign1name" id="sign1name" value="{{ $signatory->Name }}"
                        style="font-size:12px; letter-spacing: 0.3em; width:300px; height:17px; border: none; background: transparent; align=center;"
                        readonly />
                </div>
                <div style='position:absolute; left:110mm; top:317mm;'>
                    <input type="text" name="sign1title" id="sign1title" value="{{ $signatory->TIN }}"
                        style="font-size:10px; width:500px; height:17px; border: none; background: transparent; align=center;"
                        readonly />
                </div>
            @else
                <div style='position:absolute; left:140mm; top:310mm;'>
                    <img src='mct.png' width=40 height=60 />
                </div>

                <div style='position:absolute; left:125mm; top:314mm;'>
                    <input type="text" name="sign1name" id="sign1name" value="{{ $signatory->Name }}"
                        style="font-size:12px; letter-spacing: 0.3em; width:300px; height:17px; border: none; background: transparent; align=center;"
                        readonly />
                </div>

                <div style='position:absolute; left:127mm; top:317mm;'>
                    <input type="text" name="sign1title" id="sign1title" value="{{ $signatory->TIN }}"
                        style="font-size:10px; width:500px; height:17px; border: none; background: transparent; align=center;"
                        readonly />
                </div>
            @endif
        </div>

    </page>
</body>

</html>
