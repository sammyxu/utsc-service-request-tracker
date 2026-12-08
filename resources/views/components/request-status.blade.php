{{--
    The status block on the detail pages (S4, S6): the state badge, with its
    hidden "State:" prefix, and the plain-language status line in the slot.
    It is <div id="request-status" tabindex="-1">, the error summary's
    target after a rejected change. :state and :label work as in
    <x-badge.state>.
--}}
@props(['state', 'label' => null])
<div {{ $attributes->class('request-status') }} id="request-status" tabindex="-1">
    <x-badge.state :state="$state" :label="$label" />
    <p class="request-status__line">{{ $slot }}</p>
</div>
