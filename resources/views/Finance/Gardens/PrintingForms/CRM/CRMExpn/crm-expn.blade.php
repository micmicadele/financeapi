<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }} </title>

<head>
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 5mm 20px 40px;
        }

        footer {
            position: fixed;
            bottom: -40px;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $footer_details])

    @php
        // initialize
        $page_count = 0;
        $row_count = 0;
        $ctr = 0;
        $totalCtr = 0;
        $tempArName = '';
        $t_BegBal = $t_CaBegBal = $t_ReBegBal = $t_TrBegBal = $t_UpBegBal = $t_DwBegBal = $t_SJ = $t_CrjCs = $t_CrjFp = $t_CrjDp = $t_CrjInst = $t_AdjEntry = $t_CaBalAmt = $t_EndBal = 0;
        $g_BegBal = $g_CaBegBal = $g_ReBegBal = $g_TrBegBal = $g_UpBegBal = $g_DwBegBal = $g_SJ = $g_CrjCs = $g_CrjFp = $g_CrjDp = $g_CrjInst = $g_AdjEntry = $g_CaBalAmt = $g_EndBal = 0;

        function formatNumber($num)
        {
            return $num ? number_format($num, 2) : '0.00';
        }
    @endphp
    <table class="w-full border-spacing-none text-xs">
        @foreach ($areaarray as $rowarea)
            @php
                $xdisarr = $rowarea['disarr'];
                $xarr = explode('^', $xdisarr);
                $xArName = $xarr[0];
                $xcontYear = $xarr[1];
                $xDevCost = $xarr[2];
                $disctr = count($myarray[$xdisarr]);
                $totalCtr++;

                $sub_BegBal = $sub_CaBegBal = $sub_ReBegBal = $sub_TrBegBal = $sub_UpBegBal = $sub_DwBegBal = $sub_SJ = $sub_CrjCs = $sub_CrjFp = $sub_CrjDp = $sub_CrjInst = $sub_AdjEntry = $sub_CaBalAmt = $sub_EndBal = 0;
            @endphp

            @if ($page_count == 0)
                @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                @php
                    $page_count++;
                @endphp
            @endif

            @if ($xArName != $tempArName && $ctr != 0)
                @php
                    $page_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                @endif
                <tr>
                    <td colspan='2'></td>
                    <td colspan='14'>
                        <hr />
                    </td>
                    <td></td>
                </tr>
                @php
                    $page_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                @endif
                <tr>
                    <td colspan='2'><b>{{ $xArName }} GROUP AREA TOTAL</b></td>
                    <td align='right'>{{ formatNumber($t_BegBal) }}</td>
                    <td align='right'>{{ formatNumber($t_CaBegBal) }}</td>
                    <td align='right'>{{ formatNumber($t_ReBegBal) }}</td>
                    <td align='right'>{{ formatNumber($t_TrBegBal) }}</td>
                    <td align='right'>{{ formatNumber($t_UpBegBal) }}</td>
                    <td align='right'>{{ formatNumber($t_DwBegBal) }}</td>
                    <td align='right'>{{ formatNumber($t_SJ) }}</td>
                    <td align='right'>{{ formatNumber($t_CrjCs) }}</td>
                    <td align='right'>{{ formatNumber($t_CrjFp) }}</td>
                    <td align='right'>{{ formatNumber($t_CrjDp) }}</td>
                    <td align='right'>{{ formatNumber($t_CrjInst) }}</td>
                    <td align='right'>{{ formatNumber($t_AdjEntry) }}</td>
                    <td align='right'>{{ formatNumber($t_CaBalAmt) }}</td>
                    <td align='right'>{{ formatNumber($t_EndBal) }}</td>
                    <td align='left'>&nbsp;</td>
                </tr>
                @php
                    $page_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                @endif
                <tr>
                    <td colspan='2'></td>
                    <td colspan='14'>
                        <hr />
                    </td>
                    <td></td>
                </tr>
                @php
                    $page_count++;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                @endif
                <tr>
                    <td colspan='17'></td>
                </tr>
                @php
                    $ctr = 0;
                    $t_BegBal = $t_CaBegBal = $t_ReBegBal = $t_TrBegBal = $t_UpBegBal = $t_DwBegBal = $t_SJ = $t_CrjCs = $t_CrjFp = $t_CrjDp = $t_CrjInst = $t_AdjEntry = $t_CaBalAmt = $t_EndBal = 0;
                @endphp
            @endif

            @if ($xArName != $tempArName)
                @php
                    $row_count++;
                    $tempArName = $xArName;
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                @endif
                <tr>
                    <td colspan='17'><b>{{ $tempArName }}</b></td>
                </tr>
            @endif
            @php
                $row_count++;
            @endphp
            @if ($row_count >= 42)
                @php
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                @endphp
                @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
            @endif
            <tr>
                <td colspan='17' width=300 align='left'>
                    <b>CONTRACT YEAR: {{ $xcontYear }} | DEVELOPMENT COST:
                        {{ $xDevCost ? number_format($xDevCost, 2) : '' }}</b>
                </td>
            </tr>

            @foreach ($myarray[$xdisarr] as $rowcontract)
                @php
                    $ctr++;
                    $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                    $xContDate = $rowcontract['ContDate'];
                    $xBegBal = $rowcontract['BegBal'] ? $rowcontract['BegBal'] : 0;
                    $xCaBegBal = $rowcontract['CaBegBal'] ? $rowcontract['CaBegBal'] : 0;
                    $xReBegBal = $rowcontract['ReBegBal'] ? $rowcontract['ReBegBal'] : 0;
                    $xTrBegBal = $rowcontract['TrBegBal'] ? $rowcontract['TrBegBal'] : 0;
                    $xUpBegBal = $rowcontract['UpBegBal'] ? $rowcontract['UpBegBal'] : 0;
                    $xDwBegBal = $rowcontract['DwBegBal'] ? $rowcontract['DwBegBal'] : 0;
                    $xSJ = $rowcontract['SJ'] ? $rowcontract['SJ'] : 0;
                    $xCrjCs = $rowcontract['CrjCs'] ? $rowcontract['CrjCs'] : 0;
                    $xCrjFp = $rowcontract['CrjFp'] ? $rowcontract['CrjFp'] : 0;
                    $xCrjDp = $rowcontract['CrjDp'] ? $rowcontract['CrjDp'] : 0;
                    $xCrjInst = $rowcontract['CrjInst'] ? $rowcontract['CrjInst'] : 0;
                    $xAdjEntry = $rowcontract['AdjEntry'] ? $rowcontract['AdjEntry'] : 0;
                    $xCaBalAmt = $rowcontract['CaBalAmt'] ? $rowcontract['CaBalAmt'] : 0;
                    $xEndBal = $rowcontract['EndBal'] ? $rowcontract['EndBal'] : 0;
                    $xContStatus = $rowcontract['ContStatus'];

                    $sub_BegBal += $xBegBal;
                    $sub_CaBegBal += $xCaBegBal;
                    $sub_ReBegBal += $xReBegBal;
                    $sub_TrBegBal += $xTrBegBal;
                    $sub_UpBegBal += $xUpBegBal;
                    $sub_DwBegBal += $xDwBegBal;
                    $sub_SJ += $xSJ;
                    $sub_CrjCs += $xCrjCs;
                    $sub_CrjFp += $xCrjFp;
                    $sub_CrjDp += $xCrjDp;
                    $sub_CrjInst += $xCrjInst;
                    $sub_AdjEntry += $xAdjEntry;
                    $sub_CaBalAmt += $xCaBalAmt;
                    $sub_EndBal += $xEndBal;

                    $t_BegBal += $xBegBal;
                    $t_CaBegBal += $xCaBegBal;
                    $t_ReBegBal += $xReBegBal;
                    $t_TrBegBal += $xTrBegBal;
                    $t_UpBegBal += $xUpBegBal;
                    $t_DwBegBal += $xDwBegBal;
                    $t_SJ += $xSJ;
                    $t_CrjCs += $xCrjCs;
                    $t_CrjFp += $xCrjFp;
                    $t_CrjDp += $xCrjDp;
                    $t_CrjInst += $xCrjInst;
                    $t_AdjEntry += $xAdjEntry;
                    $t_CaBalAmt += $xCaBalAmt;
                    $t_EndBal += $xEndBal;

                    $g_BegBal += $xBegBal;
                    $g_CaBegBal += $xCaBegBal;
                    $g_ReBegBal += $xReBegBal;
                    $g_TrBegBal += $xTrBegBal;
                    $g_UpBegBal += $xUpBegBal;
                    $g_DwBegBal += $xDwBegBal;
                    $g_SJ += $xSJ;
                    $g_CrjCs += $xCrjCs;
                    $g_CrjFp += $xCrjFp;
                    $g_CrjDp += $xCrjDp;
                    $g_CrjInst += $xCrjInst;
                    $g_AdjEntry += $xAdjEntry;
                    $g_CaBalAmt += $xCaBalAmt;
                    $g_EndBal += $xEndBal;
                    $row_count++;
                    $str_length = strlen($xContStatus);
                @endphp
                @if ($row_count >= 42)
                    @php
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    @endphp
                    @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                @endif

                @if ($str_length >= 16)
                    @php
                        $row_count += intval($str_length / 16) + 1;
                    @endphp

                    @if ($row_count >= 42)
                        @php
                            echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        @endphp
                        @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
                    @endif
                @endif

                <tr>
                    <td class="align-top" align='center'>{{ $xContNumber }}</td>
                    <td class="align-top" align='center'>{{ $xContDate }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xBegBal) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xCaBegBal) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xReBegBal) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xTrBegBal) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xUpBegBal) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xDwBegBal) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xSJ) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xCrjCs) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xCrjFp) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xCrjDp) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xCrjInst) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xAdjEntry) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xCaBalAmt) }}</td>
                    <td class="align-top" align='right'>{{ formatNumber($xEndBal) }}</td>
                    <td class="align-top" align='left'>{{ $xContStatus }}</td>
                </tr>
            @endforeach

            @if ($row_count >= 42)
                @php
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                @endphp
                @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
            @endif
            <tr>
                <td colspan='2'></td>
                <td colspan='14'>
                    <hr />
                </td>
                <td></td>
            </tr>
            @if ($row_count >= 42)
                @php
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                @endphp
                @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
            @endif
            <tr>
                <td colspan='2'><b>SUB TOTAL</b></td>
                <td align='right'>{{ formatNumber($sub_BegBal) }}</td>
                <td align='right'>{{ formatNumber($sub_CaBegBal) }}</td>
                <td align='right'>{{ formatNumber($sub_ReBegBal) }}</td>
                <td align='right'>{{ formatNumber($sub_TrBegBal) }}</td>
                <td align='right'>{{ formatNumber($sub_UpBegBal) }}</td>
                <td align='right'>{{ formatNumber($sub_DwBegBal) }}</td>
                <td align='right'>{{ formatNumber($sub_SJ) }}</td>
                <td align='right'>{{ formatNumber($sub_CrjCs) }}</td>
                <td align='right'>{{ formatNumber($sub_CrjFp) }}</td>
                <td align='right'>{{ formatNumber($sub_CrjDp) }}</td>
                <td align='right'>{{ formatNumber($sub_CrjInst) }}</td>
                <td align='right'>{{ formatNumber($sub_AdjEntry) }}</td>
                <td align='right'>{{ formatNumber($sub_CaBalAmt) }}</td>
                <td align='right'>{{ formatNumber($sub_EndBal) }}</td>
                <td align='left'>&nbsp;</td>
            </tr>
            @if ($row_count >= 42)
                @php
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                @endphp
                @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
            @endif
            <tr>
                <td colspan='2'></td>
                <td colspan='14'>
                    <hr />
                </td>
                <td></td>
            </tr>
            @php
                $row_count++;
            @endphp
            @if ($row_count >= 42)
                @php
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                @endphp
                @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
            @endif
            <tr>
                <td colspan='17'></td>
            </tr>
        @endforeach

        @php
            $row_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
        @endif
        <tr>
            <td colspan='2'>&nbsp;</td>
            <td colspan="14">
                <hr />
            </td>
            <td></td>
        </tr>
        @php
            $row_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
        @endif

        <tr>
            <td colspan='2'><b>{{ $xArName }} GROUP AREA TOTAL</b></td>
            <td align='right'>{{ formatNumber($t_BegBal) }}</td>
            <td align='right'>{{ formatNumber($t_CaBegBal) }}</td>
            <td align='right'>{{ formatNumber($t_ReBegBal) }}</td>
            <td align='right'>{{ formatNumber($t_TrBegBal) }}</td>
            <td align='right'>{{ formatNumber($t_UpBegBal) }}</td>
            <td align='right'>{{ formatNumber($t_DwBegBal) }}</td>
            <td align='right'>{{ formatNumber($t_SJ) }}</td>
            <td align='right'>{{ formatNumber($t_CrjCs) }}</td>
            <td align='right'>{{ formatNumber($t_CrjFp) }}</td>
            <td align='right'>{{ formatNumber($t_CrjDp) }}</td>
            <td align='right'>{{ formatNumber($t_CrjInst) }}</td>
            <td align='right'>{{ formatNumber($t_AdjEntry) }}</td>
            <td align='right'>{{ formatNumber($t_CaBalAmt) }}</td>
            <td align='right'>{{ formatNumber($t_EndBal) }}</td>
            <td align='left'>&nbsp;</td>
        </tr>
        @php
            $page_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
        @endif
        <tr>
            <td colspan='2'></td>
            <td colspan='14'>
                <hr />
            </td>
            <td></td>
        </tr>
        @php
            $page_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
        @endif
        <tr>
            <td><b>GRAND TOTAL</b></td>
            <td><b></b></td>
            <td align='right'>{{ formatNumber($g_BegBal) }}</td>
            <td align='right'>{{ formatNumber($g_CaBegBal) }}</td>
            <td align='right'>{{ formatNumber($g_ReBegBal) }}</td>
            <td align='right'>{{ formatNumber($g_TrBegBal) }}</td>
            <td align='right'>{{ formatNumber($g_UpBegBal) }}</td>
            <td align='right'>{{ formatNumber($g_DwBegBal) }}</td>
            <td align='right'>{{ formatNumber($g_SJ) }}</td>
            <td align='right'>{{ formatNumber($g_CrjCs) }}</td>
            <td align='right'>{{ formatNumber($g_CrjFp) }}</td>
            <td align='right'>{{ formatNumber($g_CrjDp) }}</td>
            <td align='right'>{{ formatNumber($g_CrjInst) }}</td>
            <td align='right'>{{ formatNumber($g_AdjEntry) }}</td>
            <td align='right'>{{ formatNumber($g_CaBalAmt) }}</td>
            <td align='right'>{{ formatNumber($g_EndBal) }}</td>
            <td align='left'>&nbsp;</td>
        </tr>
        @php
            $page_count++;
        @endphp
        @if ($row_count >= 42)
            @php
                echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            @endphp
            @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main')
        @endif
        <tr>
            <td colspan='2'></td>
            <td colspan='14'>
                <hr />
            </td>
            <td></td>
        </tr>
    </table>
</body>

</html>
