@if (!empty(config('services.turnstile.site_key')))
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
    <div class="turnstile-wrap my-4 w-full">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="dark" data-size="normal"></div>
        @if (isset($errors) && $errors->has('cf-turnstile-response'))
            <p class="mt-2 text-xs text-red-400">{{ $errors->first('cf-turnstile-response') }}</p>
        @endif
    </div>
@endif
