<section class="bx bx-page">
    @include('bxreviews::look')
    <div class="bx-row is-apart"><div class="bx-row"><h2 class="bx-title" style="font-size: 1.4rem">{{ __('bxreviews::t.home') }}</h2>@include('bxreviews::stars', ['stars' => $sum['average']])<span class="bx-quiet">{{ __('bxreviews::t.count', ['count' => $sum['count']]) }}</span></div><a class="bx-link" href="{{ route('bxreviews.all') }}" wire:navigate>{{ __('bxreviews::t.all') }}</a></div>
    <div class="bx-grid" style="--bx-min: 20rem; align-items: start">@foreach ($rows as $one) <div class="bx-box">@include('bxreviews::one', ['named' => true])</div> @endforeach</div>
    <p class="bx-quiet">{{ __('bxreviews::t.honest') }}</p>
</section>
