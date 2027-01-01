<?php

namespace Paymenter\Extensions\Others\BloxentReviews\Livewire;

use App\Livewire\Component;
use App\Models\Product;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Paymenter\Extensions\Others\BloxentReviews\Models\Review;
use Paymenter\Extensions\Others\BloxentReviews\Reviews;

class All extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $of = '';

    #[Url(except: '')]
    public string $stars = '';

    #[Url(except: 'new')]
    public string $by = 'new';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $products = Product::where('hidden', false)->whereIn('id', Review::where('state', 'shown')->select('product_id'))->orderBy('name')->get(['id', 'name', 'slug']);
        $one = $products->firstWhere('slug', $this->of);
        $rows = Reviews::ready(Review::query())->whereIn('product_id', $products->pluck('id'))->when($one, fn ($query) => $query->where('product_id', $one->id))
            ->when(in_array($this->stars, ['1', '2', '3', '4', '5'], true), fn ($query) => $query->where('stars', (int) $this->stars))->with('product.category')->when($this->by === 'helpful', fn ($query) => $query->orderByDesc('votes_count'))->latest('written_at')->latest('id')->paginate(12);

        return view('bxreviews::all', ['rows' => $rows, 'products' => $products, 'sum' => Reviews::sum($one?->id)])->layoutData(['title' => __('bxreviews::t.reviews')]);
    }
}
