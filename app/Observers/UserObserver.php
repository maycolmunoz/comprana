<?php

namespace App\Observers;

use App\Models\User;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        $user->carts()->createMany(
            collect(range(1, 8))
                ->map(fn (int $number): array => [
                    'name' => 'Carrito '.$number,
                    'active' => $number === 1,
                ])
                ->all()
        );
    }
}
