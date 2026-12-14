@extends('layouts.app')

@section('title', _trans('common.Company QR code'))

@section('content')
<div class="container-fluid">

    <div class="row">
        {{-- ---------- the code itself ---------- --}}
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <h5 class="mb-1">{{ $tenant->name }}</h5>
                    <p class="text-muted small mb-3">{{ _trans('common.Scan this to connect the mobile app') }}</p>

                    {{-- Generated as SVG, so it stays sharp however large it is
                         printed. Trusted output: the payload is built from our
                         own tenant id, never from user input. --}}
                    <div class="d-inline-block p-3 bg-white rounded border">
                        {!! $svg !!}
                    </div>

                    <div class="mt-3">
                        <span class="text-muted small d-block">{{ _trans('common.Workspace code') }}</span>
                        <code class="fs-5">{{ $label }}</code>
                    </div>

                    <div class="mt-3 d-flex gap-2 justify-content-center flex-wrap">
                        <a href="{{ route('company-qr.print') }}" target="_blank" class="btn btn-primary">
                            {{ _trans('common.Print') }}
                        </a>
                        <a href="{{ route('company-qr.download') }}" class="btn btn-outline-primary">
                            {{ _trans('common.Download') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- ---------- what to tell employees ---------- --}}
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="mb-3">{{ _trans('common.How your employees connect') }}</h5>

                    <ol class="mb-4">
                        <li class="mb-2">{{ _trans('common.Install the app and open it.') }}</li>
                        <li class="mb-2">{{ _trans('common.On the first screen, scan this code.') }}</li>
                        <li class="mb-2">
                            {{ _trans('common.If the camera cannot be used, they can type the workspace code instead:') }}
                            <code>{{ $label }}</code>
                        </li>
                        <li>{{ _trans('common.Then they sign in with their own email and password, as usual.') }}</li>
                    </ol>

                    {{-- Say plainly that this is not a credential. Otherwise
                         someone treats it as one and refuses to print it, or
                         worse, assumes possession of it grants access. --}}
                    <div class="alert alert-info mb-3">
                        <strong>{{ _trans('common.This code is safe to print and share.') }}</strong><br>
                        {{ _trans('common.It only tells the app which workspace to connect to. It is not a password and grants no access on its own — every employee still signs in with their own credentials.') }}
                    </div>

                    <table class="table table-borderless mb-0">
                        <tr>
                            <th class="ps-0" style="width: 40%">{{ _trans('common.Workspace address') }}</th>
                            <td class="text-end"><code>{{ $appHost }}</code></td>
                        </tr>
                        <tr>
                            <th class="ps-0">{{ _trans('common.Workspace code') }}</th>
                            <td class="text-end"><code>{{ $label }}</code></td>
                        </tr>
                        {{-- Shown rather than hidden inside the image: an admin
                             can then check what the code actually points at, or
                             send the link to someone instead of a photo. --}}
                        <tr>
                            <th class="ps-0">{{ _trans('common.The code links to') }}</th>
                            <td class="text-end"><code class="small">{{ $payload }}</code></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h6 class="mb-2">{{ _trans('common.Changing companies on a shared device') }}</h6>
                    <p class="text-muted small mb-0">
                        {{ _trans('common.If a phone has already been connected to another workspace, the employee should use “Switch company” in the app before scanning. That clears the previous workspace’s data from the device.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
