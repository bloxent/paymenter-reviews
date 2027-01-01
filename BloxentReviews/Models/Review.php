<?php

namespace Paymenter\Extensions\Others\BloxentReviews\Models;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** What somebody who paid for a product says about it. */
class Review extends Model
{
    /** The only reasons not to show one. A bad opinion is none of them. */
    public const array WHY = ['insult' => 'Insults somebody', 'private' => 'Names private things of a person', 'ad' => 'Is an advertisement', 'other' => 'Is not about the product', 'law' => 'Is against the law'];

    protected $table = 'ext_bloxent_reviews';

    protected $guarded = [];

    protected $casts = ['stars' => 'integer', 'answered_at' => 'datetime', 'written_at' => 'datetime'];

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
