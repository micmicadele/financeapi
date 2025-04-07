</table>


<div style="page-break-after: always; "></div>
<div style=" position:absolute; width:100%; height:6mm; top: -15mm">
    <table border='1' style='font-size:11px; color:#222;'>
        <tr>
            <td colspan="4" class="no-border">


                <!-- Header Details -->
                <table
                    style="font-size:11px; position:absolute; top: 38mm; height:70mm; left:0mm; color:#222; width: 100%; border-collapse: collapse;">

                    <tr>
                        <td style="border: none; border-bottom: solid black 1px;">
                            No. {{ $data['jvnumber'] }}
                        </td>
                    </tr>
                    <tr>
                        <td style="border: none; border-bottom: 1px solid black;">
                            <b>Book Date:</b> {{ $data['bookdate'] }}
                        </td>
                    </tr>
                    <tr>
                        <td style="width:240px; border: none; border-bottom: 1px solid black;">
                            <b>Date Prepared:</b> {{$data['jvdate']}}
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="padding-right: 20px;border: none; border-bottom: 1px solid black; padding-left: 10px; text-align: left; word-wrap: break-word; ">
                            <b>PARTICULARS:</b>
                            < {{ $data['particulars'] }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

<table style="font-size:9px; position:relative; width:101%;  left:0mm; top:60mm; color:#222;">
    <tr>
        <th style="border solid black 1px">Account Code</th>
        <th colspan="2" style="text-align: center; border solid black 1px;">Account Name</th>
        <th style="text-align: center; border solid black 1px;">Debit</th>
        <th style="text-align: center;border solid black 1px;">Credit</th>
    </tr>