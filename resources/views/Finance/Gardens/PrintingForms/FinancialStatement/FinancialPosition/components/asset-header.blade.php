<header>
    @include('Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.main-header')

    @php
        $currCutoff = date_format(date_create($header['cutoffdate']), 'F d,Y');
        $currMonth = date_format(date_create($header['cutoffdate']), 'F Y');
    @endphp

    <table class="w-full border-spacing-none border my-xs" style="font-size: 10px">
        <tr>
            <th class="border" width="55%">ASSET</th>
            <th class="border" width="15%">{{ $currMonth }}</th>
            <th class="border" width="15%">DECEMBER {{ $header['previousyear'] }}</th>
            <th class="border" width="15%">INCREASE <br /> (DECREASE)</th>
        </tr>
    </table>
</header>
