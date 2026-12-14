@extends('central.layout')

@section('title', 'Operators')
@section('subtitle', 'Accounts that can sign in to this console.')
@section('breadcrumb', 'Platform / Operators')

@section('actions')
    <a class="btn" href="{{ route('central.admin.operators.create') }}">New operator</a>
@endsection

@section('content')

    <div class="note warn">
        <strong>Two accounts can never be taken out of service:</strong> your own, and the
        last active <span class="tag accent">owner</span>. Both refusals are enforced when the
        form is submitted &mdash; the greyed-out controls below only save you the click.
        Recovering from an empty owner list needs shell access to the server.
    </div>

    <div class="grid" style="margin-bottom:18px">
        <div class="stat"><div class="l">Operators</div><div class="n">{{ number_format($counts['total']) }}</div></div>
        <div class="stat"><div class="l">Active</div><div class="n">{{ number_format($counts['active']) }}</div></div>
        <div class="stat"><div class="l">Disabled</div><div class="n">{{ number_format($counts['disabled']) }}</div></div>
        <div class="stat accent">
            <div class="l">Active owners</div>
            <div class="n">{{ number_format($activeOwners) }}</div>
            <div class="d">{{ $activeOwners === 1 ? 'Only one — nothing may remove it' : 'Full platform access' }}</div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('central.admin.operators.index') }}">
            <div class="row">
                <div>
                    <label for="q">Search</label>
                    <input type="text" name="q" id="q" value="{{ request('q') }}" placeholder="name or email">
                </div>
                <div>
                    <label for="role">Role</label>
                    <select name="role" id="role">
                        <option value="">Any</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r }}" @selected(request('role') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="">Any</option>
                        <option value="active" @selected(request('status') === 'active')>active</option>
                        <option value="disabled" @selected(request('status') === 'disabled')>disabled</option>
                    </select>
                </div>
                <div class="tight"><button type="submit">Filter</button></div>
                @if (request()->hasAny(['q', 'role', 'status']))
                    <div class="tight">
                        <a class="btn ghost" href="{{ route('central.admin.operators.index') }}">Clear</a>
                    </div>
                @endif
            </div>
        </form>
    </div>

    <div class="card flush">
        <h2>Accounts <span class="rt muted">{{ $operators->total() }} total</span></h2>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>Operator</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last sign-in</th>
                        <th>From</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($operators as $op)
                        @php
                            $isSelf = (int) $op->id === $currentId;
                            $isLastOwner = $op->role === 'owner' && $op->is_active && $activeOwners === 1;
                            $locked = $isSelf || $isLastOwner;

                            // Column first, audit trail second - the sign-in path
                            // records the audit entry but does not stamp the column.
                            $seen = $op->last_login_at ?? ($lastSeen[(string) $op->id] ?? null);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $op->name }}</strong>
                                @if ($isSelf)<span class="tag accent">you</span>@endif
                                <div class="muted">{{ $op->email }}</div>
                            </td>
                            <td>
                                <span class="tag {{ $op->role === 'owner' ? 'accent' : 'info' }}">{{ $op->role }}</span>
                            </td>
                            <td>
                                <span class="tag {{ $op->is_active ? 'ok' : 'bad' }}">
                                    {{ $op->is_active ? 'active' : 'disabled' }}
                                </span>
                            </td>
                            <td>
                                @if (! $seen)
                                    <span class="tag warn">never</span>
                                @else
                                    {{ $seen->format('Y-m-d H:i') }} <span class="faint">UTC</span>
                                    <div class="faint">
                                        {{ $seen->diffForHumans() }}
                                        @if ($seen->lt($dormantBefore))
                                            <span class="tag warn">dormant</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="muted">{{ $op->last_login_ip ?: '—' }}</td>
                            <td class="actions">
                                <a class="btn ghost sm" href="{{ route('central.admin.operators.edit', $op->id) }}">Edit</a>

                                @if ($op->is_active)
                                    <form method="POST" style="display:inline"
                                          action="{{ route('central.admin.operators.toggle', $op->id) }}"
                                          data-confirm="Disable {{ $op->email }}? Their session ends on the next request.">
                                        @csrf
                                        <button type="submit" class="ghost sm" @disabled($locked)
                                                title="{{ $isSelf ? 'You cannot deactivate your own account.' : ($isLastOwner ? 'The last active owner cannot be deactivated.' : 'Block sign-in, reversibly') }}">
                                            Disable
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" style="display:inline"
                                          action="{{ route('central.admin.operators.toggle', $op->id) }}">
                                        @csrf
                                        <button type="submit" class="ghost sm">Enable</button>
                                    </form>
                                @endif

                                <form method="POST" style="display:inline"
                                      action="{{ route('central.admin.operators.destroy', $op->id) }}"
                                      data-confirm="Delete {{ $op->email }}? Their audit history is kept and the email stays reserved.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="danger sm" @disabled($locked)
                                            title="{{ $isSelf ? 'You cannot delete your own account.' : ($isLastOwner ? 'The last active owner cannot be deleted.' : 'Remove this account') }}">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty">
                                    <div class="big">⚇</div>
                                    No operators match this filter.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($operators->hasPages())
            <div class="pager">{{ $operators->links() }}</div>
        @endif
    </div>

    <p class="muted">
        <strong>Last sign-in</strong> is read from the account, falling back to the audit log.
        An account that has never signed in, or has been quiet for more than
        {{ $dormantDays }} days, is flagged &mdash; either is worth a question before it is
        left holding access.
    </p>

@endsection
