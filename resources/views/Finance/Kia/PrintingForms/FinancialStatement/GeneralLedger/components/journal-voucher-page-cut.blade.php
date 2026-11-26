</table>

@include('Finance.components.page-footer', ['footer_remarks' => ''])

<div style="page-break-after: always; "></div>
<div style=" position:absolute; width:100%; height:6mm; top: -15mm">
    <header>
        <div style="font-weight: bold; text-transform: uppercase;">{{ strtoupper($header['title']) }}</div>
    </header>
    <table border='1' style='font-size:12px; color:#222;'>
        <tr>
            <td colspan="4" class="no-border">
                <!-- Header Section -->


                <!-- Header Details -->
                <table
                    style="font-size:11px; position:absolute; top: 38mm; height:70mm; left:0mm; color:#222; width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="border: none; border-bottom: 1px solid #ccc;">
                            <b>Book Date:</b> {{ $data['bookdate'] }}
                        </td>
                    </tr>
                    <tr>
                        <td style="width:240px; border: none; border-bottom: 1px solid #ccc;">
                            <b>Date Prepared:</b> {{$data['jvdate']}}
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="padding-right: 20px;border: none; border-bottom: 1px solid #ccc; padding-left: 10px; text-align: left; word-wrap: break-word; ">
                            <b>PARTICULARS:</b>
                            < {{ $data['particulars'] }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

<table style="font-size:12px; position:relative; width:100%;  left:0mm; top:50mm; color:#222;">
    <tr>
        <th style="text-align: center; border: solid black 1px">Account Code</th>
        <th colspan="2" style="text-align: center; border: solid black 1px">Account Name</th>
        <th style="text-align: center; border: solid black 1px">Debit</th>
        <th style="text-align: center; border: solid black 1px">Credit</th>
    </tr>