<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex" />
    <meta name="color-scheme" content="light dark" />
    <title>{{ __('mobile.short_name') }}</title>
    <style>
        body {
            display: grid;
            place-content: center;
            min-height: 90vh;
            margin: 0 24px;
            text-align: center;
            font-family: system-ui, sans-serif;
        }
        button {
            padding: 14px 24px;
            border: 0;
            border-radius: 8px;
            background: #be000c;
            color: #fff;
            font: inherit;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <h1>{{ __('mobile.offline.title') }}</h1>
    <p>{{ __('mobile.offline.text') }}</p>
    <p><button type="button" onclick="location.reload()">{{ __('mobile.offline.retry') }}</button></p>
</body>
</html>
