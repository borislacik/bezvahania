@props (['dark' => false])

{{--
    Official logo from the designer (resources/svg/brand/): the emblem in the logo red, the name in currentColor.
    Header: the version with the red tagline, the name in the site's dark blue. Dark footer: the version without the
    tagline, the name in white. Inline SVG, so it stays sharp.
--}}
<a
    href="{{ route('home') }}"
    @class ([
        'flex shrink-0 items-center',
        'text-on-surface h-14 sm:h-16 lg:h-[72px]' => ! $dark,
        'text-inverse-on-surface h-14' => $dark,
    ])
    aria-label="{{ config('app.name') }} – {{ __('site.brand_tagline') }}"
    data-testid="site-logo"
>
    {!! file_get_contents(resource_path($dark ? 'svg/brand/logo-wide-notagline.svg' : 'svg/brand/logo-wide.svg')) !!}
</a>
