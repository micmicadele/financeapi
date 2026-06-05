@php $child_val = $child['gpc']; @endphp
@if (!empty($child_val))
    @foreach ($child_val as $gpc_key => $gpc_type)
        @if (!is_null($gpc_type))
            @php
                $has_data = in_array($gpc_key, ['lots', 'disc'])
                    ? !empty($gpc_type['sections'])
                    : !empty($gpc_type['rows']);
            @endphp

            @if ($has_data)
                @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.gpc-header', [
                    'header' => $header,
                    'or_brcode' => $child['source_code'],
                    'or_brname' => $child['source_name'],
                    'gpc_key' => $gpc_key,
                ])

                <table class="data-table-gpc" style="font-size:9px; color:#222;">
                    @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.gpc-type-body', [
                        'gpc_key' => $gpc_key,
                        'gpc_type' => $gpc_type,
                        'header' => $header,
                        'or_brcode' => $child['source_code'],
                        'or_brname' => $child['source_name'],
                        'page_cut_view' =>
                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.gpc-page-cut',
                    ])
                </table>

                <div style="page-break-after: always;"></div>
            @endif
        @endif
    @endforeach
@endif
