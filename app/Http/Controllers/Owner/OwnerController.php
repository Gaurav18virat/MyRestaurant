<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;

abstract class OwnerController extends Controller
{
    /** The logged-in owner's restaurant. Every owner query is scoped through this. */
    protected function restaurant(): Restaurant
    {
        return request()->attributes->get('restaurant') ?? request()->user()->restaurant;
    }

    protected function respond(string $message, array $data = [], ?string $redirect = null)
    {
        if (request()->expectsJson()) {
            return response()->json(['message' => $message] + $data);
        }

        return ($redirect ? redirect($redirect) : back())->with('success', $message);
    }
}
