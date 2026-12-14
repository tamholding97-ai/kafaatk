<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta charset="utf-8">
    <title>Notice PDF</title>
    <style>
        * {
            font-family: DejaVu Sans, Arial, sans-serif;
        }
        
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            direction: ltr;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .mt-8 {
            margin-top: 8px;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .text-title {
            font-size: 16px;
            font-weight: 600;
            color: #000;
        }

        .text-16 {
            font-size: 16px;
        }

        .text-primary {
            color: #2978e5;
        }

        .text-capitalize {
            text-transform: capitalize;
        }

        .mb-16 {
            margin-bottom: 16px;
        }

        .fw-semibold {
            font-weight: 600;
        }
    </style>
</head>

<body>
<div class="text-center">
    <img src="{{ $settings['logo'] }}" alt="{{ $settings['logo'] }}" style="width: 120px;">
    <p>{{ $settings['address'] }}</p>
    <p>Call: {{ $settings['phone'] }} | Email: {{ $settings['email'] }}</p>
</div>

<hr>

<p>{{ formatDate($notice->date) }}</p>
<h2 class="text-center">Notice</h2>
<h5 class="text-title text-16  text-primary fw-semibold text-capitalize mb-16">{{ $notice->title }}</h5>

<p>{!! $notice->description !!}</p>

<div style="margin-top: 50px;">
    @if ($notice->getSignatureBase64())
        <img src="{{ $notice->getSignatureBase64() }}" style="width: 100px;" alt="Signature">
    @endif
    <p class="fw-bold">{{ @$notice->createdBy->name }}</p>
    <p>{{ @$notice->createdBy->designation->title }}</p>
    <p>{{ $settings['company_name'] }}</p>
</div>
</body>
</html>
