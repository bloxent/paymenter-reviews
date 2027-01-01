<div class="bx bx-page">
    @include('bxreviews::look')
    <h1 class="bx-title">{{ __('bxreviews::t.reviews') }}</h1>
    @if (! $sum['count']) <p class="bx-box">{{ __('bxreviews::t.none') }}</p>
    @else
    <div class="bx-two">
        <div class="bx-stack">
            <div class="bx-grid" style="--bx-min: 14rem">
                <x-form.select name="of" :label="__('bxreviews::t.product')" wire:model.live="of"><option value="">{{ __('bxreviews::t.every') }}</option>@foreach ($products as $one) <option value="{{ $one->slug }}">{{ $one->name }}</option> @endforeach</x-form.select>
                <x-form.select name="stars" :label="__('bxreviews::t.stars')" wire:model.live="stars"><option value="">{{ __('bxreviews::t.every') }}</option>@foreach ([5, 4, 3, 2, 1] as $n) <option value="{{ $n }}">{{ __('bxreviews::t.of_five', ['stars' => $n]) }}</option> @endforeach</x-form.select>
                <x-form.select name="by" :label="__('bxreviews::t.order')" wire:model.live="by"><option value="new">{{ __('bxreviews::t.newest') }}</option><option value="helpful">{{ __('bxreviews::t.most_helpful') }}</option></x-form.select>
            </div>
            @forelse ($rows as $one) <div class="bx-box" wire:key="review-{{ $one->id }}">@include('bxreviews::one', ['named' => true])</div> @empty <p class="bx-box">{{ __('bxreviews::t.none') }}</p> @endforelse
            {{ $rows->links() }}
        </div>
        <div class="bx-box">@include('bxreviews::sum')</div>
    </div>
    @endif
</div>
