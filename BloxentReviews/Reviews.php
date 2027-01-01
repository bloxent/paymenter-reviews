<?php

namespace Paymenter\Extensions\Others\BloxentReviews;

use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Paymenter\Extensions\Others\BloxentReviews\Models\Review;
use Paymenter\Extensions\Others\BloxentReviews\Models\Vote;

/** Who may write, what is shown, and what it adds up to. */
class Reviews
{
    /** @var array{days:int, look:bool, home:int, ask:bool, places:string} */
    public static array $set = ['days' => 7, 'look' => false, 'home' => 3, 'ask' => true, 'places' => ''];

    /** Services that were paid for and had their days. The team of a shop does not judge itself. */
    private static function had(User $user): Builder
    {
        return Service::query()->where('user_id', $user->id)->where('status', '!=', Service::STATUS_PENDING)->where('created_at', '<=', now()->subDays(self::$set['days']))
            ->where(fn (Builder $query) => $query->where('price', '<=', 0)->orWhereHas('invoices', fn (Builder $one) => $one->where('invoices.status', 'paid')));
    }

    public static function stops(User $user, Product $product): ?string
    {
        return match (true) {
            (bool) $user->role_id => 'team',
            ! self::had($user)->where('product_id', $product->id)->exists() => 'not_yours',
            default => null,
        };
    }

    public static function of(User $user, Product $product): ?Review
    {
        return Review::where(['user_id' => $user->id, 'product_id' => $product->id])->first();
    }

    public static function write(User $user, Product $product, int $stars, string $name, string $text): Review
    {
        if ($why = self::stops($user, $product)) {
            throw new Refused($why);
        }
        $old = self::of($user, $product);
        if ($old?->state === 'hidden') {
            throw new Refused('was_hidden');
        }
        if (preg_match('~https?://|www\.|\[url~i', $text.' '.$name)) {
            throw new Refused('no_links');
        }
        $review = $old ?? new Review(['user_id' => $user->id, 'product_id' => $product->id]);
        $review->fill(['stars' => min(5, max(1, $stars)), 'name' => mb_substr(trim($name), 0, 40), 'text' => trim($text) ?: null, 'written_at' => now()]);
        if (! $old || $review->isDirty(['stars', 'text', 'name'])) {
            $review->state = self::$set['look'] ? 'waiting' : 'shown';
        }
        // An answer to other words would be misleading.
        if ($old && $review->isDirty('text')) {
            $review->fill(['answer' => null, 'answered_at' => null]);
        }
        $since = self::had($user)->where('product_id', $product->id)->min('created_at');
        $review->had_days = $since ? max(0, (int) Carbon::parse($since)->diffInDays(now())) : null;
        $review->save();

        return $review;
    }

    /** Once for each person, and again to take it back. Nobody helps themself. @return array{on: bool, count: int} */
    public static function helpful(User $user, Review $review): array
    {
        if ($review->state !== 'shown' || $review->user_id === $user->id) {
            throw new Refused('not_yours');
        }
        $on = ! Vote::where(['review_id' => $review->id, 'user_id' => $user->id])->delete();
        $on && Vote::insertOrIgnore(['review_id' => $review->id, 'user_id' => $user->id, 'created_at' => now()]);

        return ['on' => $on, 'count' => $review->votes()->count()];
    }

    /** What the list needs beside each review. */
    public static function ready(Builder $query): Builder
    {
        return $query->where('state', 'shown')->withCount('votes')->withExists(['votes as mine' => fn (Builder $one) => $one->where('user_id', Auth::id() ?? 0)]);
    }

    /** Other places to write, for everybody who wrote here, whatever they said. @return array<string, string> name => link */
    public static function places(): array
    {
        $all = [];
        foreach (preg_split('/\R/', self::$set['places'] ?? '') ?: [] as $line) {
            [$name, $link] = array_map(trim(...), explode('|', $line, 2)) + ['', ''];
            if ($name !== '' && filter_var($link, FILTER_VALIDATE_URL) && str_starts_with(strtolower($link), 'https://')) {
                $all[mb_substr($name, 0, 40)] = $link;
            }
        }

        return array_slice($all, 0, 4, true);
    }

    /** @return array{count:int, average:float, each:array<int, int>, kept_back:int} */
    public static function sum(?int $product = null): array
    {
        $each = Review::where('state', 'shown')->when($product, fn ($query) => $query->where('product_id', $product))->selectRaw('stars, count(*) as many')->groupBy('stars')->pluck('many', 'stars');
        $count = (int) $each->sum();

        return [
            'count' => $count, 'average' => $count ? round($each->map(fn ($many, $stars): int => $many * $stars)->sum() / $count, 1) : 0.0,
            'each' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn (int $stars): array => [$stars => (int) ($each[$stars] ?? 0)])->all(),
            'kept_back' => Review::where('state', 'hidden')->when($product, fn ($query) => $query->where('product_id', $product))->count(),
        ];
    }

    /** Products this person can still say something about. */
    public static function open(User $user): Collection
    {
        if ($user->role_id) {
            return collect();
        }
        $done = Review::where('user_id', $user->id)->pluck('product_id');

        return Product::whereKey(self::had($user)->pluck('product_id')->unique()->diff($done))->with('category')->get();
    }

    public static function hide(Review $review, string $why): void
    {
        if (! isset(Review::WHY[$why])) {
            throw new Refused('no_reason');
        }
        $review->update(['state' => 'hidden', 'why' => $why]);
    }
}
