<!-- Define header and footer blocks before your content -->
<header>
    <div style=" position:absolute; width:100%; height:6mm; top:-15mm;">
        <table border='1' style='font-size:11px; color:#222;'>
            <tr>
                <td colspan="4" class="no-border">
                    <!-- Header Section -->

                    <div
                        style='text-align:left; position:absolute; width:187mm; height:8mm; left:0mm; top:10mm; font-size:24px; '>
                        <b>JOURNAL VOUCHER</b>
                    </div>

                    <div style="text-transform: uppercase; width: 100%;">{{ $header['branch_details']->BrLoc }}</div>
    </div>
    <div style="position:absolute; top: 101px; left: 50px;  font-size: 24px;">
        <p class="branch-address">{{ strtoupper($header['address']) }}</p>
    </div>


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
</header>
