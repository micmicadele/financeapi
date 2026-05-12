<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CASH RECEIPT JOURNAL</title>

    <style>
        @page {
            margin: 10mm 10mm 15mm 10mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -8mm;
            width: 100%;
        }

        .page_footer {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }

        .page_footer td {
            border-top: 1px solid #A7A7A7;
            padding-top: 3px;
        }

        .chip {
            display: inline-block;
            padding: 0 12px;
            height: 30px;
            font-size: 12px;
            line-height: 22px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-row-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .content {
            width: 100%;
        }
    </style>
</head>

<body>
    @php
        $logo = 'eg_group_new.png';

        $types = [
            'LV' => 'LEAVE',
            'OT' => 'OVERTIME',
            'UT' => 'UNDERTIME',
            'OBT' => 'OFFICIAL BUSINESS TRIP',
            'OBL' => 'OFFICIAL BUSINESS LUNCH',
            'CRD' => 'CHANGE REST DAY',
            'WFH' => 'WORK FROM HOME',
            'LTCONSIDERATION' => 'LATE ARRIVAL CONSIDERATION',
        ];

        $status = [
            '0' => 'Pending',
            '1' => 'Approved',
            '2' => 'Disapproved',
            '99' => 'Cancelled',
        ];
    @endphp

    <div class="footer">
        <table class="page_footer">
            <tr>
                <td style="text-align: left;">
                    <b>
                        Finance v2 | Run Date: {{ now()->format('j-F Y h:i a') }} | CASH RECEIPT JOURNAL - ORIGINAL |
                        {{ $header->start_date }} - {{ $header->end_date }}
                    </b>
                </td>
                <td style="text-align: right;"><strong class="page-number"></strong></td>
            </tr>
        </table>
    </div>

    <div class="content">
        <table>
            <thead>
                <tr>
                    <th colspan="10">
                        <img style="margin: 5px;" src="{{ public_path($logo) }}" height="70">
                    </th>
                </tr>
                <tr>
                    <th colspan="10">
                        <div
                            style="color:#222222; padding-left:5px; text-align:left; height:8mm; background:#e0dede; font-size:18px;">
                            <b>LVOBOTWFH REPORT - {{ $types[$header->Type] }}</b>
                        </div>
                    </th>
                </tr>
                <tr>
                    <th width="28mm" height="15" style="text-align:center; font-size:12px;">#</th>
                    <th width="28mm" height="15" style="text-align:center; font-size:12px;">App Date</th>
                    <th width="37mm" height="15" style="text-align:center; font-size:12px;">From | To</th>
                    <th width="39mm" height="15" style="text-align:center; font-size:12px;">Particulars</th>
                    <th width="21mm" height="15" style="text-align:center; font-size:12px;">1st Appr</th>
                    <th width="21mm" height="15" style="text-align:center; font-size:12px;">2nd Appr</th>
                    <th width="21mm" height="15" style="text-align:center; font-size:12px;">3rd Appr</th>
                    <th width="21mm" height="15" style="text-align:center; font-size:12px;">4th Appr</th>
                    <th width="21mm" height="15" style="text-align:center; font-size:12px;">5th Appr</th>
                    <th width="15mm" height="15" style="text-align:center; font-size:12px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data as $details)
                    <tr>
                        <td width="28mm" height="15" style="text-align:center; font-size:12px;">
                            {{ $details->Others }}
                        </td>
                        <td width="28mm" height="15" style="text-align:center; font-size:12px;">
                            {{ date('F d, Y', strtotime($details->date_filed)) }}
                        </td>
                        <td width="37mm" height="15" style="text-align:center; font-size:12px;">
                            {{ $details->first_date }} <br>
                            {{ $details->second_date ?? '' }}
                        </td>
                        <td width="39mm" height="15" style="text-align:left; font-size:12px;">
                            {{ $details->particulars }}
                        </td>
                        <td width="21mm" height="15" style="text-align:center; font-size:12px;">
                            {{ trim($details->first_approver) == '0 |' ? '-' : $details->first_approver }}
                        </td>
                        <td width="21mm" height="15" style="text-align:center; font-size:12px;">
                            {{ trim($details->second_approver) == '0 |' ? '-' : $details->second_approver }}
                        </td>
                        <td width="21mm" height="15" style="text-align:center; font-size:12px;">
                            {{ trim($details->third_approver) == '0 |' ? '-' : $details->third_approver }}
                        </td>
                        <td width="21mm" height="15" style="text-align:center; font-size:12px;">
                            {{ trim($details->fourth_approver) == '0 |' ? '-' : $details->fourth_approver }}
                        </td>
                        <td width="21mm" height="15" style="text-align:center; font-size:12px;">
                            {{ trim($details->fifth_approver) == '0 |' ? '-' : $details->fifth_approver }}
                        </td>
                        <td width="15mm" height="15" style="text-align:center; font-size:12px; color:white;">
                            <div class="chip">
                                {{ $status[$details->is_deleted == 1 ? '99' : $details->status] }}
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>

</html>
