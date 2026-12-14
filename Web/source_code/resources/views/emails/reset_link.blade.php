<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">

    <title> {{ config('app.name') }} - @yield('title')</title>
</head>

<body>
    <p>{{ _trans('common.Hi') }} {{ $user->name }},</p>
    <p>{{ __('Reset your password') }}</p>
    <p>
        {{ __('This is your verification code') }} <b>{{ $user->verification_code }}</b>
    </p>
</body>

</html>
