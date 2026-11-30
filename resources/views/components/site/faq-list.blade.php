@props (['faqs'])

{{--
    Native <details>/<summary>: opens and closes without JavaScript, so it works even in browsers that block or
    fail to run the site script (e.g. some phone browsers). name="faq" keeps only one answer open where supported.
--}}
<div {{ $attributes->class('mx-auto flex max-w-3xl flex-col gap-3') }} data-testid="faq-list">
    @foreach ($faqs as $faq)
        <details name="faq" class="group bg-surface-container-lowest rounded-xl shadow-sm" id="faq-{{ $faq->id }}">
            <summary
                class="[&::-webkit-details-marker]:hidden flex cursor-pointer list-none items-center justify-between gap-4 p-5 text-left"
            >
                <h3 class="font-heading text-headline-sm text-on-surface font-bold">{{ $faq->question }}</h3>
                <span class="shrink-0 transition-transform duration-200 group-open:rotate-180" aria-hidden="true">
                    <x-site.icon name="expand_more" class="text-primary size-6" />
                </span>
            </summary>
            <div
                class="text-body-md text-on-surface-variant [&_a]:text-primary [&_a]:underline [&_a]:underline-offset-2 px-5 pb-5"
            >
                {{ $faq->answerHtml() }}
            </div>
        </details>
    @endforeach
</div>
