<?php namespace NiaInteractive\Academy\Classes;

use RainLab\User\Models\User;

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
}
