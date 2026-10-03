<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Subsidiary Ledger</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px 10px 10px;
            /* top right bottom left */
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        hr.linebr {
            border-top: 2px dotted black;
        }

        .ledger-header {
            position: relative;
            width: 100%;
            height: 25mm;
            font-family: Arial, sans-serif;
            color: #111;
        }

        .ledger-mark {
            position: absolute;
            left: 5.5mm;
            top: 11mm;
            width: 3mm;
            height: 6mm;
            background: #7e7e7e;
        }

        .ledger-logo {
            position: absolute;
            left: 9mm;
            top: 5mm;
            width: 15mm;
            height: 15mm;
        }

        .ledger-company {
            position: absolute;
            left: 26mm;
            top: 5mm;
            font-size: 22px;
            line-height: 6mm;
            font-weight: bold;
            white-space: nowrap;
        }

        .ledger-bar {
            position: absolute;
            left: 25mm;
            right: 4mm;
            top: 11mm;
            height: 6mm;
            background: #e1e1e1;
        }

        .ledger-title {
            position: absolute;
            left: 27mm;
            top: 12mm;
            font-size: 18px;
            line-height: 4.5mm;
            font-weight: bold;
            white-space: nowrap;
        }
    </style>
</head>


<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <div class="ledger-header">

            <div class="ledger-mark"></div>

            <img src="Elogo.jpg" class="ledger-logo">

            <div class="ledger-company">
                {{ strtoupper(trim($data['head']->BusName)) }}
            </div>

            <div class="ledger-bar"></div>

            <div class="ledger-title">
                SUBSIDIARY LEDGER
            </div>

        </div>

        <div style='color:#222222;  text-align:left;  width:100%;  border:solid 0px; font-size:13px;'>
            <p style="font-weight: bold;">CONTRACT DETAILS</p>
            <hr class="linebr">
        </div>

        <table cellspacing='0' cellpadding='0' width="100%" style="font-size: 11px;">
            <tr>
                <td width="10%">Number</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ $data['head']->ContractNumber }}</td>


                <td width="10%">No. of Installment</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ $data['head']->NoOfInst }}</td>


                <td width="10%">Contract Price</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ number_format($data['head']->ContractPrice, 2) ?? '' }}
                </td>
            </tr>

            <tr>
                <td width="10%">Date</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">
                    {{ date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data['head']->ContractDate))) != '1970-01-01' ? date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data['head']->ContractDate))) : '' }}
                </td>

                <td width="10%">Payment Mode</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ $data['head']->PayMode }}</td>


                <td width="10%">PCF</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ number_format($data['head']->PCF, 2) }}</td>
            </tr>

            <tr>
                <td width="10%">First Due Date</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">
                    {{ date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data['head']->FirstDueDate))) != '1970-01-01' ? date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data['head']->FirstDueDate))) : '' }}
                </td>

                <td width="10%">Interest Rate</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ $data['head']->InterestRate }}</td>


                <td width="10%">LLP</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ number_format($data['head']->LLP, 2) }}</td>
            </tr>

            <tr>
                <td width="10%">Last Due Date </td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">
                    {{ date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data['head']->LastDueDate))) != '1970-01-01' ? date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data['head']->LastDueDate))) : '' }}
                </td>

                <td width="10%">Discount</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ number_format($data['head']->Discount, 2) }}</td>


                <td width="10%">DP Amount</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ number_format($data['head']->DpAmount, 2) }}</td>
            </tr>

            <tr>
                <td width="10%">Name </td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ trim($data['head']->ClientName) }}</td>


                <td width="10%">Nature of Sale</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ trim($data['head']->NatureOfSale) }}</td>



                <td width="10%">Monthly Installment</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ number_format($data['head']->Mi, 2) }}</td>

            </tr>


            <tr>
                <td width="10%">Address </td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ trim($data['head']->Address) }}</td>



                <td width="10%">Contact Number</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ trim($data['head']->contactno) }}</td>



                <td width="10%">C.O.C No.</td>
                <td width="1%">:</td>
                <td width="22%" style="font-weight:bold;">{{ trim($data['triv']?->TrivCoc ?? '') }}</td>

            </tr>
        </table>

        <div style='color:#222222; margin-top:5mm; text-align:left;  width:100%;  border:solid 0px; font-size:13px;'>
            <p style="font-weight: bold;">LOT INFORMATION</p>
            <hr class="linebr">
        </div>

        <table cellspacing='0' cellpadding='0' width="100%" style="font-size: 12px;">
            <tr>
                <td width="10%">Type</td>
                <td width="35%">Area</td>
                <td width="10%">Class</td>
                <td width="8%">Section</td>
                <td width="7%">Block</td>
                <td width="7%">Lot No.</td>
                <td width="7%">Paid Lots</td>
                <td width="8%">C.O #</td>
                <td width="8%">I.O #</td>
            </tr>

            @foreach ($data['lots'] as $lot)
                <tr style="font-weight:bold;">
                    <td>{{ $lot->LotType }}</td>
                    <td>{{ $lot->LotArea }}</td>
                    <td>{{ $lot->LotClass }}</td>
                    <td>{{ $lot->LotSect }}</td>
                    <td>{{ $lot->LotBlk }}</td>
                    <td>{{ $lot->Lots }}</td>
                    <td>{{ $lot->PaidLots }}</td>
                    <td>{{ $lot->CoNumber }}</td>
                    <td>{{ $lot->IoNumber }}</td>
                </tr>
            @endforeach
        </table>


        <table width="100%" style="
    margin-top: 5mm;

    border-collapse: collapse;
