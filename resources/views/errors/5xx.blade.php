{{--
    Any other 5xx (S8), such as 502 or 504: the generic 500 page, on the
    minimal layout, with the Reference, whatever APP_DEBUG says (SD-20).
    Laravel renders it only for an HTTP exception, which it passes as
    $exception, so errors/500's eyebrow names that exception's status code.
    Like any unexpected failure, the exception is reported (bootstrap/app.php),
    so the Reference finds its log line. Without this view Laravel would fall
    back to Symfony's plain error page, with an inline style the CSP blocks
    and no Reference. 503 keeps its own page.
--}}
@include('errors.500')
