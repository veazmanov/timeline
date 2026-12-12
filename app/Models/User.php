<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['email'];

    protected $hidden = ['login_token', 'remember_token'];

    /** Only these addresses can sign in (TIMELINE_EDITORS in .env, comma-separated). */
    public static function isEditor(string $email): bool
    {
        return in_array(strtolower(trim($email)), config('timeline.editors'), true);
    }
}
