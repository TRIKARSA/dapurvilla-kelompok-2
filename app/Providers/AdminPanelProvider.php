<?php
namespace App\Providers;

use App\Filament\Auth\Pages\AdminLogin;
use App\Http\Middleware\RequireTwoFactor;
use Filament\Actions\Action;
use Filament\Http\Middleware\{Authenticate,AuthenticateSession,DisableBladeIconComponents,DispatchServingFilamentEvent};
use App\Filament\Pages\Dashboard;
use Filament\{Panel,PanelProvider};
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\{AddQueuedCookiesToResponse,EncryptCookies};
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')->login(AdminLogin::class)->authGuard('admin')->brandName('Dapur Villa')
            ->colors(['primary' => Color::hex('#526944')])
            ->viteTheme('resources/css/admin.css')->darkMode(false)
            ->brandLogo(fn () => view('filament.brand'))->brandLogoHeight('2.5rem')
            ->font('DM Sans')->sidebarWidth('13rem')
            ->userMenuItems([
                Action::make('security')->label('Keamanan akun')->icon('heroicon-o-shield-check')
                    ->url(fn () => route('admin.security')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([Dashboard::class])
            ->middleware([EncryptCookies::class,AddQueuedCookiesToResponse::class,StartSession::class,
                AuthenticateSession::class,ShareErrorsFromSession::class,VerifyCsrfToken::class,
                SubstituteBindings::class,DisableBladeIconComponents::class,DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class])
            ->authMiddleware([RequireTwoFactor::class.':admin'])
            ->persistentMiddleware([RequireTwoFactor::class]);
    }
}
