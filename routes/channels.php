<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\SupportTicket;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('support.{ticketId}', function ($user, $ticketId) {
    $ticket = SupportTicket::find($ticketId);
    
    if (!$ticket) {
        return false;
    }

    return $user->hasAnyRole(['Administrador', 'Suporte'])
        || ($user->hasVerifiedEmail() && $ticket->belongsToEmail($user->email));
});
