{{--
    A single sheet HR can pin to a wall or hand to a new starter.

    Standalone rather than @extends('layouts.app'): the navigation, sidebar and
    branding chrome are noise on paper, and this page has exactly one job.
    Follows the same shape as resources/views/payroll/print/payslip.blade.php.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ isRTL() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }} — {{ _trans('common.Company QR code') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            margin: 0;
            padding: 48px 32px;
            color: #111;
            background: #fff;
            text-align: center;
        }
        .sheet { max-width: 760px; margin: 0 auto; }
        h1 { font-size: 30px; margin: 0 0 6px; }
        .lead { color: #555; font-size: 17px; margin: 0 0 32px; }
        .qr { display: inline-block; padding: 20px; border: 1px solid #ddd; border-radius: 12px; }
        .qr svg { display: block; }
        .code-label { color: #666; font-size: 14px; margin: 26px 0 4px; text-transform: uppercase; letter-spacing: .08em; }
        .code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 30px; font-weight: 700; letter-spacing: .04em; }
        ol { text-align: start; max-width: 460px; margin: 34px auto 0; color: #333; line-height: 1.75; font-size: 15px; }
        .foot { margin-top: 34px; color: #777; font-size: 13px; }
        .btn {
            margin-top: 30px; padding: 10px 22px; font-size: 15px; cursor: pointer;
            border: 1px solid #333; background: #333; color: #fff; border-radius: 7px;
        }

        /* Paper: drop the button, and never split the code across two pages. */
        @media print {
            body { padding: 0; }
            .btn { display: none; }
            .sheet { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <h1>{{ $tenant->name }}</h1>
        <p class="lead">{{ _trans('common.Scan this to connect the mobile app') }}</p>

        {{-- Trusted output: built from our own tenant id, not from user input. --}}
        <div class="qr">{!! $svg !!}</div>

        <div class="code-label">{{ _trans('common.Workspace code') }}</div>
        <div class="code">{{ $label }}</div>

        <ol>
            <li>{{ _trans('common.Install the app and open it.') }}</li>
            <li>{{ _trans('common.On the first screen, scan this code.') }}</li>
            <li>{{ _trans('common.If the camera cannot be used, type the workspace code shown above.') }}</li>
            <li>{{ _trans('common.Then sign in with your own email and password.') }}</li>
        </ol>

        <p class="foot">
            {{ _trans('common.This code only tells the app which workspace to connect to. It is not a password.') }}
            <br>
            <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px">{{ $payload }}</span>
        </p>

        <button class="btn" onclick="window.print()">{{ _trans('common.Print') }}</button>
    </div>
</body>
</html>
