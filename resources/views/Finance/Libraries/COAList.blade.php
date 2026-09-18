<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>COA LIST - {{ $data['company'] }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 10px 10px 10px 10px;
            /* top right bottom left */
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>


@php

    $logo = 'eg.png';

    if (trim($data['company']) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($data['company']) == 'CREMATORY') {
        $logo = 'ecc.png';
    } elseif (trim($data['company']) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($data['company']) == 'KIA') {
        $logo = 'plmi.png';
    } elseif (trim($data['company']) == 'GARDEN PAWS') {
        $logo = 'pet.png';
    }

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <table width="100%" style="margin-top: 5mm; border-collapse: collapse;">
            <thead style="font-size: 14px; font-weight: bold;">
                <tr>
                    <th width="50%">
                        <img style="margin-left:10mm; margin-bottom: 5mm;" src={{ $logo }} height=80
                            width="auto" />
                    </th>
                    <th width="50%" style="margin-right:5px; text-align: right;">
                        CHART OF ACCOUNTS - {{ $data['company'] }}
                    </th>
                </tr>

                <tr style="background-color: gray;">
                    <th width="50%" align="center" style="border: 1px solid black; padding:1.5mm;">
                        ACCOUNT CODE
                    </th>
                    <th width="50%" align="center" style="border: 1px solid black; padding:1.5mm;">
                        ACCOUNT NAME
                    </th>
                </tr>
            </thead>

            <tbody style="font-size:12px;">

                {{-- NO DATA --}}
                @if (count($data['body']) == 0)
                    <tr style='background-color:#F8F9F9;'>
                        <td colspan="2" style="font-style: italic; font-weight: bold;" align="center">
                            NO DATA FOUND
                        </td>
                    </tr>
                @endif

                @php
                    $rowcounter = 0;
                @endphp
                @foreach ($data['body'] as $list)
                    @php
                        $rowcounter++;

                        $modulo = $rowcounter % 2;
                    @endphp

                    @if ($modulo == 0)
                        <tr style='background-color:#EAEDED;'>
                        @else
                        <tr style='background-color:#F8F9F9;'>
                    @endif

                    <td align="left">
                        {{ $list->acctcode }}
                    </td>
                    <td align="left">
                        {{ $list->acctname }}
                    </td>

                    </tr>
                @endforeach
            </tbody>

        </table>


    </page>
</body>

</html>
