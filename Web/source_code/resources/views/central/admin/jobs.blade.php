@extends('central.layout')

@section('title', 'Failed jobs')

@section('content')

    @if ($failedProvisioning->isNotEmpty())
        <div class="note bad">
            <strong>{{ $failedProvisioning->count() }} workspace(s) failed to provision.</strong>
            The database was left in place for inspection rather than dropped.
        </div>
        <div class="card">
            <h2>Failed provisioning</h2>
            <div class="wrap">
                <table>
                    <thead><tr><th>Workspace</th><th>Company</th><th>Created</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($failedProvisioning as $t)
                            <tr>
                                <td><code>{{ $t->id }}</code></td>
                                <td>{{ $t->name }}</td>
                                <td class="muted">{{ $t->created_at?->diffForHumans() }}</td>
                                <td><a href="{{ route('central.admin.ui.tenant', $t->id) }}">Inspect</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card">
        <h2>Failed queue jobs</h2>
        <div class="wrap">
            <table>
                <thead><tr><th>Queue</th><th>Failed</th><th>Error</th></tr></thead>
                <tbody>
                    @forelse ($jobs as $job)
                        <tr>
                            <td><code>{{ $job->queue }}</code></td>
                            <td class="muted">{{ $job->failed_at }}</td>
                            <td class="muted"><code>{{ \Illuminate\Support\Str::limit($job->exception_head, 160) }}</code></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted">No failed jobs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