">

            <thead style="
        font-size: 11px;
        font-weight: bold;
        text-align: center;
    ">

                <tr style="background-color: gray;">

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Date
                    </th>

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Ref. No.
                    </th>

                    <th width="15%" colspan="2" style="border: 1px solid black;">
                        Installment
                    </th>

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Cash In Bank
                    </th>

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Monthly Installment
                    </th>

                    <th width="20%" colspan="3" style="border: 1px solid black;">
                        Lot
                    </th>

                    <th width="20%" colspan="3" style="border: 1px solid black;">
                        Plan
                    </th>

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Insurance Premium
                    </th>

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Account Code
                    </th>

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Debit
                    </th>

                    <th width="7%" rowspan="2" style="border: 1px solid black;">
                        Credit
                    </th>

                </tr>

                <tr style="background-color: gray;">

                    {{-- Installment --}}
                    <th style="border: 1px solid black;">
                        Month
                    </th>

                    <th style="border: 1px solid black;">
                        No.
                    </th>

                    {{-- Lot --}}
                    <th style="border: 1px solid black;">
                        Principal
                    </th>

                    <th style="border: 1px solid black;">
                        Interest
                    </th>

                    <th style="border: 1px solid black;">
                        Outstanding Balance
                    </th>

                    {{-- Plan --}}
                    <th style="border: 1px solid black;">
                        Principal
                    </th>

                    <th style="border: 1px solid black;">
                        Interest
                    </th>

                    <th style="border: 1px solid black;">
                        Outstanding Balance
                    </th>

                </tr>

            </thead>


            <tbody style="font-size:10px;">
                @php
                    $rowcounter = 0;
                @endphp
                @foreach ($data['body'] as $ledger)
                    @php
                        $rowcounter++;

                        $modulo = $rowcounter % 2;
                    @endphp

                    @if ($modulo == 0)
                        <tr style='background-color:#EAEDED;'>
                        @else
                        <tr style='background-color:#F8F9F9;'>
                    @endif

                    <td>{!! date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $ledger->RefDate))) != '1970-01-01'
                        ? date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $ledger->RefDate)))
                        : '' !!}</td>
                    <td>{!! $ledger->RefNumber !!}</td>
                    <td>{!! $ledger->MiMonth !!}</td>
                    <td>{!! $ledger->InstNo !!}</td>
                    <td align="right">{!! $ledger->CashInBank !!}</td>
                    <td align="right">{!! $ledger->Mi !!}</td>
                    <td align="right">{!! $ledger->ContRecLot !!}</td>
                    <td align="right">{!! $ledger->IntIncLot !!}</td>
                    <td align="right">{!! $ledger->OB !!}</td>
                    <td align="right">{!! $ledger->ContRecPlan !!}</td>
                    <td align="right">{!! $ledger->IntIncPlan !!}</td>
                    <td align="right">{!! $ledger->OBTriv !!}</td>
                    <td align="right">{!! $ledger->InsurancePrem !!}</td>
                    <td>{!! $ledger->AcctCode !!}</td>
                    <td align="right">{!! $ledger->Debit !!}</td>
                    <td align="right">{!! $ledger->Credit !!}</td>

                    </tr>
                @endforeach
            </tbody>

        </table>


    </page>
</body>

</html>
