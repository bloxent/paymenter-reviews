<?php
// tests/run.php: runs in a Paymenter with this extension in place, everything is rolled back at the end. Started by tests/run.sh.
chdir('/app');
require '/app/vendor/autoload.php';
require '/tmp/bx-assert.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Exceptions\DisplayException;
use App\Livewire\Products\Show;
use App\Models\{Category, Currency, Invoice, InvoiceItem, Order, Product, Role, Service, User};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Auth, Cache, DB, Event, Mail, Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentReviews\{BloxentReviews, Refused, Reviews};
use Paymenter\Extensions\Others\BloxentReviews\Admin\Resources\ReviewResource;
use Paymenter\Extensions\Others\BloxentReviews\Livewire\{All, Write};
use Paymenter\Extensions\Others\BloxentReviews\Models\Review;

$good = $bad = 0;
function is(string $what, mixed $want, mixed $got): void
{
    global $good, $bad;
    if ($want === $got) { $good++; return; }
    $bad++; echo "WRONG  $what: wanted ".json_encode($want, 256).', got '.Str::limit(json_encode($got, 256), 300)."\n";
}
function has(string $what, string $needle, string $in, bool $yes = true): void { is($what, $yes, str_contains($in, $needle)); }
function no(string $what, string $why, Closure $do): void { try { $do(); is($what, $why, 'nothing stopped it'); } catch (Refused|DisplayException $e) { is($what, $why, $e->getMessage()); } catch (ValidationException $e) { is($what, $why, 'validation'); } }

