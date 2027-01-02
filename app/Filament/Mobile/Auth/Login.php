<?php

namespace App\Filament\Mobile\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Component;

/**
 * The phone always stays signed in, so there is no "remember me" checkbox.
 */
class Login extends BaseLogin
{
    protected function getRememberFormComponent(): Component
    {
        return Hidden::make('remember')->default(true);
    }
}
