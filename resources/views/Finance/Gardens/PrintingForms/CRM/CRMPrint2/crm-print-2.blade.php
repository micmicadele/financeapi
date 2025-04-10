<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title> CRM PLAN</title>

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
    @include('Finance.components.page-footer', ['footer_remarks' => ''])

    @php
        // initialize
        $page_count = 0;
        $row_count = 0;
        $tempArName = '';
        $tempcontYear = '';
        $totalCtr = 0;

        $t_TrivBegBal = $t_TrivCaBegBal = $t_TrivSJ = $t_TrivCs = $t_TrivFp = $t_TrivDp = $t_TrivInst = $t_TrivAdj = $t_TrivCaBalAmt = $t_TrivEndBal = 0;
        $g_TrivBegBal = $g_TrivCaBegBal = $g_TrivSJ = $g_TrivCs = $g_TrivFp = $g_TrivDp = $g_TrivInst = $g_TrivAdj = $g_TrivCaBalAmt = $g_TrivEndBal = 0;
    @endphp

    <table class="w-full border-spacing-none text-xs">
        @foreach ($areaarray as $rowarea)
            @php
                $ctr = 0;
                $xdisarr = $rowarea['disarr'];
                $xarr = explode('^', $xdisarr);
                $xArName = $xarr[0];
                $xcontYear = $xarr[1];
                $xDevCost = $xarr[2];
                $disctr = !empty($myarray[$xdisarr]) ? count($myarray[$xdisarr]) : 0;

                $sub_TrivBegBal = $sub_TrivCaBegBal = $sub_TrivSJ = $sub_TrivCs = $sub_TrivFp = $sub_TrivDp = $sub_TrivInst = $sub_TrivAdj = $sub_TrivCaBalAmt = $sub_TrivEndBal = 0;
                $row_count++;
            @endphp

            @if ($row_count == 0 || $page_count == 0)
                @include('Finance.Gardens.PrintingForms.CRM.components.crm2-header-main')
                @php
                    $page_count++;
                @endphp
            @endif

            @if ($tempArName != $xArName && $totalCtr > 0)
                <tr>
                    <td colspan='2'></td>
                    <td colspan='10'>
                        <hr />
                    </td>
                    <td>&nbsp;</td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan='13'><b>{{ $tempArName }}</b></td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan='2' width='24%'><b>GROUP AREA TOTAL</b></td>
                    <td width='6%' align='right'>{{ $t_TrivBegBal ? number_format($t_TrivBegBal, 2) : '0.00' }}
                    </td>
                    <td width='6%' align='right'>
                        {{ $t_TrivCaBegBal ? number_format($t_TrivCaBegBal, 2) : '0.00' }}</td>
                    <td width='6%' align='right'>{{ $t_TrivSJ ? number_format($t_TrivSJ, 2) : '0.00' }}</td>
                    <td width='6%' align='right'>{{ $t_TrivCs ? number_format($t_TrivCs, 2) : '0.00' }}</td>
                    <td width='6%' align='right'>{{ $t_TrivFp ? number_format($t_TrivFp, 2) : '0.00' }}</td>
                    <td width='6%' align='right'>{{ $t_TrivDp ? number_format($t_TrivDp, 2) : '0.00' }}</td>
                    <td width='6%' align='right'>{{ $t_TrivInst ? number_format($t_TrivInst, 2) : '0.00' }}</td>
                    <td width='7%'' align='right'>{{ $t_TrivAdj ? number_format($t_TrivAdj, 2) : '0.00' }}</td>
                    <td width='7%'' align='right'>
                        {{ $t_TrivCaBalAmt ? number_format($t_TrivCaBalAmt, 2) : '0.00' }}</td>
                    <td width='7%'' align='right'>{{ $t_TrivEndBal ? number_format($t_TrivEndBal, 2) : '0.00' }}
                    </td>
                    <td width='13%' align='left'>&nbsp;</td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan='2'></td>
                    <td colspan='10'>
                        <hr />
                    </td>
                    <td>&nbsp;</td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan='13'>&nbsp;</td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan='13'>&nbsp;</td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                    $t_TrivBegBal = $t_TrivCaBegBal = $t_TrivSJ = $t_TrivCs = $t_TrivFp = $t_TrivDp = $t_TrivInst = $t_TrivAdj = $t_TrivCaBalAmt = $t_TrivEndBal = 0;
                @endphp
            @endif


            @if ($tempArName != $xArName)
                <tr>
                    <td colspan='13' align='left'><u><b>{{ $xArName }}</b></u></td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
            @endif

            @if ($disctr > 0)
                <tr>
                    <td colspan='13' align='left'>
                        <b>CONTRACT YEAR: {{ $xcontYear }} | DEVELOPMENT COST:
                            {{ $xDevCost ? number_format($xDevCost, 2) : '-' }}</b>
                    </td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 56) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
            @endif

            @if (!empty($myarray[$xdisarr]))
                @foreach ($myarray[$xdisarr] as $rowcontract)
                    @php
                        $ctr++;
                        $xAreaName = $rowcontract['AreaName'];
                        $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                        $xContDate = $rowcontract['ContDate'] ?? 0;
                        $xTrivBegBal = floatval($rowcontract['TrivBegBal']) ?? 0;
                        $xTrivCaBegBal = floatval($rowcontract['TrivCaBegBal']) ?? 0;
                        $xTrivSJ = floatval($rowcontract['TrivSJ']) ?? 0;
                        $xTrivCs = floatval($rowcontract['TrivCs']) ?? 0;
                        $xTrivFp = floatval($rowcontract['TrivFp']) ?? 0;
                        $xTrivDp = floatval($rowcontract['TrivDp']) ?? 0;
                        $xTrivInst = floatval($rowcontract['TrivInst']) ?? 0;
                        $xTrivAdj = floatval($rowcontract['TrivAdj']) ?? 0;
                        $xTrivCaBalAmt = floatval($rowcontract['TrivCaBalAmt']) ?? 0;
                        $xTrivEndBal = floatval($rowcontract['TrivEndBal']) ?? 0;
                        $xContStatus = $rowcontract['ContStatus'] ?? '';
                        $xDevCost = floatval($rowcontract['DevCost']) ?? 0;

                        $sub_TrivBegBal += $xTrivBegBal;
                        $sub_TrivCaBegBal += $xTrivCaBegBal;
                        $sub_TrivSJ += $xTrivSJ;
                        $sub_TrivCs += $xTrivCs;
                        $sub_TrivFp += $xTrivFp;
                        $sub_TrivDp += $xTrivDp;
                        $sub_TrivInst += $xTrivInst;
                        $sub_TrivAdj += $xTrivAdj;
                        $sub_TrivCaBalAmt += $xTrivCaBalAmt;
                        $sub_TrivEndBal += $xTrivEndBal;

                        $t_TrivBegBal += $xTrivBegBal;
                        $t_TrivCaBegBal += $xTrivCaBegBal;
                        $t_TrivSJ += $xTrivSJ;
                        $t_TrivCs += $xTrivCs;
                        $t_TrivFp += $xTrivFp;
                        $t_TrivDp += $xTrivDp;
                        $t_TrivInst += $xTrivInst;
                        $t_TrivAdj += $xTrivAdj;
                        $t_TrivCaBalAmt += $xTrivCaBalAmt;
                        $t_TrivEndBal += $xTrivEndBal;

                        $g_TrivBegBal += $xTrivBegBal;
                        $g_TrivCaBegBal += $xTrivCaBegBal;
                        $g_TrivSJ += $xTrivSJ;
                        $g_TrivCs += $xTrivCs;
                        $g_TrivFp += $xTrivFp;
                        $g_TrivDp += $xTrivDp;
                        $g_TrivInst += $xTrivInst;
                        $g_TrivAdj += $xTrivAdj;
                        $g_TrivCaBalAmt += $xTrivCaBalAmt;
                        $g_TrivEndBal += $xTrivEndBal;
                    @endphp

                    @if ($row_count == 0)
                        @include('Finance.Gardens.PrintingForms.CRM.components.crm2-header-main')
                        @php
                            $page_count++;
                        @endphp
                    @endif

                    <tr>
                        <td width='12%' align='center'>{{ $xContNumber }}</td>
                        <td width='12%' align='center'>{{ $xContDate }}</td>
                        <td width='6%' align='right'>{{ $xTrivBegBal ? number_format($xTrivBegBal, 2) : '' }}
                        </td>
                        <td width='6%' align='right'>
                            {{ $xTrivCaBegBal ? number_format($xTrivCaBegBal, 2) : '' }}
                        </td>
                        <td width='6%' align='right'>{{ $xTrivSJ ? number_format($xTrivSJ, 2) : '' }}</td>
                        <td width='6%' align='right'>{{ $xTrivCs ? number_format($xTrivCs, 2) : '' }}</td>
                        <td width='6%' align='right'>{{ $xTrivFp ? number_format($xTrivFp, 2) : '' }}</td>
                        <td width='6%' align='right'>{{ $xTrivDp ? number_format($xTrivDp, 2) : '' }}</td>
                        <td width='6%' align='right'>{{ $xTrivInst ? number_format($xTrivInst, 2) : '' }}
                        </td>
                        <td width='7%' align='right'>{{ $xTrivAdj ? number_format($xTrivAdj, 2) : '' }}</td>
                        <td width='7%' align='right'>
                            {{ $xTrivCaBalAmt ? number_format($xTrivCaBalAmt, 2) : '' }}
                        </td>
                        <td width='7%' align='right'>{{ $xTrivEndBal ? number_format($xTrivEndBal, 2) : '' }}
                        </td>
                        <td width='13%' align='left'>{{ $xContStatus }}</td>
                    </tr>
                    @php
                        $row_count++;
                        if ($row_count >= 56) {
                            echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        }
                    @endphp

                    @if ($disctr <= $ctr)
                        <tr>
                            <td colspan='2'></td>
                            <td colspan='10'>
                                <hr />
                            </td>
                            <td>&nbsp;</td>
                        </tr>
                        @php
                            $row_count++;
                            if ($row_count >= 56) {
                                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                                $row_count = 0;
                            }
                        @endphp
                        <tr>
                            <td colspan='2'><b>SUB TOTAL</b></td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivBegBal ? number_format($sub_TrivBegBal, 2) : '0.00' }}</td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivCaBegBal ? number_format($sub_TrivCaBegBal, 2) : '0.00' }}
                            </td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivSJ ? number_format($sub_TrivSJ, 2) : '0.00' }}</td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivCs ? number_format($sub_TrivCs, 2) : '0.00' }}</td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivFp ? number_format($sub_TrivFp, 2) : '0.00' }}</td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivDp ? number_format($sub_TrivDp, 2) : '0.00' }}</td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivInst ? number_format($sub_TrivInst, 2) : '0.00' }}</td>
                            <td width="6%" align='right'>
                                {{ $sub_TrivAdj ? number_format($sub_TrivAdj, 2) : '0.00' }}</td>
                            <td width="7%" align='right'>
                                {{ $sub_TrivCaBalAmt ? number_format($sub_TrivCaBalAmt, 2) : '0.00' }}
                            </td>
                            <td width="7%" align='right'>
                                {{ $sub_TrivEndBal ? number_format($sub_TrivEndBal, 2) : '0.00' }}</td>
                            <td width="7%" align='left'>&nbsp;</td>
                        </tr>
                        @php
                            $row_count++;
                            if ($row_count >= 56) {
                                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                                $row_count = 0;
                            }
                        @endphp
                        <tr>
                            <td colspan='13'>&nbsp;</td>
                        </tr>
                        @php
                            $row_count++;
                            if ($row_count >= 56) {
                                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                                $row_count = 0;
                            }
                        @endphp
                        <tr>
                            <td colspan='13'>&nbsp;</td>
                        </tr>
                        @php
                            $row_count++;
                            if ($row_count >= 56) {
                                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                                $row_count = 0;
                            }
                            $sub_TrivBegBal = $sub_TrivCaBegBal = $sub_TrivSJ = $sub_TrivCs = $sub_TrivFp = $sub_TrivDp = $sub_TrivInst = $sub_TrivAdj = $sub_TrivCaBalAmt = $sub_TrivEndBal = 0;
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
            <td>&nbsp;</td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 56) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan='13'><b>{{ $tempArName }}</b></td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 56) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan='2'><b>GROUP AREA TOTAL</b></td>
            <td width="6%" align='right'>{{ $t_TrivBegBal ? number_format($t_TrivBegBal, 2) : '0' }}</td>
            <td width="6%" align='right'>{{ $t_TrivCaBegBal ? number_format($t_TrivCaBegBal, 2) : '0' }}</td>
            <td width="6%" align='right'>{{ $t_TrivSJ ? number_format($t_TrivSJ, 2) : '0' }}</td>
            <td width="6%" align='right'>{{ $t_TrivCs ? number_format($t_TrivCs, 2) : '0' }}</td>
            <td width="6%" align='right'>{{ $t_TrivFp ? number_format($t_TrivFp, 2) : '0' }}</td>
            <td width="6%" align='right'>{{ $t_TrivDp ? number_format($t_TrivDp, 2) : '0' }}</td>
            <td width="6%" align='right'>{{ $t_TrivInst ? number_format($t_TrivInst, 2) : '0' }}</td>
            <td width="7%" align='right'>{{ $t_TrivAdj ? number_format($t_TrivAdj, 2) : '0' }}</td>
            <td width="7%" align='right'>{{ $t_TrivCaBalAmt ? number_format($t_TrivCaBalAmt, 2) : '0' }}
            </td>
            <td width="7%" align='right'>{{ $t_TrivEndBal ? number_format($t_TrivEndBal, 2) : '0' }}</td>
            <td width="13%" align='left'>&nbsp;</td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 56) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan='2'></td>
            <td colspan='10'>
                <hr />
            </td>
            <td>&nbsp;</td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 56) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan='13'>&nbsp;</td>
        </tr>
        <tr>
            <td colspan='13'>&nbsp;</td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 56) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp

        {{-- GRAND TOTAL --}}
        <tr>
            <td colspan='2'><b>GRAND TOTAL</b></td>
            <td width="6%" align='right'>{{ $g_TrivBegBal ? number_format($g_TrivBegBal, 2) : '0.00' }}</td>
            <td width="6%" align='right'>{{ $g_TrivCaBegBal ? number_format($g_TrivCaBegBal, 2) : '0.00' }}
            </td>
            <td width="6%" align='right'>{{ $g_TrivSJ ? number_format($g_TrivSJ, 2) : '0.00' }}</td>
            <td width="6%" align='right'>{{ $g_TrivCs ? number_format($g_TrivCs, 2) : '0.00' }}</td>
            <td width="6%" align='right'>{{ $g_TrivFp ? number_format($g_TrivFp, 2) : '0.00' }}</td>
            <td width="6%" align='right'>{{ $g_TrivDp ? number_format($g_TrivDp, 2) : '0.00' }}</td>
            <td width="6%" align='right'>{{ $g_TrivInst ? number_format($g_TrivInst, 2) : '0.00' }}</td>
            <td width="7%" align='right'>{{ $g_TrivAdj ? number_format($g_TrivAdj, 2) : '0.00' }}</td>
            <td width="7%" align='right'>{{ $g_TrivCaBalAmt ? number_format($g_TrivCaBalAmt, 2) : '0.00' }}
            </td>
            <td width="7%" align='right'>{{ $g_TrivEndBal ? number_format($g_TrivEndBal, 2) : '0.00' }}</td>
            <td width="13%" align='left'>&nbsp;</td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 56) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan="2"></td>
            <td colspan="10">
                <hr>
            </td>
            <td>&nbsp;</td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 56) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
    </table>
</body>

</html>
