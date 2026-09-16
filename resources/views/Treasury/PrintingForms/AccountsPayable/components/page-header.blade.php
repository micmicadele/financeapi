<header>
    <table style="font-size: 12px; width: 100%">
        <tr>
            <td colspan=2>
                <div style="font-weight: bold; text-transform: uppercase;">{{ $title ?? '' }}</div>
            </td>
        </tr>
        <tr>
            <td colspan=2>
                <img src="{{ $logo }}" width="auto" height="50" />
            </td>
        </tr>
        <tr>
            <td style="width: 75%">
                <div style="text-transform: uppercase; font-weight: bold;">{{ trim($branch->BusName) }}</div>
                <div style="text-transform: uppercase;">{{ trim($branch->BrAddress) }}</div>
            </td>
            <td>
                <div><b> NO. {{ trim($num) }}</b></div>
            </td>
        </tr>
    </table>
</header>
