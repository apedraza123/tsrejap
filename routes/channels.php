<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// (Opcional) Si algún día lo vuelves PrivateChannel, aquí autorizarías
Broadcast::channel('fichas', function ($user) {
    return $user->hasRole('Administrador') || $user->hasRole('Operador');
});
