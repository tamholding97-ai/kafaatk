<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Document Response Letter</title>
    <style>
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
    @php
        $document = $data['userDocumentRequest'];
    @endphp

    <div class="text-center">
        @if ($settings['logo'])
            <img src="{{ $settings['logo'] }}" alt="Logo" style="width: 120px;">
        @endif
        <p>{{ $settings['address'] }}</p>
        <p>Call: {{ $settings['phone'] }} | Email: {{ $settings['email'] }}</p>
    </div>

    <hr>

    @if ($document->response_description)
        <p>{!! $document->response_description !!}</p>
    @endif

    <div style="margin-top: 50px;">
        @if ($document->getOfficialSealBase64())
            <img src="{{ $document->getOfficialSealBase64() }}" style="width: 100px;" alt="Official Seal">
        @endif
        <p>{{ $settings['company_name'] }}</p>
    </div>
</body>

</html>
