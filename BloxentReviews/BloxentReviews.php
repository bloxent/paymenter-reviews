<?php

namespace Paymenter\Extensions\Others\BloxentReviews;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use App\Livewire\Products\Show;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentReviews\Livewire\All;
use Paymenter\Extensions\Others\BloxentReviews\Livewire\Write;
use Paymenter\Extensions\Others\BloxentReviews\Models\Review;
use Paymenter\Extensions\Others\BloxentReviews\Models\Vote;

use function Livewire\on;

#[ExtensionMeta(
    name: 'Reviews',
    description: 'What people who paid say about your products, with your answers. Honest: a bad opinion is no reason to hide one.',
    version: '1.1.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-reviews',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cmVjdCB4PSIxMCIgeT0iMTAiIHdpZHRoPSIxMDgiIGhlaWdodD0iODQiIHJ4PSIxNiIgZmlsbD0iIzhFODdFMCIvPjxwYXRoIGQ9Ik0zMCA5MFYxMDlMNTIgOTBaIiBmaWxsPSIjOEU4N0UwIiBzdHJva2U9IiM4RTg3RTAiIHN0cm9rZS13aWR0aD0iNCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjxwYXRoIGQ9Ik02NCAyNUw3Mi41MDAgNDIuNTAwTDkxLjUwMCA0NUw3Ny41MDAgNTguNTAwTDgxIDc3LjUwMEw2NCA2OC41MDBMNDcgNzcuNTAwTDUwLjUwMCA1OC41MDBMMzYuNTAwIDQ1TDU1LjUwMCA0Mi41MDBaIiBmaWxsPSIjRjJBQjYyIiBzdHJva2U9IiNGMkFCNjIiIHN0cm9rZS13aWR0aD0iNiIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==',
)]
class BloxentReviews extends Extension
{
    private const string PATH = 'extensions/Others/BloxentReviews/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'days', 'type' => 'number', 'label' => 'Days with a product before somebody can write', 'default' => 7, 'min_value' => 0, 'max_value' => 90, 'required' => false],
            ['name' => 'look', 'type' => 'checkbox', 'label' => 'Look at each one before it is shown', 'default' => false, 'required' => false, 'description' => 'They wait under Reviews in the admin menu.'],
            ['name' => 'home', 'type' => 'number', 'label' => 'How many stand on the start page', 'default' => 3, 'min_value' => 0, 'max_value' => 12, 'required' => false, 'description' => 'The newest with words, whatever their stars. 0: none.'],
            ['name' => 'ask', 'type' => 'checkbox', 'label' => 'Ask on the dashboard', 'default' => true, 'required' => false, 'description' => 'No letters are sent: in many countries they need a consent.'],
            ['name' => 'places', 'type' => 'textarea', 'label' => 'Other places to write', 'required' => false, 'placeholder' => 'Trustpilot | https://www.trustpilot.com/evaluate/example.com', 'description' => 'One in each line: name | https address. Everybody who has written here sees them, also those with one star. Showing them only to happy people is against the rules of these places and in many countries against the law.'],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxreviews', __DIR__.'/resources/views');
        Lang::addNamespace('bxreviews', __DIR__.'/lang');
        Livewire::component('bxreviews.write', Write::class);
        Livewire::component('bxreviews.all', All::class);
        Gate::policy(Review::class, ReviewsPolicy::class);
        Event::listen('permissions', fn (): array => ['admin.bxreviews.view' => 'View reviews', 'admin.bxreviews.update' => 'Answer reviews, show and hide them']);
        Reviews::$set = ['days' => max(0, (int) ($this->config('days') ?? 7)), 'look' => (bool) $this->config('look'), 'home' => max(0, (int) ($this->config('home') ?? 3)), 'ask' => (bool) ($this->config('ask') ?? true), 'places' => (string) $this->config('places')];

        Route::middleware('web')->get('/reviews', All::class)->name('bxreviews.all');
        Route::middleware(['web', 'auth'])->get('/reviews/write/{product:slug}', Write::class)->name('bxreviews.write');

        Route::middleware(['web', 'auth', 'throttle:40,1,bxreviews-helpful'])->post('/reviews/{review}/helpful', function (Review $review) {
            try {
                return response()->json(Reviews::helpful(Auth::user(), $review));
            } catch (Refused) {
                abort(404);
            }
        })->whereNumber('review')->name('bxreviews.helpful');

        on('render', fn ($component) => $component instanceof Show ? function (string $html, callable $replace) use ($component) {
            $at = strrpos($html, '</');
            if ($at !== false && ($ours = self::onProduct($component->product)) !== '') {
                $replace(substr($html, 0, $at).$ours.substr($html, $at));
            }
        } : null);
        Event::listen('pages.home', fn (): ?array => ($rows = self::newest()) && $rows->isNotEmpty() ? ['view' => view('bxreviews::home', ['rows' => $rows, 'sum' => Reviews::sum()])] : null);
        Event::listen('pages.dashboard', fn (): ?array => Reviews::$set['ask'] && Auth::check() && ($open = Reviews::open(Auth::user())->take(3))->isNotEmpty() ? ['view' => view('bxreviews::ask', ['open' => $open])] : null);
        Event::listen('navigation', fn (): ?array => Review::where('state', 'shown')->exists() ? ['name' => __('bxreviews::t.reviews'), 'route' => 'bxreviews.all', 'icon' => 'ri-star', 'priority' => 45] : null);

        Event::listen('bxguard.data', fn (User $user): array => ['reviews' => Review::where('user_id', $user->id)->get(['product_id', 'stars', 'name', 'text', 'state', 'answer', 'had_days', 'written_at'])->toArray(), 'found_helpful' => Vote::where('user_id', $user->id)->pluck('review_id')->all()]);
        Event::listen('bxguard.forget', function (User $user): void {
            Vote::where('user_id', $user->id)->delete();
            Review::where('user_id', $user->id)->delete();
        });
    }

    private static function newest()
    {
        return Reviews::$set['home'] ? Reviews::ready(Review::query())->whereNotNull('text')->whereHas('product', fn ($query) => $query->where('hidden', false))->with('product.category')->latest('written_at')->limit(Reviews::$set['home'])->get() : null;
    }

    public static function onProduct(Product $product): string
    {
        $sum = Reviews::sum($product->id);
        $may = Auth::check() && Reviews::stops(Auth::user(), $product) === null;
        if (! $sum['count'] && ! $may) {
            return '';
        }

        return view('bxreviews::on-product', ['product' => $product, 'sum' => $sum, 'may' => $may, 'rows' => Reviews::ready(Review::query())->where('product_id', $product->id)->latest('written_at')->limit(6)->get()])->render();
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
