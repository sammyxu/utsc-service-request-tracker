<input type="hidden" name="_token" value="{{ csrf_token() }}">{{--
    The CSRF token field for every form, in place of @csrf. Laravel's @csrf adds
    autocomplete="off", which the HTML standard (and so the Nu HTML Checker)
    does not allow on a hidden input. Same-origin posts already pass by their
    Sec-Fetch-Site header (PreventRequestForgery, SD-18), so the attribute's
    old purpose, keeping Firefox from restoring a stale token, no longer applies.
--}}