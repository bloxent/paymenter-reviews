<?php

namespace Paymenter\Extensions\Others\BloxentReviews\Models;

use Illuminate\Database\Eloquent\Model;

/** Somebody found a review helpful. */
class Vote extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ext_bloxent_reviews_votes';

    protected $guarded = [];
}
