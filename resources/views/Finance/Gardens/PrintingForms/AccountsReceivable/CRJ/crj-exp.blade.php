<?php
date_default_timezone_set('asia/hong_kong');
$total_qty = 0;
$total_col1 = 0;
$total_col2 = 0;
$total_col3 = 0;
$total_col4 = 0;
$total_col5 = 0;
$cntr = 0;
$lines = 0;

$exp = $data['EXPANSION'][0]['BODY'];
$exp_header = $data['EXPANSION'][0]['HEAD'];
$book_entries = $data['EXPANSION'][0]['BOOK_ENTRIES']['BODY'];
$total_principal = 0;
$total_interest = 0;
$total_debit = 0;
$total_credit = 0;
$total_evat = 0;

$discntr = count($exp);

// foreach ($exp as $e) {
//     $discntr += count($e->acctcode);
// }

function my_number_format($num)
{
    if ($num == 0) {
        return '-';
    } else {
        return number_format($num, 2);
    }
}
?>
<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CASH RECEIPT JOURNAL</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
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
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <header>
        <div
            style='position:absolute; width:15mm; height:9mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
        </div>
        <div
            style='text-align:left;position:absolute; width:250mm; height:9mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>
            &nbsp;&nbsp;&nbsp;<b>CASH RECEIPT JOURNAL</b></div>
        <div style='position:absolute; width:100mm; height:12mm; left:2mm; top:8mm;'>
            <img src="eg_logo.png" width=250 height=70 />
        </div>
        </div>
        <br />
        <div style='position:absolute; text-align:left; width:80mm; right:0mm; top:11mm; font-size:10px;'>
            <b>{{ strtoupper($header->branch_location) }}</b>
        </div>
        <div style='position:absolute; text-align:left; width:80mm; right:0mm; top:15mm; font-size:8px;'>
            {{ strtoupper($header->branch_address) }}
        </div>
        <div style='position:absolute; top:20mm; font-size:11px; right:0mm; text-align:left; width:80mm;'>
            For the period <?php echo $header->date_from; ?> to <?php echo $header->date_to; ?>
        </div>


    </header>

    <footer>
        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
            <tr>
                <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: FINANCE_V2 /
                        <?php
                        echo date('j-F Y h:i a'); ?></b></td>
                <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                </td>
            </tr>
            </tr>
        </table>
    </footer>

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        {{-- subheader --}}
        <div style='position:absolute; top:12mm; font-size:11px; left:0mm; text-align:left; width:120mm;'>
            AREA: <?php echo $exp_header['area_name']; ?> [EXPANSION]
        </div>

        <div style='position:absolute; top:12mm; font-size:11px; right:0mm; text-align:right; width:80mm;'>
            <b>OR SOURCE: <?php echo $exp_header['source_name']; ?></b>
        </div>
        {{-- subheader --}}

        <table cellspacing='0' cellpadding='0' border='1'
            style='font-size:11px; border-style: solid; border-width: thin; border-color: black; top:18mm; position: relative; width:100%; height:8mm;'>
            <tr>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    OR Date
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    OR No.
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Contract No.
                </th>
                <th width='40mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Payee
                </th>
                <th width='25mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Pay For
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Principal
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Interest
                </th>
                <th width='25mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Acct Code
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Debit
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Credit
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    EVAT
                </th>
            </tr>


        </table>
        {{-- </div> --}}

        <table cellspacing='0' cellpadding='0.75'
            style='font-size:11px;  top:15mm; left:0mm; position:relative; width:100%; height:8mm; '>
            @for ($i = 0; $i < count($exp); $i++)
                @php
                    $value = $exp[$i];
                    $ordate = $value->ordate;
                    $ornum = $value->ornum;
                    $contnumprint = $value->contnumprint;
                    $payee = $value->payee;
                    $paytype = $value->paytype;
                    $principal = $value->principal;
                    $interest = $value->interest;
                    $acctcode = $value->acctcode;
                    $debit = $value->debit;
                    $credit = $value->credit;
                    $evat = $value->myevat;

                    $total_principal += array_sum($principal);
                    $total_interest += array_sum($interest);
                    $total_debit += array_sum($debit);
                    $total_credit += array_sum($credit);
                    $total_evat += $evat;

                    $lines += count($acctcode);
                    $cntr += 1;

                    // Obtain next account code for comparing before break page
                    $nextac = $i < count($exp) - 1 ? $exp[$i + 1]->acctcode : [];
                @endphp
                @if ($cntr % 2 == 1)
                    <tr style='background-color:#EAEDED;'>
                    @else
                    <tr style='background-color:#F8F9F9;'>
                @endif
                <td width='20mm' align="center" style="vertical-align: top;">
                    {{ $ordate }}
                </td>
                <td width='20mm' align="center" style="vertical-align: top;">
                    {{ $ornum }}
                </td>
                <td width='20mm' align="center" style="vertical-align: top;">
                    {{ $contnumprint }}
                </td>
                <td width='40mm' align="left" style="vertical-align: top;">
                    {{ $payee }}
                </td>
                <td width='25mm' align="center" style="vertical-align: top;">
                    @foreach ($paytype as $ac)
                        {{ $ac }} </br>
                    @endforeach
                </td>
                <td width='20mm' align="right" style="vertical-align: top;">
                    @foreach ($principal as $ac)
                        {{ my_number_format($ac, 2) }} </br>
                    @endforeach
                </td>
                <td width='20mm' align="right" style="vertical-align: top;">
                    @foreach ($interest as $ac)
                        {{ my_number_format($ac, 2) }} </br>
                    @endforeach
                </td>
                <td width='25mm' align="left" style="vertical-align: top;">
                    @foreach ($acctcode as $ac)
                        {{ trim($ac) }} </br>
                    @endforeach
                </td>
                <td width='20mm' align="right" style="vertical-align: top;">
                    @foreach ($debit as $ac)
                        {{ my_number_format($ac) }} </br>
                    @endforeach
                </td>
                <td width='20mm' align="right" style="vertical-align: top;">
                    @foreach ($credit as $ac)
                        {{ my_number_format($ac) }} </br>
                    @endforeach
                </td>
                <td width='20mm' align="right" style="vertical-align: top;">
                    {{ my_number_format($evat) }}
                </td>
                </tr>

                @if ($i >= $discntr - 1)
                    <tr>
                        <td width='140mm' colspan="11">
                            <hr
                                style=" position: relative;
                border: none;
                height: 3px;
                background: black;" />
                        </td>
                    </tr>
                    <tr style="page-break-after: never;">
                        <td width='125mm' colspan="5" align="right"><b>TOTAL:</b></td>
                        <td width='20mm' align="right"><b>@php echo $total_principal > 0 ? number_format($total_principal, 2) : '-' @endphp</b></td>
                        <td width='20mm' align="right"><b>@php echo $total_interest > 0 ? number_format($total_interest, 2) : '-' @endphp</b></td>
                        <td width='25mm' align="right"></td>
                        <td width='20mm' align="right"><b>@php echo $total_debit > 0 ? number_format($total_debit, 2) : '-' @endphp</b></td>
                        <td width='20mm' align="right"><b>@php echo $total_credit > 0 ? number_format($total_credit, 2) : '-' @endphp</b></td>
                        <td width='20mm' align="right"><b>@php echo $total_evat > 0 ? number_format($total_evat, 2) : '-' @endphp</b></td>
                    </tr>
                @endif

                {{-- ! fix this fix pagination cut --}}
                @if ($lines + count($nextac) >= 35)
                    @php
                        $lines = 0;
                    @endphp
        </table>

        <div style="page-break-after: always; "></div>

        {{-- subheader --}}
        <div style='position:absolute; top:12mm; font-size:11px; left:0mm; text-align:left; width:120mm;'>
            AREA: <?php echo $exp_header['area_name']; ?> [EXPANSION]
        </div>

        <div style='position:absolute; top:12mm; font-size:11px; right:0mm; text-align:right; width:80mm;'>
            <b>OR SOURCE: <?php echo $exp_header['source_name']; ?></b>
        </div>
        {{-- subheader --}}

        <table cellspacing='0' cellpadding='0' border='1'
            style='font-size:11px; border-style: solid; border-width: thin; border-color: black; top:18mm; position: relative; width:100%; height:8mm;'>
            <tr>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    OR Date
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    OR No.
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Contract No.
                </th>
                <th width='40mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Payee
                </th>
                <th width='25mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Pay For
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Principal
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Interest
                </th>
                <th width='25mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Acct Code
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Debit
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    Credit
                </th>
                <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
                    EVAT
                </th>
            </tr>


        </table>
        {{-- </div> --}}

        <table cellspacing='0' cellpadding='0.75'
            style='font-size:11px;  top:15mm; left:0mm; position:relative; width:100%; height:8mm; '>
            @endif
            @endfor
        </table>
        <div style="page-break-after: always; "></div>

        {{-- BOOK ENTRIES --}}
        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-exp-books')
        <div style="page-break-after: always; "></div>

        {{-- GROSS PROFIT COMPUTATION - LOT --}}
        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-exp-gpc')
        <div style="page-break-after: always; "></div>

        {{-- JV --}}
        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-exp-jv')
    </page>
</body>

</html>
