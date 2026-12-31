<article class="bx-stack" style="gap: .6rem">
    <div class="bx-row is-apart">@include('bxreviews::stars', ['stars' => $one->stars])<time class="bx-quiet" datetime="{{ $one->written_at->toDateString() }}">{{ $one->written_at->isoFormat('LL') }}</time></div>
    @if ($one->text) <p style="overflow-wrap: anywhere; white-space: pre-line"><bdi>{{ $one->text }}</bdi></p> @endif
    <p class="bx-quiet"><bdi>{{ $one->name }}</bdi>@if (! empty($named) && $one->product)<span style="margin-inline-start: .6rem"><a class="bx-link" href="{{ route('products.show', ['category' => $one->product->category, 'product' => $one->product->slug]) }}" wire:navigate><bdi>{{ $one->product->name }}</bdi></a></span>@endif</p>
    @if ($one->answer) <div class="bx-in bx-stack is-close"><p class="bx-quiet">{{ __('bxreviews::t.answer', ['shop' => config('app.name')]) }}</p><p style="overflow-wrap: anywhere; white-space: pre-line">{{ $one->answer }}</p></div> @endif
</article>
