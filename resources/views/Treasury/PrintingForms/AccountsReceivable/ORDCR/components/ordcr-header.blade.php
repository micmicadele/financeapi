        <hr style="border: 1px solid black; margin: 0;" />
        <div style="text-align: left; margin-top: 5px;">
            <span style="font-size: 20px; font-weight: bold;"> {{ strtoupper($head['BrLoc']) }} </span>
            <br />
            <span style="font-size:16px;">{{ strtoupper($head['title']) }}</span>
            <br />
            <span style="font-size:14px; font-weight:bold;">PERIOD OF COVERAGE {{ strtoupper($head['date_from']) }}
                -
                {{ strtoupper($head['date_to']) }}</span>
            <br />
            <span style="font-size: 12px;"> Run Date: {{ date('m/d/Y H:i A') }} </span>
        </div>
        <hr style="border: 1px solid black; margin: 0;" />
