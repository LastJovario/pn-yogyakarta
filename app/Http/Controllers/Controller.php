<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Ambil pengguna terautentikasi sebagai instance App\Models\User.
     */
    protected function authUser(): User
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        return $user;
    }
}
