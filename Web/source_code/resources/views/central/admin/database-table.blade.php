@extends('central.layout')

@section('title', $table)

@section('content')
    <div class="card">
        <h2 style="display:flex;align-items:center;gap:10px">
            <a href="{{ route('central.admin.ui.database') }}" class="muted">Central database</a>
            <span class="muted">/</span>
            <code>{{ $table }}</code>
            <span class="tag" style="margin-left:auto">{{ number_format($total) }} rows</span>
        </h2>

        @if ($rows === [])
            <p class="muted">This table is empty.</p>
        @else
            <div class="wrap">
                <table>
                    <thead>
                        <tr>
                            @foreach ($columns as $column)
                                <th>{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                @foreach ($columns as $column)
                                    @php $value = $row[$column] ?? null; @endphp
                                    <td>
                                        @if (is_null($value))
                                            <span class="muted">null</span>
                                        @else
                                            <code style="white-space:pre-wrap;word-break:break-word">{{ $value }}</code>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($lastPage > 1)
                <div class="row" style="margin-top:14px;align-items:center">
                    <span class="muted tight">
                        Page {{ $page }} of {{ $lastPage }}
                        &mdash; showing {{ number_format(($page - 1) * $perPage + 1) }}&ndash;{{ number_format(min($page * $perPage, $total)) }}
                    </span>
                    <span style="flex:1"></span>
                    @if ($page > 1)
                        <a class="tight" href="{{ route('central.admin.ui.database.table', [$table, 'page' => $page - 1]) }}">&larr; Previous</a>
                    @endif
                    @if ($page < $lastPage)
                        <a class="tight" href="{{ route('central.admin.ui.database.table', [$table, 'page' => $page + 1]) }}">Next &rarr;</a>
                    @endif
                </div>
            @endif
        @endif

        <p class="muted" style="margin-bottom:0;font-size:12px">
            Credential-shaped columns (password, token, secret, key, signature) are masked.
        </p>
    </div>
@endsection
