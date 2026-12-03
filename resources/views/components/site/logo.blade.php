@props (['dark' => false])

{{--
    Official logo from the designer (resources/svg/brand/logo-wide.svg): the emblem and the tagline in the logo red,
    the name in currentColor – the site's dark blue, white in the dark footer. Inline SVG, so it stays sharp.
--}}
<a
    href="{{ route('home') }}"
    @class ([
        'flex h-12 shrink-0 items-center sm:h-14',
        'text-on-surface' => ! $dark,
        'text-inverse-on-surface' => $dark,
    ])
    aria-label="{{ config('app.name') }} – {{ __('site.brand_tagline') }}"
    data-testid="site-logo"
>
    {!! file_get_contents(resource_path('svg/brand/logo-wide.svg')) !!}
</a>
