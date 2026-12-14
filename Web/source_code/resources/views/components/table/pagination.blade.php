@php use Illuminate\Contracts\Pagination\Paginator; @endphp
@props([
    'data' => null,
])

@if ($data instanceof Paginator)
    <div class="ot-pagination">
        {{ $data->appends(request()->query())->links('vendor.pagination.custom') }}
    </div>
@endif
