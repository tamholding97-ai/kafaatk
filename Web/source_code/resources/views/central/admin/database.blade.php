@extends('central.layout')

@section('title', 'Central database')

@section('content')
    <div class="note">
        Read-only view of <code>{{ $database }}</code> &mdash; the platform's own database.
        Tenant business data lives in a separate database per tenant and is deliberately
        not reachable from here.
    </div>

    <div class="grid" style="margin-bottom:18px">
        <div class="stat"><div class="n">{{ count($tables) }}</div><div class="l">Tables</div></div>
        <div class="stat"><div class="n">{{ number_format($totalRows) }}</div><div class="l">Rows</div></div>
        <div class="stat"><div class="n">{{ $database }}</div><div class="l">Database</div></div>
    </div>

    <div class="card">
        <h2>Tables</h2>
        <div class="wrap">
            <table>
                <thead>
                    <tr><th>Table</th><th>Rows</th><th>Columns</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($tables as $t)
                        <tr>
                            <td><code>{{ $t['name'] }}</code></td>
                            <td>{{ number_format($t['rows']) }}</td>
                            <td class="muted">{{ $t['columns'] }}</td>
                            <td style="text-align:right">
                                <a href="{{ route('central.admin.ui.database.table', $t['name']) }}">Browse</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
