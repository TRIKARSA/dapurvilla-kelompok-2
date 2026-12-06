<?php

namespace App\Filament\Auth\Pages;

use Filament\Auth\Pages\Login as BaseLogin;

class AdminLogin extends BaseLogin
{
    protected static string $layout = 'filament.auth.admin-layout';

    protected string $view = 'filament.auth.admin-login';

    public function mount(): void
    {
        if (\Filament\Facades\Filament::auth()->check()) {
            $this->redirect('/admin');

            return;
        }

        $this->redirectRoute('login');
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): ?string
    {
        return null;
    }

    public function getSubHeading(): ?string
    {
        return null;
    }

    protected function getEmailFormComponent(): \Filament\Schemas\Components\Component
    {
        return parent::getEmailFormComponent()
            ->extraInputAttributes([
                'class' => 'rounded-md! border-brand-border! bg-white! px-3.5! py-3! text-brand-body! shadow-none! focus:border-brand-green-dark! focus:ring-2! focus:ring-brand-green/20!',
            ], merge: true);
    }

    protected function getPasswordFormComponent(): \Filament\Schemas\Components\Component
    {
        return parent::getPasswordFormComponent()
            ->extraInputAttributes([
                'class' => 'rounded-md! border-brand-border! bg-white! px-3.5! py-3! text-brand-body! shadow-none! focus:border-brand-green-dark! focus:ring-2! focus:ring-brand-green/20!',
            ], merge: true);
    }
}
