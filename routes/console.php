<?php

use App\Models\Order;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [Order::class]])->monthly();
Schedule::command('auth:clear-resets')->daily();
