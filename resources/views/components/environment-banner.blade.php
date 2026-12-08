{{-- Environment banner (sentence case): full width at the top of the header, local only, when demo features are on. Not a message; it takes no focus. --}}
<div class="environment-banner">
    <div class="container">
        <p><x-meta :items="[__('app.environment_banner.environment'), __('app.environment_banner.data')]" /></p>
    </div>
</div>
