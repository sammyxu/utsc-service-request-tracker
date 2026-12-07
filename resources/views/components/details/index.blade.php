{{-- The Details description list on the detail pages: two pairs per row from 40rem, one below. Fill it with <x-details.item>. --}}
<dl {{ $attributes->class('details') }}>
    {{ $slot }}
</dl>
