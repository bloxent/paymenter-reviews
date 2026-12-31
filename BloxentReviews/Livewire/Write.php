<?php

namespace Paymenter\Extensions\Others\BloxentReviews\Livewire;

use App\Livewire\Component;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentReviews\Refused;
use Paymenter\Extensions\Others\BloxentReviews\Reviews;

class Write extends Component
{
    #[Locked]
    public Product $product;

    public int $stars = 0;

    public string $name = '';

    public string $text = '';

    public function mount(): void
    {
        abort_if(Reviews::stops(Auth::user(), $this->product) === 'not_yours', 404);
        $old = Reviews::of(Auth::user(), $this->product);
        [$this->stars, $this->name, $this->text] = [$old?->stars ?? 0, $old?->name ?? mb_substr((string) Auth::user()->first_name, 0, 40), (string) $old?->text];
    }

    public function send(): void
    {
        $this->validate(['stars' => 'required|integer|min:1|max:5', 'name' => 'required|string|max:40', 'text' => 'nullable|string|max:2000'], ['stars.min' => __('bxreviews::t.stars_first')], ['name' => __('bxreviews::t.name'), 'text' => __('bxreviews::t.text')]);
        try {
            $review = Reviews::write(Auth::user(), $this->product, $this->stars, $this->name, $this->text);
            $this->notify(__($review->state === 'waiting' ? 'bxreviews::t.waits' : 'bxreviews::t.thanks'));
        } catch (Refused $e) {
            $this->addError('text', __('bxreviews::t.'.$e->getMessage()));
        }
    }

    public function drop(): void
    {
        $old = Reviews::of(Auth::user(), $this->product);
        // One we do not show stays known, or it could be written again and again.
        if ($old && $old->state !== 'hidden') {
            $old->delete();
            $this->reset('stars', 'text');
            $this->notify(__('bxreviews::t.dropped'));
        }
    }

    public function render()
    {
        return view('bxreviews::write', ['old' => Reviews::of(Auth::user(), $this->product), 'stops' => Reviews::stops(Auth::user(), $this->product)])->layoutData(['title' => __('bxreviews::t.write'), 'sidebar' => true]);
    }
}
