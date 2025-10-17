<table style="font-size: 12px; width: 100%">
    <tr>
        <td>
            <div style="font-weight: bold; text-transform: uppercase;">REPLENISHMENT OF PETTY CASH FUND</div>
        </td>
        <td>
            <div style="font-weight:bold; font-size:10px; text-transform: uppercase;">
                {{ trim($header->branch->BusName) }}
            </div>
        </td>
    </tr>
    <tr>
        <td>
            <img src="{{ $logo }}"
                {{ $header->branch->logo_size ? $header->branch->logo_size : 'width="auto" height="50px"' }}
                width="auto" height="50px" />
        </td>
        <td>

            <div style="vertical-align: top; font-size:10px; text-transform: uppercase;">
                {{ trim($header->branch->BrAddress) }}</div>
        </td>
    </tr>
    <tr style="line-height: 15px">
        <td style="width: 75%"> </td>
        <td>
            <b>
                <div
                    style="background-color: #000; color:white; margin-top:10px; border: 1px solid black; display: inline-block; padding: 2px 8px;">
                    NO.
                </div>
                <div style="border: 1px solid black; display: inline-block; padding: 2px 8px;">
                    {{ trim($header->rrfnum) }}
                </div>
            </b>
        </td>
    </tr>
</table>
