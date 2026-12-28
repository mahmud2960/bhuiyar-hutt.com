<?php

namespace App\Support;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class CartIdentity
{
    public static function token(Request $request): string
    {
        $token = $request->header('X-Cart-Token');

        // Guest tokens must be 64 hexadecimal characters.
        if (
            !is_string($token) ||
            !preg_match('/^[a-f0-9]{64}$/', $token)
        ) {
            throw ValidationException::withMessages([
                'cart_token' => [
                    'A valid guest cart token is required.'
                ],
            ]);
        }

        return $token;
    }

    public static function query(Request $request): Builder
    {
        $token = self::token($request);

        return Cart::query()
            ->where('cart_token', $token)
            ->whereNull('user_id');
    }
}
