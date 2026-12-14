@extends('errors.layout')

@section('code', '404')
@section('title', 'No workspace at this address')

@section('message')
    @if (! empty($subdomain))
        There is no company workspace at <code>{{ $subdomain }}.{{ $rootDomain }}</code>.
        Check the spelling with your HR team, or create a new workspace.
    @else
        There is no company workspace at this address. Check the spelling with your
        HR team, or create a new workspace.
    @endif
@endsection

@section('actions')
    <a class="btn" href="https://{{ $rootDomain }}/#signup">Create a workspace</a>
    <a class="btn ghost" href="https://{{ $rootDomain }}/#signin">Find my workspace</a>
@endsection
