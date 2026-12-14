@props([
    'colspan' => 6,
    'text' => '',
])

<tr class="border-0">
    <td valign="top" colspan="{{ $colspan }}" class="dataTables_empty">
        <div class="no-data-found-wrapper text-center mt-20">
            <img src="{{ asset('assets/images/empty.png') }}" alt="trustedhrm" class="mb-primary empty-table">
            <h5>{{ $text }}</h5>
        </div>
    </td>
</tr>
