<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ @$body['title'] }}</title>
    <style>
        .page-content {
            background-color: #F5F5F5;
            background-size: 1200px auto;
            background-repeat: no-repeat;
            background-position: top center;
            padding: 50px 10px;
        }

        .email-template {
            max-width: 600px;
            min-width: 600px;
            margin: 0 auto;

            font-family: 'Poppins', sans-serif;
            padding: 20px 20px;
            background: #fff;
            border-radius: 0;
        }

        .template-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            margin: 50px auto;
            display: flex;
            justify-content: center;
        }

        .template-heading a img {
            max-width: 150px;
            max-height: 60px;
        }

        a {
            text-decoration: none;
            color: #f90;
            text-decoration: underline;
        }

        .email-template .template-heading p {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            line-height: 24px;
            color: #6f767e;
            margin-top: 20px;
        }

        .email-template .template-heading .color-black {
            color: #1a1d1f;
        }

        .email-template .template-body {
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
            font-size: 16px;
            line-height: 24px;
            color: #2b3857;
        }

        .email-template .template-body .content-part {
            text-align: left;
            margin-bottom: 28px;
        }

        .email-template .template-body .content-part p a {
            font-family: 'Poppins', sans-serif;
            color: #f90;
        }

        .email-template .template-body .content-part h5 {
            font-family: 'Poppins', sans-serif;
            color: #1a1d1f;
            margin-top: 28px;
            padding: 0;
        }

        .email-template .template-body .content-details p {
            font-family: 'Poppins', sans-serif;
            padding: 0 14px;
            margin-bottom: 28px;
        }

        .email-template .template-body .content-details p .link {
            color: #f90;
        }

        .email-template .template-body .ot-primary-text {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 16px;
            line-height: 24px;
            color: #f90;
            margin-top: 26px;
        }

        .email-template .template-body h5 {
            font-family: 'Poppins', sans-serif;
            padding: 0 14px;
        }

        .email-template .template-button-group {
            display: flex;
            align-items: center;
            justify-content: center;
            padding-left: 14px;
            gap: 10px;
        }

        .email-template .template-btn-container {
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .footer-template {
            max-width: 551px;
            min-width: 551px;
            margin: 0 auto;
            margin-bottom: 0px;
            font-family: 'Poppins', sans-serif;
            text-align: center;
            padding: 20px 30px;
            background: #282834;
            background: transparent;
            border-radius: 10px;
        }

        .footer-template .template-footer {
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            font-size: 12px;
            color: #6f767e;
        }

        .footer-template .template-footer p>a {
            color: #29d697;
            text-decoration: none;
        }

        .footer-template .template-footer .social-media-button {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 16px;
            gap: 8px;
        }

        .footer-template .template-footer .social-media-button a {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 40px;
            width: 40px;
            line-height: 40px;
            border-radius: 50%;
            background: none;
            border: 1px solid #EEEEEE;
            font-size: 20px;
            transition: .3s;
            color: #666;
            text-decoration: none;
        }

        .footer-template.template-footer .template-footer-image {
            margin-top: 28px;
            margin-bottom: 8px;
        }


        .title {
            margin-bottom: 16px;
            font-weight: 600;
            letter-spacing: -0.3px;
            color: #181f38;
            font-size: 24px;
            line-height: 32px;
            margin-top: 0;
        }

        .btn-primary-fill {
            padding: 9px 19px;
            font-size: 14px;
            font-weight: 600;
            text-transform: capitalize;
            text-decoration: none;
            border-radius: 4px;
            text-align: center;
            cursor: pointer;
            display: inline-block;
            overflow: hidden;
            background: #000000;
            color: #fff;
            border: 1px solid transparent;
            transition: .3s;
            display: flex;
            align-items: center;
            height: 40px;
            justify-content: center;
            gap: 8px;
        }

        .mt-23 {
            margin-top: 23px;
        }

        .mb-23 {
            margin-bottom: 23px;
        }

        .mb-33 {
            margin-bottom: 33px;
        }

        .m-0 {
            margin: 0 !important;
        }

        .mt-0 {
            margin-top: 0;
        }

        .template-img {
            max-width: 100%;
            overflow: hidden;
        }

        .template-img img {
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .app-img img {
            margin-bottom: 20px;
            max-width: 100px;
        }

        .m-auto {
            margin: 0 auto;
        }

        .text-color-black {
            color: #222222 !important;
        }

        .w-100 {
            width: 100%;
        }

        .text-center {
            text-align: center !important;
        }

        .ml-10 {
            margin-left: 10px;
        }

        .mr-10 {
            margin-right: 10px;
        }

        .try-now {
            font-size: 16px;
            color: #657694;
            text-decoration: none;
            margin-left: 20px;
        }

        .footer-menu li {
            list-style: none;
            display: inline-block;

        }

        .footer-menu li a {
            padding: 2px 10px;
            text-decoration: none;
            text-transform: capitalize;
        }

        .footer-copyright {
            text-align: center;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            font-size: 12px;
            color: #6f767e;
        }

        @media (max-width: 576px) {
            .email-template {
                padding: 26px 30px;
                min-width: auto;
            }

            .title {
                font-size: 18px;
            }

            h1,
            h2,
            h3,
            h4,
            h5,
            h6 {
                font-size: 18px;
            }

            .footer-template {
                min-width: auto;
            }

            .email-template .template-heading p {
                font-size: 16px;
                padding: 0 8px;
            }

            .email-template .template-body {
                font-weight: 400;
                font-size: 14px;
                line-height: 24px;
                color: #6f767e;
            }

            .email-template .template-body p {
                padding: 0;
            }

            .email-template .template-body .template-content-image img {
                width: 100%;
                height: 100%;
            }

            .email-template .template-body h5 {
                padding: 0;
            }

            .email-template .template-button-group {
                flex-direction: column;
                padding: 0;
            }

            .email-template .template-button-group button {
                width: 100%;
            }

            .footer-template .template-footer {
                font-size: 7px;
            }
        }

        @media (max-width: 420px) {
            .email-template {
                padding: 25px 17px;
                min-width: auto;
            }

            .title {
                font-size: 18px;
            }

            h1,
            h2,
            h3,
            h4,
            h5,
            h6 {
                font-size: 18px;
            }

            .footer-template {
                min-width: auto;
            }

            .email-template .template-body {
                font-size: 12px;
            }

            .email-template .template-body .ot-primary-text {
                margin-top: 26px;
            }
        }

        /* CK Editor */
        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            margin-bottom: 16px;
            font-weight: 600;
            letter-spacing: -0.3px;
            color: #181f38;
            font-size: 24px;
            line-height: 32px;
            margin-top: 0;
        }

        ul,
        ol li {
            list-style: none;
        }

        p {
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
            font-size: 16px;
            line-height: 24px;
            color: #2b3857;
        }
    </style>
</head>

<body>
    <div class="page-content">

        <!-- Single -->
        <div class="email-template mb-23">
            <div class="template-heading">
                <a href="{{ globalSetting('company_domain', 'brand') }}" target="_blank"><img
                        src="{{ globalSetting('logo', 'brand') }}" alt="img"></a>
            </div>
            <div class="template-body">
                @if (@$body['image'])
                    <!-- img-->
                    <div class="template-btn-container">
                        <div class="template-img m-auto">
                            <img src="{{ @$body['image'] }}" class="w-100" alt="img">
                        </div>
                    </div>
                @endif
                <!-- End-of img -->
                <h4 class="title">{{ @$body['title'] }}</h4>
                <div class="content-part mt-23">
                    <p>{!! @$body['description'] !!}</p>
                </div>

                @if (@$body['button_link'])
                    <div class="content-part mt-23">
                        <a href="{{ @$body['button_link'] }}" target="_blank" class="btn-primary-fill mr-10">
                            <span>{{ @$body['button_text'] ?? 'Learn More' }}</span> </a>
                    </div>
                @endif
            </div>
            <!-- End template body -->
        </div>
        <!-- / Single -->

        @if (@$body['links'])
            <!-- Links -->
            <div class="email-template mb-23">
                <div class="template-body">
                    <h4 class="title">Link that you might find useful</h4>
                    @foreach ($body['links'] as $title => $link)
                        <p>
                            <strong>{{ @$title }}</strong> :
                            <a class="link" href="{{ @$link }}" target="_blank">{{ @$link }}</a>
                        </p>
                    @endforeach
                </div>
            </div>
        @endif
        <!-- / Single -->


        <!-- Footer  -->
        <div class="footer-template ">
            <!-- Menu -->
            @if (@$body['footer_links'])
                <ul class="footer-menu mb-20">
                    @foreach ($body['footer_links'] as $title => $link)
                        <li>
                            <a href="{{ @$link }}" target="_blank">{{ @$title }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <!-- Start template body  -->
            <div class="template-body">
                <div class="content-part mt-23">
                    <p class="footer-copyright"> {{ globalSetting('meta_description', 'brand') }} </p>
                    <p class="footer-copyright"> {{ @$body['footer_text'] }} </p>
                    <p class="footer-copyright"> © Copyright {{ date('Y') }} <a
                            href="{{ globalSetting('company_domain', 'brand') }}"
                            target="_blank">{{ globalSetting('company_name', 'brand') }}</a></p>
                </div>
            </div>
        </div>
        <!-- Footer -->
    </div>
</body>

</html>
