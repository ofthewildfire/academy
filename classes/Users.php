<?php namespace NiaInteractive\Academy\Classes;

use RainLab\User\Models\User;
use Illuminate\Support\Facades\Auth;

class Users
{
    public static function options()
    {
        $options = [];

        foreach (User::orderBy('email')->get() as $user) {
            $options[$user->id] = static::describe($user);
        }

        return $options;
    }

    public static function label($userId)
    {
        $user = User::find($userId);

        return $user ? static::describe($user) : 'User ' . $userId . ' (not found)';
    }

    protected static function describe($user)
    {
        return trim(trim($user->first_name . ' ' . $user->last_name) . ' (' . $user->email . ')');
    }

    public static function currentId()
    {
        return Auth::id();
    }

    public static function currentName()
    {
        $user = Auth::user();

        if (!$user) {
            return null;
        }

        return $user->first_name ?: $user->email;
    }

    public static function currentAvatarPath()
    {
        $user = Auth::user();

        return ($user && $user->avatar) ? $user->avatar->path : null;
    }

    public static function exists($userId)
    {
        return User::whereKey($userId)->exists();
    }
}
