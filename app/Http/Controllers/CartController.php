<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('carts.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Cart $cart): View
    {
        $this->authorize('view', $cart);

        return view('carts.show', [
            'cart' => $cart,
        ]);
    }
}
