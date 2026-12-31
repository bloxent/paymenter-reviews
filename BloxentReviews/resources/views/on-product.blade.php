{{-- Put at the end of the page of a product, in every theme. --}}
<section class="bx bx-page" id="reviews" style="padding-inline: 0">
    @include('bxreviews::look')
    <div class="bx-row is-apart"><h2 class="bx-title" style="font-size: 1.4rem">{{ __('bxreviews::t.reviews') }}</h2>@if ($may) <a class="bx-link" href="{{ route('bxreviews.write', $product) }}" wire:navigate>{{ __('bxreviews::t.write') }}</a> @endif</div>
    @if ($sum['count'])
        <div class="bx-two">
            <div class="bx-grid" style="--bx-min: 20rem; align-items: start">@foreach ($rows as $one) <div class="bx-box">@include('bxreviews::one')</div> @endforeach</div>
            <div class="bx-box bx-stack">@include('bxreviews::sum')@if ($sum['count'] > $rows->count()) <a class="bx-link" href="{{ route('bxreviews.all', ['of' => $product->slug]) }}" wire:navigate>{{ __('bxreviews::t.all') }}</a> @endif</div>
        </div>
        <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $sum['average'], 'reviewCount' => $sum['count'], 'bestRating' => 5, 'worstRating' => 1]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
</section>
