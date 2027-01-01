<div class="bx bx-page">
    @include('bxreviews::look')
    <div class="bx-stack is-close"><h1 class="bx-title">{{ __('bxreviews::t.write') }}</h1><p><bdi>{{ $product->name }}</bdi></p></div>
    @if ($stops) <p class="bx-box bx-text">{{ __("bxreviews::t.$stops") }}</p>
    @elseif ($old?->state === 'hidden') <p class="bx-box bx-text">{{ __('bxreviews::t.was_hidden') }}</p>
    @else
    <form wire:submit="send" class="bx-box bx-stack bx-text">
        <div class="bx-stack is-close"><p id="bx-stars" class="bx-head">{{ __('bxreviews::t.stars') }}</p>
            <fieldset class="bx-pick bx-fit" aria-labelledby="bx-stars">@foreach ([5, 4, 3, 2, 1] as $n) <label><input type="radio" name="stars" value="{{ $n }}" wire:model="stars" aria-label="{{ __('bxreviews::t.of_five', ['stars' => $n]) }}"><span aria-hidden="true">★</span></label> @endforeach</fieldset>
            @error('stars') <p role="alert" class="bx-state is-bad">{{ $message }}</p> @enderror</div>
        <x-form.textarea name="text" :label="__('bxreviews::t.text')" wire:model="text" rows="6" maxlength="2000" />
        <x-form.input name="name" :label="__('bxreviews::t.name')" wire:model="name" maxlength="40" required />
        <p class="bx-quiet">{{ __('bxreviews::t.public') }}</p>
        @if ($old?->state === 'waiting') <p class="bx-state is-wait">{{ __('bxreviews::t.waits') }}</p> @endif
        <div class="bx-row"><div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __($old ? 'bxreviews::t.change' : 'bxreviews::t.send') }}</x-button.primary></div>@if ($old) <button type="button" class="bx-link" wire:click="drop" wire:confirm="{{ __('bxreviews::t.drop_sure') }}">{{ __('bxreviews::t.drop') }}</button> @endif</div>
    </form>
    @if ($old && $old->state !== 'hidden' && ($places = \Paymenter\Extensions\Others\BloxentReviews\Reviews::places()))
    <section class="bx-box bx-stack bx-text" style="width: 100%"><div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxreviews::t.elsewhere') }}</h2><p class="bx-quiet">{{ __('bxreviews::t.elsewhere_about') }}</p></div>
        <ul class="bx-list">@foreach ($places as $name => $link) <li class="bx-row is-apart"><bdi>{{ $name }}</bdi><a class="bx-link" href="{{ $link }}" target="_blank" rel="noopener nofollow">{{ __('bxreviews::t.open') }}</a></li> @endforeach</ul>
        @if ($old->text) <div x-data="{ done: false }"><button type="button" class="bx-link" x-on:click="navigator.clipboard?.writeText(@js($old->text)).then(() => done = true)"><span x-show="! done">{{ __('bxreviews::t.copy') }}</span><span x-show="done" x-cloak>{{ __('bxreviews::t.copied') }}</span></button></div> @endif
    </section>
    @endif
    @endif
</div>
