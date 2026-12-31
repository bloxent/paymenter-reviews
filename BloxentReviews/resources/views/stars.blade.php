{{-- $stars: 0 to 5, also halves. Read aloud as words. --}}
<span role="img" aria-label="{{ __('bxreviews::t.of_five', ['stars' => $stars]) }}" class="bx-stars" style="--stars: {{ $stars / 5 * 100 }}%"><span aria-hidden="true">★★★★★</span></span>
