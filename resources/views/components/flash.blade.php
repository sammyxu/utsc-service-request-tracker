{{--
    A success or information message (S9): ink text and icon on the tone's
    tint, a visually hidden "Success:" or "Information:" prefix, focused on
    load (tabindex="-1" plus autofocus), with no close button and no
    auto-dismiss. type: success | information. It is not a live region.
--}}
@props(['type' => 'success'])
@php
    $type = $type === 'information' ? 'information' : 'success';
@endphp
<div {{ $attributes->class(['message', 'message--'.$type]) }} tabindex="-1" autofocus>
    @if ($type === 'success')
        <x-icon.check-circle />
    @else
        <x-icon.information-circle />
    @endif
    <p class="message__text"><span class="visually-hidden">{{ $type === 'success' ? 'Success:' : 'Information:' }} </span>{{ $slot }}</p>
</div>
