<article class="bx-stack" style="gap: .6rem">
    <div class="bx-row is-apart">@include('bxreviews::stars', ['stars' => $one->stars])<time class="bx-quiet" datetime="{{ $one->written_at->toDateString() }}">{{ $one->written_at->isoFormat('LL') }}</time></div>
    @if ($one->text) <p style="overflow-wrap: anywhere; white-space: pre-line"><bdi>{{ $one->text }}</bdi></p> @endif
    <p class="bx-quiet"><bdi>{{ $one->name }}</bdi>@if (! empty($named) && $one->product)<span style="margin-inline-start: .6rem"><a class="bx-link" href="{{ route('products.show', ['category' => $one->product->category, 'product' => $one->product->slug]) }}" wire:navigate><bdi>{{ $one->product->name }}</bdi></a></span>@endif@if ($one->had_days !== null)<span style="margin-inline-start: .6rem">{{ __('bxreviews::t.had', ['time' => now()->subDays(max(1, $one->had_days))->locale(app()->getLocale())->diffForHumans(null, true)]) }}</span>@endif</p>
    @if ($one->answer) <div class="bx-in bx-stack is-close"><p class="bx-quiet">{{ __('bxreviews::t.answer', ['shop' => config('app.name')]) }}</p><p style="overflow-wrap: anywhere; white-space: pre-line"><bdi>{{ $one->answer }}</bdi></p></div> @endif
    @php $votes = (int) ($one->votes_count ?? 0); @endphp
    @if (auth()->check() && auth()->id() !== $one->user_id)
    <div class="bx-fit" x-data="{ on: {{ $one->mine ? 'true' : 'false' }}, many: {{ $votes }}, busy: false, async press() { if (this.busy) return; this.busy = true; try { const r = await fetch('{{ route('bxreviews.helpful', $one->id) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' } }); if (r.ok) { const d = await r.json(); this.on = d.on; this.many = d.count; } } finally { this.busy = false; } } }">
        <button type="button" class="bxr-help" x-on:click="press" x-bind:aria-pressed="on ? 'true' : 'false'" aria-pressed="{{ $one->mine ? 'true' : 'false' }}"><span>{{ __('bxreviews::t.helpful') }}</span><b x-text="many" x-show="many > 0" @if (! $votes) style="display: none" @endif>{{ $votes }}</b></button>
    </div>
    @elseif ($votes) <p class="bx-quiet">{{ __('bxreviews::t.helped', ['count' => $votes]) }}</p> @endif
</article>
