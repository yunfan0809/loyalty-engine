<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Local demo only. Each session is isolated and intentionally disposable.
Route::post('/session', function () {
    $user = User::create(['name' => 'Demo', 'email' => Str::uuid().'@example.invalid', 'password' => Str::random(48)]);

    return ['token' => $user->createToken('demo', ['*'], now()->addHours(4))->plainTextToken];
})->middleware('throttle:30,1');

use App\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/wallet', function (Request $r) {
        $state = DB::table('wallets')->where('user_id', $r->user()->id)->value('state');

        return $state ? json_decode($state, true) : Wallet::INITIAL;
    });
    Route::post('/orders', function (Request $r) {
        $cmd = $r->validate(['action' => 'required|in:pay,refund', 'id' => ['required', 'regex:/^T[0-9]{1,8}$/D'], 'day' => 'required|integer|between:5,50',
            'price' => 'exclude_unless:action,pay|required|integer|between:1,100000', 'coupon' => 'exclude_unless:action,pay|required|integer|between:0,100000', 'points' => 'exclude_unless:action,pay|required|integer|between:0,230']);
        foreach (['day', 'price', 'coupon', 'points'] as $k) {
            if (isset($cmd[$k])) {
                $cmd[$k] = (int) $cmd[$k];
            }
        }

        return DB::transaction(function () use ($r, $cmd) {
            $uid = $r->user()->id;
            DB::table('users')->where('id', $uid)->lockForUpdate()->first();
            $state = DB::table('wallets')->where('user_id', $uid)->value('state');
            $next = Wallet::apply($state ? json_decode($state, true) : Wallet::INITIAL, $cmd);
            DB::table('wallets')->updateOrInsert(['user_id' => $uid], ['state' => json_encode($next, JSON_THROW_ON_ERROR)]);

            return $next;
        }, 3);
    });
});
