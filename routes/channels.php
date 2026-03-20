<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('csv-export.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});