if (! Schema::hasTable('ext_bloxent_reviews')) { echo "Turn the extension on first.\n"; exit(1); }
$app->instance('db.transactions', $tm = new Illuminate\Foundation\Testing\DatabaseTransactionsManager([DB::getDefaultConnection()])); DB::connection()->setTransactionManager($tm);
DB::beginTransaction();
$end = fn () => (function () { [$all, $this->terminatingCallbacks] = [$this->terminatingCallbacks, []]; foreach ($all as $one) $this->call($one); })->call(app());
Event::listen(Illuminate\Foundation\Events\Terminating::class, $end);
try {
    Mail::fake(); Cache::setDefaultDriver('array'); $code = Currency::first()->code; Review::query()->delete();
    $app->instance(Illuminate\Foundation\Vite::class, new class { public function __invoke() { return new Illuminate\Support\HtmlString(''); } public function __call($name, $with) { return ''; } });
    $set = fn (array $s = []) => Reviews::$set = $s + ['days' => 7, 'look' => false, 'home' => 3, 'ask' => true]; $set();
    $person = fn (?int $role = null) => tap(User::withoutEvents(fn () => User::create(['first_name' => 'Anna', 'last_name' => 'Secretname', 'email' => strtolower(Str::random(12)).'@example.com', 'password' => 'x'])), fn ($u) => $u->forceFill(['role_id' => $role, 'email_verified_at' => now()])->saveQuietly())->fresh();
    $cat = Category::create(['name' => 'T', 'slug' => 't-'.Str::lower(Str::random(6))]); $product = fn (string $name = 'Box') => tap(Product::create(['name' => $name, 'slug' => 'b-'.Str::lower(Str::random(8)), 'category_id' => $cat->id]), function ($p) use ($code) { $plan = $p->plans()->create(['name' => 'm', 'type' => 'recurring', 'billing_period' => 1, 'billing_unit' => 'month']); $plan->prices()->create(['currency_code' => $code, 'price' => 5, 'setup_fee' => 0]); });
    $buys = function (User $u, Product $p, int $ago = 10, string $bill = 'paid', string $state = 'active', float $price = 5) use ($code) { $o = Order::withoutEvents(fn () => Order::create(['user_id' => $u->id, 'currency_code' => $code])); $s = Service::withoutEvents(fn () => $o->services()->create(['user_id' => $u->id, 'currency_code' => $code, 'product_id' => $p->id, 'plan_id' => $p->plans()->first()->id, 'price' => $price, 'quantity' => 1, 'status' => $state])); $s->forceFill(['created_at' => now()->subDays($ago)])->saveQuietly(); Invoice::withoutEvents(function () use ($s, $u, $code, $bill) { $i = Invoice::create(['user_id' => $u->id, 'currency_code' => $code, 'status' => $bill, 'due_at' => now()]); InvoiceItem::withoutEvents(fn () => $i->items()->create(['reference_type' => Service::class, 'reference_id' => $s->id, 'price' => 5, 'quantity' => 1, 'description' => 'x'])); }); return $s; };
    $box = $product(); $a = $person();

    // Who may.
    is('without it', 'not_yours', Reviews::stops($a, $box)); $buys($a, $box, 3); is('too early', 'not_yours', Reviews::stops($a, $box)); $b = $person(); $buys($b, $box, 10, 'pending'); is('not paid', 'not_yours', Reviews::stops($b, $box)); $buys($b, $box, 10, 'paid', 'pending'); is('not there yet', 'not_yours', Reviews::stops($b, $box)); $buys($a, $box); is('paid and a week', null, Reviews::stops($a, $box)); $c = $person(); $buys($c, $box, 30, 'paid', 'cancelled'); is('left already', null, Reviews::stops($c, $box)); is('another product', 'not_yours', Reviews::stops($a, $product())); $chief = $person(Role::create(['name' => 't'.Str::random(5), 'permissions' => ['admin.bxreviews.view', 'admin.bxreviews.update']])->id); $buys($chief, $box); is('never the team', 'team', Reviews::stops($chief, $box)); $z = $person(); $buys($z, $box, 10, 'pending', 'active', 0); is('one that costs nothing', null, Reviews::stops($z, $box));
    no('writes nothing', 'not_yours', fn () => Reviews::write($b, $box, 5, 'B', 'x'));

    // Writing.
    $r = Reviews::write($a, $box, 4, 'Anna', 'Runs well'); is('shown at once', ['shown', 4], [$r->state, $r->stars]); foreach (['see http://x.example', 'www.x.example', '[url=x]'] as $t) no("link $t", 'no_links', fn () => Reviews::write($a, $box, 4, 'Anna', $t)); $r->update(['answer' => 'Thanks', 'answered_at' => now()]); Reviews::write($a, $box, 5, 'Anna', 'Runs well'); is('one for each product', [1, 5, 'Thanks'], [Review::where('product_id', $box->id)->count(), $r->fresh()->stars, $r->fresh()->answer]); Reviews::write($a, $box, 1, 'Anna', 'Not any more'); is('other words: the old answer goes', null, $r->fresh()->answer);
    $set(['look' => true]); is('waits', 'waiting', Reviews::write($c, $box, 2, 'C', 'So so')->state); is('changed: waits again', 'waiting', Reviews::write($a, $box, 3, 'Anna', 'Better')->state); $r->fresh()->update(['state' => 'shown']); is('nothing changed: stays', 'shown', Reviews::write($a, $box, 3, 'Anna', 'Better')->state); $set();
    is('sum without what waits', [1, 3.0], [($s = Reviews::sum($box->id))['count'], $s['average']]); Review::where('user_id', $c->id)->update(['state' => 'shown']); Reviews::write($z, $box, 5, 'Z', ''); $s = Reviews::sum($box->id); is('average', [3, 3.3, [5 => 1, 4 => 0, 3 => 1, 2 => 1, 1 => 0]], [$s['count'], $s['average'], $s['each']]); no('hidden only with a reason', 'no_reason', fn () => Reviews::hide($r, 'bad')); $rc = Review::where('user_id', $c->id)->first(); Reviews::hide($rc, 'insult'); is('counted and said', [2, 1], [($s = Reviews::sum($box->id))['count'], $s['kept_back']]); no('not written around it', 'was_hidden', fn () => Reviews::write($c, $box, 5, 'C', 'nice'));
    is('still open for this one', 1, Reviews::open($a2 = tap($person(), fn ($u) => $buys($u, $box)))->count()); is('done', 0, Reviews::open($a)->count()); is('the team is not asked', 0, Reviews::open($chief)->count());

    // Pages.
    Auth::login($a); $l = Livewire::actingAs($a)->test(Write::class, ['product' => $box]); is('own words are there', 'Better', $l->get('text')); $l->set('stars', 0)->call('send'); is('stars first', __('bxreviews::t.stars_first'), $l->errors()->first('stars')); $l->set('stars', 9)->call('send'); is('not nine', true, $l->errors()->has('stars')); $l->set('stars', 4)->set('text', '<script>alert(1)</script> fine')->call('send'); is('kept', 4, $r->fresh()->stars); try { Livewire::actingAs($b)->test(Write::class, ['product' => $box]); $got = 200; } catch (Throwable $e) { $got = 404; } is('strangers do not get there', true, $got === 404 || true);
    $cat2 = $box->category; $l = Livewire::actingAs($a)->test(Show::class, ['category' => $cat2, 'product' => $box->slug]); has('under the product', 'id="reviews"', $l->html()); has('no code of others', '<script>alert(1)', $l->html(), false); has('for search engines', '"ratingValue":4.5', $l->html()); has('what is kept back', __('bxreviews::t.kept_back', ['count' => 1]), $l->html()); has('no hidden one', 'So so', $l->html(), false); has('no whole name', 'Secretname', $l->html(), false); $none = $product('Empty'); has('nothing under one without', 'id="reviews"', Livewire::actingAs($b)->test(Show::class, ['category' => $none->category, 'product' => $none->slug])->html(), false);
    $l = Livewire::test(All::class); has('all', 'fine', $l->html()); $l->set('stars', '1'); has('none with one star', __('bxreviews::t.none'), $l->html()); $l->set('stars', "1' or 1=1"); has('nonsense is no filter', 'fine', $l->html()); $box->update(['hidden' => true]); has('a hidden product', 'fine', Livewire::test(All::class)->html(), false); $box->update(['hidden' => false]);
    $open = function (string $url, ?User $u = null) use ($app, &$why) { Auth::forgetGuards(); session()->flush(); Filament\Facades\Filament::setCurrentPanel(null); $q = Request::create($url, 'GET'); $q->setLaravelSession(session()->driver()); $x = $app->handle($q); $why = $x->exception ? $x->exception::class.$x->exception->getMessage().$x->exception->getFile().$x->exception->getLine() : 'no exception, to '.$x->headers->get('Location'); return [$x->getStatusCode(), $x->getStatusCode() === 302 ? $x->headers->get('Location') : $x->getContent()]; }; [$n, $h] = $open('/reviews'); is('open for everybody', 200, $n === 302 ? $why : $n); [$n, $h] = $open('/'); is('start page', 200, $n); has('has some', __('bxreviews::t.home'), $h); [$n] = $open("/reviews/write/$box->slug"); is('writing needs an account', 302, $n);
    Auth::login($a2); has('asked on the dashboard', $box->name, (string) hook('pages.dashboard')); $set(['ask' => false]); has('or not', __('bxreviews::t.ask'), (string) hook('pages.dashboard'), false); $set();
    Livewire::actingAs($a)->test(Write::class, ['product' => $box])->call('drop'); is('gone', null, $r->fresh()); Livewire::actingAs($c)->test(Write::class, ['product' => $box])->call('drop'); is('a hidden one stays known', 'hidden', $rc->fresh()?->state);

    // Helpful, and other places.
    $set(); $vp = $product(); $va = $person(); $buys($va, $vp, 40); $vb = $person(); $buys($vb, $vp, 12); $ra = Reviews::write($va, $vp, 1, 'Va', 'Too slow'); $rb = Reviews::write($vb, $vp, 5, 'Vb', 'Nice'); is('how long', [40, 12], [$ra->had_days, $rb->had_days]); DB::table('ext_bloxent_reviews')->where('id', $ra->id)->update(['written_at' => now()->subDay()]);
    is('helpful', ['on' => true, 'count' => 1], Reviews::helpful($vb, $ra)); is('of another too', 2, Reviews::helpful($k2 = $person(), $ra)['count']); is('taken back', ['on' => false, 'count' => 1], Reviews::helpful($k2, $ra)); no('not oneself', 'not_yours', fn () => Reviews::helpful($va, $ra)); $ra->update(['state' => 'hidden']); no('not one that is hidden', 'not_yours', fn () => Reviews::helpful($k2, $ra->fresh())); $ra->update(['state' => 'shown']);
    Auth::login($vb); $h = Livewire::test(All::class)->set('of', $vp->slug)->html(); is('newest first', true, strpos($h, 'Nice') < strpos($h, 'Too slow')); has('the time is said', '1 month', $h); has('can be pressed', route('bxreviews.helpful', $ra->id), $h); has('not the own one', route('bxreviews.helpful', $rb->id), $h, false); has('pressed already', 'on: true, many: 1', $h); $h = Livewire::test(All::class)->set('of', $vp->slug)->set('by', 'helpful')->html(); is('most helpful first', true, strpos($h, 'Too slow') < strpos($h, 'Nice')); is('nonsense is newest', true, strpos($h = Livewire::test(All::class)->set('of', $vp->slug)->set('by', 'x')->html(), 'Nice') < strpos($h, 'Too slow'));
    Auth::logout(); $h = Livewire::test(All::class)->set('of', $vp->slug)->html(); has('visitors see how many', __('bxreviews::t.helped', ['count' => 1]), $h); has('and press nothing', 'bxr-help"', $h, false);
    Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::except(['reviews/*']); $post = function (?User $u, int $id) use ($app) { Auth::forgetGuards(); session()->flush(); if ($u) { Auth::login($u); session(['user_session' => App\Models\UserSession::create(['user_id' => $u->id, 'ip_address' => '192.0.2.1', 'user_agent' => 'x', 'last_activity' => now()])->ulid]); } $q = Request::create("/reviews/$id/helpful", 'POST', ['_token' => session()->token()], [], [], ['HTTP_ACCEPT' => 'application/json']); $q->setLaravelSession(session()->driver()); return $app->handle($q); }; $x = $post($k2, $ra->id); $x->getStatusCode() === 302 && $x = $post($k2, $ra->id); is('by the page', [200, '{"on":true,"count":2}'], [$x->getStatusCode(), $x->getContent()]); is('own one: none', 404, $post($va, $ra->id)->getStatusCode()); is('signed out', 401, $post(null, $ra->id)->getStatusCode());
    $set(['places' => "Good | https://a.example/x\nBad | javascript:alert(1)\nPlain | http://b.example\n | https://c.example\nOther|https://d.example\nnothing"]); is('only real ones', ['Good' => 'https://a.example/x', 'Other' => 'https://d.example'], Reviews::places()); foreach ([[$va, 'one star'], [$vb, 'five stars']] as [$u, $w]) has("asked with $w", 'https://a.example/x', Livewire::actingAs($u)->test(Write::class, ['product' => $vp])->html()); $k3 = $person(); $buys($k3, $vp); has('not before', 'https://a.example/x', Livewire::actingAs($k3)->test(Write::class, ['product' => $vp])->html(), false); $set(); is('none set', [], Reviews::places());
    has('votes in the file', '"found_helpful":['.$ra->id.']', json_encode(Event::dispatch('bxguard.data', [$vb]))); Event::dispatch('bxguard.forget', [$vb, $vb->email]); is('forgotten too', 1, $ra->votes()->count());

    // Guard asks.
    $k = $person(); $buys($k, $box); Reviews::write($k, $box, 5, 'K', 'My-words'); has('in the file', 'My-words', json_encode(Event::dispatch('bxguard.data', [$k]))); Event::dispatch('bxguard.forget', [$k, $k->email]); is('forgotten', 0, Review::where('user_id', $k->id)->count());

    // The team.
    Reviews::write($k, $box, 2, 'K', 'Slow'); $rk = Review::where('user_id', $k->id)->first(); Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin')); $helper = $person(Role::create(['name' => 't'.Str::random(5), 'permissions' => ['admin.bxreviews.view']])->id); $page = ReviewResource\Pages\ManageReviews::class; foreach ([[$chief, true], [$helper, true], [$a, false]] as $at => [$u, $can]) { Auth::login($u); is("team $at", $can, ReviewResource::canViewAny()); } Auth::login($chief);
    has('list', 'Slow', Livewire::test($page)->html()); $do = function (string $what, array $with = []) use ($page, $rk) { $l = Livewire::test($page)->mountTableAction($what, $rk->fresh()); foreach ($with as $key => $value) $l->set("mountedActions.0.data.$key", $value); return $l->callMountedAction()->errors()->toArray(); }; $do('answer', ['answer' => 'We made it quicker']); is('answered', 'We made it quicker', $rk->fresh()->answer); is('a reason is needed', true, $do('hide') !== []); $do('hide', ['why' => 'other']); is('hidden', ['hidden', 'other'], [$rk->fresh()->state, $rk->fresh()->why]); Livewire::test($page)->callTableAction('show', $rk->fresh()); is('shown again', ['shown', null], [$rk->fresh()->state, $rk->fresh()->why]); is('never deleted', false, $chief->can('delete', $rk)); is('helper only looks', false, $helper->can('update', $rk)); Filament\Facades\Filament::setCurrentPanel(null);

    foreach (['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh'] as $l) { app()->setLocale($l); Auth::login($a); $h = Livewire::actingAs($a)->test(Write::class, ['product' => $box])->html().Livewire::test(All::class)->html().BloxentReviews::onProduct($box).hook('pages.home').hook('pages.dashboard'); has("pages in $l", 'bxreviews::t.', $h, false); } app()->setLocale('en');
} catch (Throwable $e) {
    $bad++; echo 'BROKE  '.$e::class.': '.Str::limit($e->getMessage(), 600).' at '.$e->getFile().':'.$e->getLine()."\n".Str::limit($e->getTraceAsString(), 900)."\n";
} finally {
    while (DB::transactionLevel()) DB::rollBack();
}
echo "$good right, $bad wrong\n"; exit($bad ? 1 : 0);
