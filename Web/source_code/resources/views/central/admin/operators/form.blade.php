@extends('central.layout')

@section('title', $operator ? 'Edit operator' : 'New operator')
@section('subtitle', $operator ? $operator->email : 'A new account that can sign in to this console.')
@section('breadcrumb', 'Platform / Operators')

@section('content')

    <p><a class="muted" href="{{ route('central.admin.operators.index') }}">&larr; All operators</a></p>

    @if ($isSelf)
        <div class="note warn">
            This is your own account. You can change your name, email, role and password here,
            but you cannot switch yourself off &mdash; leaving the console without a way back in
            is the one mistake that cannot be undone from inside it.
        </div>
    @endif

    @if ($isLastActiveOwner)
        <div class="note bad">
            This is the <strong>last active owner</strong>. Its role and status are locked: demote
            or disable it and the platform has nobody who can administer it, recoverable only
            with shell access to the server. Promote another operator to owner first.
        </div>
    @endif

    <div class="card">
        <h2>{{ $operator ? 'Account details' : 'New operator' }}</h2>

        <form method="POST" action="{{ $action }}">
            @csrf
            @if ($operator)
                @method('PUT')
            @endif

            <div class="fgrid">
                <div class="fg">
                    <label for="name">Name</label>
                    <input type="text" name="name" id="name" required maxlength="255"
                           value="{{ old('name', $operator?->name) }}">
                </div>

                <div class="fg">
                    <label for="email">Email <span class="hint">&mdash; this is the sign-in identity</span></label>
                    <input type="email" name="email" id="email" required maxlength="255"
                           value="{{ old('email', $operator?->email) }}">
                </div>
            </div>

            <div class="fgrid">
                <div class="fg">
                    <label for="role">Role</label>
                    @if ($isLastActiveOwner)
                        {{-- Disabled inputs post nothing, so the current value rides
                             along in a hidden field and the form still submits
                             intact. The controller refuses the demotion either way. --}}
                        <input type="hidden" name="role" value="owner">
                        <select id="role" disabled>
                            <option>owner</option>
                        </select>
                        <div class="muted" style="margin-top:5px">Locked: last active owner.</div>
                    @else
                        <select name="role" id="role">
                            @foreach ($roles as $r)
                                <option value="{{ $r }}" @selected(old('role', $operator?->role ?? 'support') === $r)>
                                    {{ $r }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="fg">
                    <label>Status</label>
                    @if ($operator && ($isSelf || $isLastActiveOwner))
                        <input type="hidden" name="is_active" value="1">
                        <label class="muted" style="font-weight:400">
                            <input type="checkbox" checked disabled> Active
                            &mdash; {{ $isSelf ? 'you cannot disable yourself' : 'the last active owner cannot be disabled' }}
                        </label>
                    @else
                        {{-- The 0 keeps the field present when the box is unticked, so a
                             failed validation redisplays the operator's actual choice
                             instead of silently re-ticking it from the default. --}}
                        <input type="hidden" name="is_active" value="0">
                        <label class="muted" style="font-weight:400">
                            <input type="checkbox" name="is_active" value="1"
                                   @checked(old('is_active', $operator?->is_active ?? true))>
                            Active &mdash; can sign in to this console
                        </label>
                    @endif
                </div>
            </div>

            <div class="fgrid">
                <div class="fg">
                    <label for="password">
                        Password
                        <span class="hint">
                            &mdash; {{ $operator ? 'leave blank to keep the current one' : 'at least 12 characters' }}
                        </span>
                    </label>
                    <input type="password" name="password" id="password" autocomplete="new-password"
                           @required(! $operator)>
                </div>

                <div class="fg">
                    <label for="password_confirmation">Confirm password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation"
                           autocomplete="new-password" @required(! $operator)>
                </div>
            </div>

            <p class="muted">
                Operator credentials reach every tenant's billing state and can mint impersonation
                links, so they are held to a longer minimum than a tenant login. The password is
                stored hashed and is never displayed again, here or anywhere else in this console.
            </p>

            <div class="row" style="margin-top:14px">
                <div class="tight">
                    <button type="submit">{{ $operator ? 'Save changes' : 'Create operator' }}</button>
                </div>
                <div class="tight">
                    <a class="btn ghost" href="{{ route('central.admin.operators.index') }}">Cancel</a>
                </div>
            </div>
        </form>
    </div>

    @if ($operator)
        <div class="card">
            <h2>Record</h2>
            <dl class="kv">
                <dt>Account id</dt>
                <dd><code>{{ $operator->id }}</code></dd>

                <dt>Created</dt>
                <dd>{{ $operator->created_at?->format('Y-m-d H:i') ?? '—' }} <span class="faint">UTC</span></dd>

                <dt>Last sign-in</dt>
                <dd>
                    @if ($operator->last_login_at)
                        {{ $operator->last_login_at->format('Y-m-d H:i') }} <span class="faint">UTC</span>
                        <span class="muted">({{ $operator->last_login_at->diffForHumans() }})</span>
                    @else
                        <span class="tag warn">not recorded on the account</span>
                        <span class="muted">&mdash; the operators list falls back to the audit log</span>
                    @endif
                </dd>

                <dt>Last sign-in IP</dt>
                <dd>{{ $operator->last_login_ip ?: '—' }}</dd>
            </dl>
        </div>
    @endif

@endsection
