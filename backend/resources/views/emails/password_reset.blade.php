<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ __('password_reset.title') }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            border-bottom: 1px solid #eeeeee;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #333333;
            font-size: 24px;
        }
        .content {
            color: #555555;
            line-height: 1.6;
        }
        .content p {
            margin-bottom: 15px;
        }
        .button {
            display: inline-block;
            background-color: #3b82f6;
            color: #ffffff !important;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 12px;
            color: #aaaaaa;
            border-top: 1px solid #eeeeee;
            padding-top: 20px;
        }
        .token-box {
            background-color: #fafafa;
            padding: 10px;
            border-left: 4px solid #3b82f6;
            margin: 15px 0;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">

        <div class="header">
            <h1>{{ __('password_reset.title') }}</h1>
        </div>

        <div class="content">

            <p>{{ __('password_reset.greeting') }}</p>

            <p>
                 {{ __('password_reset.received_request') }}
                <strong>{{ $email }}</strong>
            </p>

            <p>{{ __('password_reset.click_button') }}</p>

            <p style="text-align:center;">
                <a href="{{ $resetUrl }}" class="button">
                     {{ __('password_reset.button_text') }}
                </a>
            </p>

            <p>{{ __('password_reset.copy_link') }}</p>

            <div class="token-box">
                {{ $resetUrl }}
            </div>

             <p>{{ __('password_reset.valid_time') }}</p>
            <p>{{ __('password_reset.ignore_message') }}</p>
        </div>

        <div class="footer">
             <p>{{ __('password_reset.need_help') }}</p>
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('password_reset.all_rights_reserved') }}</p>
        </div>

    </div>
</body>
</html>
