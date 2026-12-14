{{--
    Kafaat -> customer. Subscription lifecycle mail.

    Table layout with inline styles, on purpose: Outlook and several webmail
    clients strip <style> blocks and ignore flexbox, so anything laid out the way
    the rest of the product is would arrive unstyled for a meaningful share of
    recipients. Light-background only for the same reason - dark-mode-aware CSS
    is not portable across mail clients, and a half-applied dark theme reads as
    broken rather than as a theme.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ isRTL() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f6f5;padding:28px 12px;">
    <tr>
        <td align="center">

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                   style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e5;">

                {{-- Header --}}
                <tr>
                    <td style="background:#0E6E56;padding:22px 28px;">
                        <span style="color:#ffffff;font-size:19px;font-weight:700;letter-spacing:.2px;">Kafaat</span>
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:28px;">
                        <p style="margin:0 0 18px;font-size:16px;color:#14201b;">
                            {{ _trans('common.Hello') }} {{ $greeting }},
                        </p>

                        @foreach ($lines as $line)
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#3b4a44;">
                                {{ $line }}
                            </p>
                        @endforeach

                        @if ($action)
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0 8px;">
                                <tr>
                                    <td style="background:#0E6E56;border-radius:8px;">
                                        <a href="{{ $action['url'] }}"
                                           style="display:inline-block;padding:12px 26px;color:#ffffff;
                                                  font-size:15px;font-weight:600;text-decoration:none;">
                                            {{ $action['text'] }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            {{-- The URL in plain text too: some clients strip or
                                 rewrite links, and a customer who cannot pay
                                 because a button did not render is a lost
                                 renewal. --}}
                            <p style="margin:12px 0 0;font-size:12px;color:#93a89f;word-break:break-all;">
                                {{ $action['url'] }}
                            </p>
                        @endif
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="padding:18px 28px;background:#f9fbfa;border-top:1px solid #e2e8e5;">
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#93a89f;">
                            {{ _trans('common.This message was sent by Kafaat about your subscription.') }}
                            {{ _trans('common.Your data is never deleted when a subscription lapses.') }}
                        </p>
                    </td>
                </tr>
            </table>

        </td>
    </tr>
</table>

</body>
</html>
