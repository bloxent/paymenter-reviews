<section class="bx" style="margin-top: 1rem">
    @include('bxreviews::kit')
    <div class="bx-box bx-stack"><div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxreviews::t.ask') }}</h2><p class="bx-quiet">{{ __('bxreviews::t.ask_about') }}</p></div>
        <ul class="bx-list">@foreach ($open as $one) <li class="bx-row is-apart"><bdi>{{ $one->name }}</bdi><a class="bx-link" href="{{ route('bxreviews.write', $one) }}" wire:navigate>{{ __('bxreviews::t.write') }}</a></li> @endforeach</ul></div>
</section>
