{{--
    Shared <head> content: the viewport has no zoom limits, the stylesheets
    load in tier order with tokens.css first, and scripts are external ES
    modules from public/js (no inline scripts, styles or event handlers; the
    CSP forbids them). No web fonts or CDNs. submit-once.js guards every
    POST form; focus-on-load.js moves focus to the message block when the
    browser has not honoured its autofocus (S9).
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $pageTitle }}</title>
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/layout.css') }}">
<link rel="stylesheet" href="{{ asset('css/components.css') }}">
<script type="module" src="{{ asset('js/submit-once.js') }}"></script>
<script type="module" src="{{ asset('js/focus-on-load.js') }}"></script>
