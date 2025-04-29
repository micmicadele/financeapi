<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }} </title>

<head>
    {{-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> --}}
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 5mm 20px 56px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $header['footer_details']])

    <table class="w-full border-spacing-none text-xs">
        @php
            $page_count = 0;
            $row_count = 0;
            $ctr = 0;
            $totalCtr = 0;
            $tempArName = '';
            $t_EpiEndBal = $t_EpiCaBalAmt = $t_EpiAdj = $t_EpiInst = $t_EpiDp = $t_EpiFp = $t_EpiCs = $t_EpiSJ = $t_EpiCaBegBal = $t_EpiBegBal = 0;
            $g_EpiEndBal = $g_EpiCaBalAmt = $g_EpiAdj = $g_EpiInst = $g_EpiDp = $g_EpiFp = $g_EpiCs = $g_EpiSJ = $g_EpiCaBegBal = $g_EpiBegBal = 0;
        @endphp

        @foreach ($areaarray as $rowarea)
            @php
                $xdisarr = $rowarea['disarr'];
                $xarr = explode('^', $xdisarr);
                $xArName = $xarr[0];
                $xcontYear = $xarr[1];
                $xDevCost = $xarr[2];

                $disctr = array_key_exists($xdisarr, $myarray) ? count($myarray[$xdisarr]) : 0;

                $sub_EpiBegBal = $sub_EpiCaBegBal = $sub_EpiSJ = $sub_EpiCs = $sub_EpiFp = $sub_EpiDp = $sub_EpiInst = $sub_EpiAdj = $sub_EpiCaBalAmt = $sub_EpiEndBal = 0;
            @endphp
            @if ($page_count == 0)
                @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                @php
                    $page_count++;
                @endphp
            @endif
            @if ($tempArName != $xArName && $totalCtr > 0)
                @php
                    $row_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                @endif
                <tr>
                    <td colspan='2'></td>
                    <td colspan='10'>
                        <hr />
                    </td>
                    <td></td>
                </tr>
                @php
                    $row_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                @endif
                <tr>
                    <td colspan='13'><b>{{ $tempArName }}</b></td>
                </tr>
                @php
                    $row_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                @endif
                <tr>
                    <td colspan='2'><b>GROUP AREA TOTAL</b></td>
                    <td align='right'>{{ $t_EpiBegBal ? number_format($t_EpiBegBal, 2) : '-' }}</td>
                    <td align='right'>{{ $t_EpiCaBegBal ? number_format($t_EpiCaBegBal, 2) : '-' }}
                    </td>
                    <td align='right'>{{ $t_EpiSJ ? number_format($t_EpiSJ, 2) : '-' }}</td>
                    <td align='right'>{{ $t_EpiCs ? number_format($t_EpiCs, 2) : '-' }}</td>
                    <td align='right'>{{ $t_EpiFp ? number_format($t_EpiFp, 2) : '-' }}</td>
                    <td align='right'>{{ $t_EpiDp ? number_format($t_EpiDp, 2) : '-' }}</td>
                    <td align='right'>{{ $t_EpiInst ? number_format($t_EpiInst, 2) : '-' }}</td>
                    <td align='right'>{{ $t_EpiAdj ? number_format($t_EpiAdj, 2) : '-' }}</td>
                    <td align='right'>{{ $t_EpiCaBalAmt ? number_format($t_EpiCaBalAmt, 2) : '-' }}
                    </td>
                    <td align='right'>{{ $t_EpiEndBal ? number_format($t_EpiEndBal, 2) : '-' }}
                    </td>
                    <td align='left'>&nbsp;</td>
                </tr>
                @php
                    $row_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                @endif
                <tr>
                    <td colspan='2'></td>
                    <td colspan='10'>
                        <hr />
                    </td>
                    <td></td>
                </tr>

                @php
                    $ctr += 4;
                    $t_EpiBegBal = $t_EpiCaBegBal = $t_EpiSJ = $t_EpiCs = $t_EpiFp = $t_EpiDp = $t_EpiInst = $t_EpiAdj = $t_EpiCaBalAmt = $t_EpiEndBal = 0;
                @endphp
            @endif


            @if ($tempArName != $xArName)
                @php
                    $row_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                @endif
                <tr>
                    <td colspan='13' width=300 align='left'><u><b>{{ $xArName }}</b></u></td>
                </tr>

                @php
                    $ctr += 1;
                @endphp
            @endif

            @if ($disctr > 0)
                @php
                    $row_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                @endif
                <tr>
                    <td colspan='13' width=300 align='left'>
                        <b>CONTRACT YEAR: {{ $xcontYear }} | DEVELOPMENT COST:
                            {{ $xDevCost ? number_format($xDevCost, 2) : '-' }}</b>
                    </td>
                </tr>
                @php
                    $ctr = 0;
                @endphp
            @endif

            @if (array_key_exists($xdisarr, $myarray))
                @foreach ($myarray[$xdisarr] as $rowcontract)
                    @php
                        $ctr++;
                        $xAreaName = $rowcontract['AreaName'];
                        $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                        $xContDate = $rowcontract['ContDate'];
                        $xEpiBegBal = isset($rowcontract['EpiBegBal']) ? (float) $rowcontract['EpiBegBal'] : 0;
                        $xEpiCaBegBal = isset($rowcontract['EpiCaBegBal']) ? (float) $rowcontract['EpiCaBegBal'] : 0;
                        $xEpiSJ = isset($rowcontract['EpiSJ']) ? (float) $rowcontract['EpiSJ'] : 0;
                        $xEpiCs = isset($rowcontract['EpiCs']) ? (float) $rowcontract['EpiCs'] : 0;
                        $xEpiFp = isset($rowcontract['EpiFp']) ? (float) $rowcontract['EpiFp'] : 0;
                        $xEpiDp = isset($rowcontract['EpiDp']) ? (float) $rowcontract['EpiDp'] : 0;
                        $xEpiInst = isset($rowcontract['EpiInst']) ? (float) $rowcontract['EpiInst'] : 0;
                        $xEpiAdj = isset($rowcontract['EpiAdj']) ? (float) $rowcontract['EpiAdj'] : 0;
                        $xEpiCaBalAmt = isset($rowcontract['EpiCaBalAmt']) ? (float) $rowcontract['EpiCaBalAmt'] : 0;
                        $xEpiEndBal = isset($rowcontract['EpiEndBal']) ? (float) $rowcontract['EpiEndBal'] : 0;
                        $xContStatus = $rowcontract['ContStatus'];
                        $xDevCost = isset($rowcontract['DevCost']) ? (float) $rowcontract['DevCost'] : 0;

                        $sub_EpiBegBal += +$xEpiBegBal;
                        $sub_EpiCaBegBal += +$xEpiCaBegBal;
                        $sub_EpiSJ += +$xEpiSJ;
                        $sub_EpiCs += +$xEpiCs;
                        $sub_EpiFp += +$xEpiFp;
                        $sub_EpiDp += +$xEpiDp;
                        $sub_EpiInst += +$xEpiInst;
                        $sub_EpiAdj += +$xEpiAdj;
                        $sub_EpiCaBalAmt += +$xEpiCaBalAmt;
                        $sub_EpiEndBal += +$xEpiEndBal;

                        $t_EpiBegBal += +$xEpiBegBal;
                        $t_EpiCaBegBal += +$xEpiCaBegBal;
                        $t_EpiSJ += +$xEpiSJ;
                        $t_EpiCs += +$xEpiCs;
                        $t_EpiFp += +$xEpiFp;
                        $t_EpiDp += +$xEpiDp;
                        $t_EpiInst += +$xEpiInst;
                        $t_EpiAdj += +$xEpiAdj;
                        $t_EpiCaBalAmt += +$xEpiCaBalAmt;
                        $t_EpiEndBal += +$xEpiEndBal;

                        $g_EpiBegBal += +$xEpiBegBal;
                        $g_EpiCaBegBal += +$xEpiCaBegBal;
                        $g_EpiSJ += +$xEpiSJ;
                        $g_EpiCs += +$xEpiCs;
                        $g_EpiFp += +$xEpiFp;
                        $g_EpiDp += +$xEpiDp;
                        $g_EpiInst += +$xEpiInst;
                        $g_EpiAdj += +$xEpiAdj;
                        $g_EpiCaBalAmt += +$xEpiCaBalAmt;
                        $g_EpiEndBal += +$xEpiEndBal;
                        $row_count++;
                    @endphp
                    @if ($row_count >= 42)
                        @php
                            echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        @endphp
                        @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                    @endif

                    <tr>
                        <td align='center'>{{ $xContNumber }}</td>
                        <td align='center'>{{ $xContDate }}</td>
                        <td align='right'>
                            {{ $xEpiBegBal ? ($xEpiBegBal ? number_format($xEpiBegBal, 2) : '-') : '-' }}</td>
                        <td align='right'>
                            {{ $xEpiCaBegBal ? number_format($xEpiCaBegBal, 2) : '-' }}
                        </td>
                        <td align='right'>{{ $xEpiSJ ? number_format($xEpiSJ, 2) : '-' }}</td>
                        <td align='right'>{{ $xEpiCs ? number_format($xEpiCs, 2) : '-' }}</td>
                        <td align='right'>{{ $xEpiFp ? number_format($xEpiFp, 2) : '-' }}</td>
                        <td align='right'>{{ $xEpiDp ? number_format($xEpiDp, 2) : '-' }}</td>
                        <td align='right'>{{ $xEpiInst ? number_format($xEpiInst, 2) : '-' }}</td>
                        <td align='right'>{{ $xEpiAdj ? number_format($xEpiAdj, 2) : '-' }}</td>
                        <td align='right'>
                            {{ $xEpiCaBalAmt ? number_format($xEpiCaBalAmt, 2) : '-' }}
                        </td>
                        <td align='right'>{{ $xEpiEndBal ? number_format($xEpiEndBal, 2) : '-' }}
                        </td>
                        <td align='left'>{{ $xContStatus }}</td>
                    </tr>

                    @if ($ctr > 24)
                        @php $ctr = 0 @endphp
                    @endif

                    @if ($ctr >= $disctr)
                        @php
                            $row_count++;
                        @endphp
                        @if ($row_count >= 42)
                            @php
                                echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                                $row_count = 0;
                            @endphp
                            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                        @endif
                        <tr>
                            <td colspan='2'></td>
                            <td colspan='10'>
                                <hr />
                            </td>
                            <td></td>
                        </tr>
                        @php
                            $row_count++;
                        @endphp
                        @if ($row_count >= 42)
                            @php
                                echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                                $row_count = 0;
                            @endphp
                            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
                        @endif
                        <tr>
                            <td colspan='2'><b>SUB TOTAL</b></td>
                            <td align='right'>{{ $sub_EpiBegBal ? number_format($sub_EpiBegBal, 2) : '-' }}</td>
                            <td align='right'>{{ $sub_EpiCaBegBal ? number_format($sub_EpiCaBegBal, 2) : '-' }}
                            </td>
                            <td align='right'>{{ $sub_EpiSJ ? number_format($sub_EpiSJ, 2) : '-' }}</td>
                            <td align='right'>{{ $sub_EpiCs ? number_format($sub_EpiCs, 2) : '-' }}</td>
                            <td align='right'>{{ $sub_EpiFp ? number_format($sub_EpiFp, 2) : '-' }}</td>
                            <td align='right'>{{ $sub_EpiDp ? number_format($sub_EpiDp, 2) : '-' }}</td>
                            <td align='right'>{{ $sub_EpiInst ? number_format($sub_EpiInst, 2) : '-' }}</td>
                            <td align='right'>{{ $sub_EpiAdj ? number_format($sub_EpiAdj, 2) : '-' }}</td>
                            <td align='right'>{{ $sub_EpiCaBalAmt ? number_format($sub_EpiCaBalAmt, 2) : '-' }}
                            </td>
                            <td align='right'>{{ $sub_EpiEndBal ? number_format($sub_EpiEndBal, 2) : '-' }}</td>
                            <td align='left'>&nbsp;</td>
                        </tr>

                        @php
                            $sub_EpiBegBal = $sub_EpiCaBegBal = $sub_EpiSJ = $sub_EpiCs = $sub_EpiFp = $sub_EpiDp = $sub_EpiInst = $sub_EpiAdj = $sub_EpiCaBalAmt = $sub_EpiEndBal = 0;
                            $ctr += 2;
                        @endphp
                    @endif

                    @php
                        $tempcontYear = $xcontYear;
                    @endphp
                @endforeach
            @endif

            @php
                $totalCtr++;
                $tempArName = $xArName;
            @endphp
        @endforeach

        <tr>
            <td colspan='2'></td>
            <td colspan='10'>
                <hr />
            </td>
            <td></td>
        </tr>
        @php
            $row_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
        @endif
        <tr>
            <td colspan='13'><b>{{ $tempArName }}</b></td>
        </tr>
        @php
            $row_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
        @endif
        <tr>
            <td colspan='2'><b>GROUP AREA TOTAL</b></td>
            <td align='right'>{{ $t_EpiBegBal ? number_format($t_EpiBegBal, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiCaBegBal ? number_format($t_EpiCaBegBal, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiSJ ? number_format($t_EpiSJ, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiCs ? number_format($t_EpiCs, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiFp ? number_format($t_EpiFp, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiDp ? number_format($t_EpiDp, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiInst ? number_format($t_EpiInst, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiAdj ? number_format($t_EpiAdj, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiCaBalAmt ? number_format($t_EpiCaBalAmt, 2) : '-' }}</td>
            <td align='right'>{{ $t_EpiEndBal ? number_format($t_EpiEndBal, 2) : '-' }}</td>
            <td align='left'>&nbsp;</td>
        </tr>

        @php
            $row_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
        @endif
        <tr>
            <td colspan='2'>&nbsp;</td>
            <td colspan="10">
                <hr />
            </td>
            <td></td>
        </tr>
        @php
            $row_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
        @endif
        <tr>
            <td colspan='2'><b>GRAND TOTAL</b></td>
            <td align='right'>{{ $g_EpiBegBal ? number_format($g_EpiBegBal, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiCaBegBal ? number_format($g_EpiCaBegBal, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiSJ ? number_format($g_EpiSJ, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiCs ? number_format($g_EpiCs, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiFp ? number_format($g_EpiFp, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiDp ? number_format($g_EpiDp, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiInst ? number_format($g_EpiInst, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiAdj ? number_format($g_EpiAdj, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiCaBalAmt ? number_format($g_EpiCaBalAmt, 2) : '-' }}</td>
            <td align='right'>{{ $g_EpiEndBal ? number_format($g_EpiEndBal, 2) : '-' }}</td>
            <td align='left'>&nbsp;</td>
        </tr>
        @php
            $row_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="13"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main')
        @endif
        <tr>
            <td colspan='2'>&nbsp;</td>
            <td colspan="10">
                <hr />
            </td>
            <td></td>
        </tr>
    </table>
    {{-- <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-main', [
            'header' => $header,
        ])

        @php

            // initialize
            $ctr = 0;
            $totalCtr = 0;
            $tempArName = '';
            $t_EpiEndBal = $t_EpiCaBalAmt = $t_EpiAdj = $t_EpiInst = $t_EpiDp = $t_EpiFp = $t_EpiCs = $t_EpiSJ = $t_EpiCaBegBal = $t_EpiBegBal = 0;
            $g_EpiEndBal = $g_EpiCaBalAmt = $g_EpiAdj = $g_EpiInst = $g_EpiDp = $g_EpiFp = $g_EpiCs = $g_EpiSJ = $g_EpiCaBegBal = $g_EpiBegBal = 0;
        @endphp

        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
            @foreach ($areaarray as $rowarea)
                @php
                    $xdisarr = $rowarea['disarr'];
                    $xarr = explode('^', $xdisarr);
                    $xArName = $xarr[0];
                    $xcontYear = $xarr[1];
                    $xDevCost = $xarr[2];

                    $disctr = array_key_exists($xdisarr, $myarray) ? count($myarray[$xdisarr]) : 0;

                    $sub_EpiBegBal = $sub_EpiCaBegBal = $sub_EpiSJ = $sub_EpiCs = $sub_EpiFp = $sub_EpiDp = $sub_EpiInst = $sub_EpiAdj = $sub_EpiCaBalAmt = $sub_EpiEndBal = 0;
                @endphp

                @if ($tempArName != $xArName && $totalCtr > 0)
                    <tr>
                        <td colspan='2'></td>
                        <td colspan='10'>
                            <hr />
                        </td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan='13'><b>{{ $tempArName }}</b></td>
                    </tr>
                    <tr>
                        <td width='62mm' colspan='2'><b>GROUP AREA TOTAL</b></td>
                        <td width='21mm' align='right'>{{ $t_EpiBegBal ? number_format($t_EpiBegBal, 2) : '-' }}</td>
                        <td width='21mm' align='right'>{{ $t_EpiCaBegBal ? number_format($t_EpiCaBegBal, 2) : '-' }}
                        </td>
                        <td width='21mm' align='right'>{{ $t_EpiSJ ? number_format($t_EpiSJ, 2) : '-' }}</td>
                        <td width='21mm' align='right'>{{ $t_EpiCs ? number_format($t_EpiCs, 2) : '-' }}</td>
                        <td width='21mm' align='right'>{{ $t_EpiFp ? number_format($t_EpiFp, 2) : '-' }}</td>
                        <td width='21mm' align='right'>{{ $t_EpiDp ? number_format($t_EpiDp, 2) : '-' }}</td>
                        <td width='21mm' align='right'>{{ $t_EpiInst ? number_format($t_EpiInst, 2) : '-' }}</td>
                        <td width='31mm' align='right'>{{ $t_EpiAdj ? number_format($t_EpiAdj, 2) : '-' }}</td>
                        <td width='31mm' align='right'>{{ $t_EpiCaBalAmt ? number_format($t_EpiCaBalAmt, 2) : '-' }}
                        </td>
                        <td width='31mm' align='right'>{{ $t_EpiEndBal ? number_format($t_EpiEndBal, 2) : '-' }}
                        </td>
                        <td align='left'>&nbsp;</td>
                    </tr>
                    <tr>
                        <td colspan='2'></td>
                        <td colspan='10'>
                            <hr />
                        </td>
                        <td></td>
                    </tr>

                    @php
                        $t_EpiBegBal = $t_EpiCaBegBal = $t_EpiSJ = $t_EpiCs = $t_EpiFp = $t_EpiDp = $t_EpiInst = $t_EpiAdj = $t_EpiCaBalAmt = $t_EpiEndBal = 0;
                        $ctr += 4;
                    @endphp
                @endif

                @if ($tempArName != $xArName)
                    <tr>
                        <td colspan='13' width=300 align='left'><u><b>{{ $xArName }}</b></u></td>
                    </tr>

                    @php
                        $ctr += 1;
                    @endphp
                @endif

                @if ($disctr > 0)
                    @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-page-cut', [
                        'header' => $header,
                    ])
                    <tr>
                        <td colspan='13' width=300 align='left'>
                            <b>CONTRACT YEAR: {{ $xcontYear }} | DEVELOPMENT COST:
                                {{ $xDevCost ? number_format($xDevCost, 2) : '-' }}</b>
                        </td>
                    </tr>
                    @php
                        $ctr = 0;
                    @endphp
                @endif

                @if (array_key_exists($xdisarr, $myarray))
                    @foreach ($myarray[$xdisarr] as $rowcontract)
                        @php
                            $ctr++;
                            $xAreaName = $rowcontract['AreaName'];
                            $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                            $xContDate = $rowcontract['ContDate'];
                            $xEpiBegBal = isset($rowcontract['EpiBegBal']) ? (float) $rowcontract['EpiBegBal'] : 0;
                            $xEpiCaBegBal = isset($rowcontract['EpiCaBegBal'])
                                ? (float) $rowcontract['EpiCaBegBal']
                                : 0;
                            $xEpiSJ = isset($rowcontract['EpiSJ']) ? (float) $rowcontract['EpiSJ'] : 0;
                            $xEpiCs = isset($rowcontract['EpiCs']) ? (float) $rowcontract['EpiCs'] : 0;
                            $xEpiFp = isset($rowcontract['EpiFp']) ? (float) $rowcontract['EpiFp'] : 0;
                            $xEpiDp = isset($rowcontract['EpiDp']) ? (float) $rowcontract['EpiDp'] : 0;
                            $xEpiInst = isset($rowcontract['EpiInst']) ? (float) $rowcontract['EpiInst'] : 0;
                            $xEpiAdj = isset($rowcontract['EpiAdj']) ? (float) $rowcontract['EpiAdj'] : 0;
                            $xEpiCaBalAmt = isset($rowcontract['EpiCaBalAmt'])
                                ? (float) $rowcontract['EpiCaBalAmt']
                                : 0;
                            $xEpiEndBal = isset($rowcontract['EpiEndBal']) ? (float) $rowcontract['EpiEndBal'] : 0;
                            $xContStatus = $rowcontract['ContStatus'];
                            $xDevCost = isset($rowcontract['DevCost']) ? (float) $rowcontract['DevCost'] : 0;

                            $sub_EpiBegBal += +$xEpiBegBal;
                            $sub_EpiCaBegBal += +$xEpiCaBegBal;
                            $sub_EpiSJ += +$xEpiSJ;
                            $sub_EpiCs += +$xEpiCs;
                            $sub_EpiFp += +$xEpiFp;
                            $sub_EpiDp += +$xEpiDp;
                            $sub_EpiInst += +$xEpiInst;
                            $sub_EpiAdj += +$xEpiAdj;
                            $sub_EpiCaBalAmt += +$xEpiCaBalAmt;
                            $sub_EpiEndBal += +$xEpiEndBal;

                            $t_EpiBegBal += +$xEpiBegBal;
                            $t_EpiCaBegBal += +$xEpiCaBegBal;
                            $t_EpiSJ += +$xEpiSJ;
                            $t_EpiCs += +$xEpiCs;
                            $t_EpiFp += +$xEpiFp;
                            $t_EpiDp += +$xEpiDp;
                            $t_EpiInst += +$xEpiInst;
                            $t_EpiAdj += +$xEpiAdj;
                            $t_EpiCaBalAmt += +$xEpiCaBalAmt;
                            $t_EpiEndBal += +$xEpiEndBal;

                            $g_EpiBegBal += +$xEpiBegBal;
                            $g_EpiCaBegBal += +$xEpiCaBegBal;
                            $g_EpiSJ += +$xEpiSJ;
                            $g_EpiCs += +$xEpiCs;
                            $g_EpiFp += +$xEpiFp;
                            $g_EpiDp += +$xEpiDp;
                            $g_EpiInst += +$xEpiInst;
                            $g_EpiAdj += +$xEpiAdj;
                            $g_EpiCaBalAmt += +$xEpiCaBalAmt;
                            $g_EpiEndBal += +$xEpiEndBal;
                        @endphp

                        <tr>
                            <td width='31mm' align='center'>{{ $xContNumber }}</td>
                            <td width='31mm' align='center'>{{ $xContDate }}</td>
                            <td width='21mm' align='right'>
                                {{ $xEpiBegBal ? ($xEpiBegBal ? number_format($xEpiBegBal, 2) : '-') : '-' }}</td>
                            <td width='21mm' align='right'>
                                {{ $xEpiCaBegBal ? number_format($xEpiCaBegBal, 2) : '-' }}
                            </td>
                            <td width='21mm' align='right'>{{ $xEpiSJ ? number_format($xEpiSJ, 2) : '-' }}</td>
                            <td width='21mm' align='right'>{{ $xEpiCs ? number_format($xEpiCs, 2) : '-' }}</td>
                            <td width='21mm' align='right'>{{ $xEpiFp ? number_format($xEpiFp, 2) : '-' }}</td>
                            <td width='21mm' align='right'>{{ $xEpiDp ? number_format($xEpiDp, 2) : '-' }}</td>
                            <td width='21mm' align='right'>{{ $xEpiInst ? number_format($xEpiInst, 2) : '-' }}</td>
                            <td width='21mm' align='right'>{{ $xEpiAdj ? number_format($xEpiAdj, 2) : '-' }}</td>
                            <td width='21mm' align='right'>
                                {{ $xEpiCaBalAmt ? number_format($xEpiCaBalAmt, 2) : '-' }}
                            </td>
                            <td width='21mm' align='right'>{{ $xEpiEndBal ? number_format($xEpiEndBal, 2) : '-' }}
                            </td>
                            <td width='31mm' align='left'>{{ $xContStatus }}</td>
                        </tr>

                        @if ($ctr > 24)
                            @include('Finance.Gardens.PrintingForms.CRM.components.epi-header-page-cut', [
                                'header' => $header,
                            ])

                            @php $ctr = 0 @endphp
                        @endif

                        @if ($ctr >= $disctr)
                            <tr>
                                <td colspan='2'></td>
                                <td colspan='10'>
                                    <hr />
                                </td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan='2'><b>SUB TOTAL</b></td>
                                <td align='right'>{{ $sub_EpiBegBal ? number_format($sub_EpiBegBal, 2) : '-' }}</td>
                                <td align='right'>{{ $sub_EpiCaBegBal ? number_format($sub_EpiCaBegBal, 2) : '-' }}
                                </td>
                                <td align='right'>{{ $sub_EpiSJ ? number_format($sub_EpiSJ, 2) : '-' }}</td>
                                <td align='right'>{{ $sub_EpiCs ? number_format($sub_EpiCs, 2) : '-' }}</td>
                                <td align='right'>{{ $sub_EpiFp ? number_format($sub_EpiFp, 2) : '-' }}</td>
                                <td align='right'>{{ $sub_EpiDp ? number_format($sub_EpiDp, 2) : '-' }}</td>
                                <td align='right'>{{ $sub_EpiInst ? number_format($sub_EpiInst, 2) : '-' }}</td>
                                <td align='right'>{{ $sub_EpiAdj ? number_format($sub_EpiAdj, 2) : '-' }}</td>
                                <td align='right'>{{ $sub_EpiCaBalAmt ? number_format($sub_EpiCaBalAmt, 2) : '-' }}
                                </td>
                                <td align='right'>{{ $sub_EpiEndBal ? number_format($sub_EpiEndBal, 2) : '-' }}</td>
                                <td align='left'>&nbsp;</td>
                            </tr>

                            @php
                                $sub_EpiBegBal = $sub_EpiCaBegBal = $sub_EpiSJ = $sub_EpiCs = $sub_EpiFp = $sub_EpiDp = $sub_EpiInst = $sub_EpiAdj = $sub_EpiCaBalAmt = $sub_EpiEndBal = 0;
                                $ctr += 2;
                            @endphp
                        @endif

                        @php
                            $tempcontYear = $xcontYear;
                        @endphp
                    @endforeach
                @endif

                @php
                    $totalCtr++;
                    $tempArName = $xArName;
                @endphp
            @endforeach

            <tr>
                <td colspan='2'></td>
                <td colspan='10'>
                    <hr />
                </td>
                <td></td>
            </tr>
            <tr>
                <td colspan='13'><b>{{ $tempArName }}</b></td>
            </tr>
            <tr>
                <td colspan='2'><b>GROUP AREA TOTAL</b></td>
                <td align='right'>{{ $t_EpiBegBal ? number_format($t_EpiBegBal, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiCaBegBal ? number_format($t_EpiCaBegBal, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiSJ ? number_format($t_EpiSJ, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiCs ? number_format($t_EpiCs, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiFp ? number_format($t_EpiFp, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiDp ? number_format($t_EpiDp, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiInst ? number_format($t_EpiInst, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiAdj ? number_format($t_EpiAdj, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiCaBalAmt ? number_format($t_EpiCaBalAmt, 2) : '-' }}</td>
                <td align='right'>{{ $t_EpiEndBal ? number_format($t_EpiEndBal, 2) : '-' }}</td>
                <td align='left'>&nbsp;</td>
            </tr>

            <tr>
                <td colspan='2'>&nbsp;</td>
                <td colspan="10">
                    <hr />
                </td>
                <td></td>
            </tr>
            <tr>
                <td colspan='2'><b>GRAND TOTAL</b></td>
                <td align='right'>{{ $g_EpiBegBal ? number_format($g_EpiBegBal, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiCaBegBal ? number_format($g_EpiCaBegBal, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiSJ ? number_format($g_EpiSJ, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiCs ? number_format($g_EpiCs, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiFp ? number_format($g_EpiFp, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiDp ? number_format($g_EpiDp, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiInst ? number_format($g_EpiInst, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiAdj ? number_format($g_EpiAdj, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiCaBalAmt ? number_format($g_EpiCaBalAmt, 2) : '-' }}</td>
                <td align='right'>{{ $g_EpiEndBal ? number_format($g_EpiEndBal, 2) : '-' }}</td>
                <td align='left'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='2'>&nbsp;</td>
                <td colspan="10">
                    <hr />
                </td>
                <td></td>
            </tr>
        </table>

        @include('Finance.components.page-footer', ['footer_details' => $footer_details])
    </page> --}}
</body>

</html>
