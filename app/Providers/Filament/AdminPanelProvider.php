<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Auth\Login;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;
use Filament\View\PanelsRenderHook;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageUsers;
use App\Filament\Pages\ManageDonors;
use App\Filament\Resources\DonorApplicationResource;
use App\Filament\Pages\ManageDistributions;
use App\Filament\Pages\ManageMessages;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->passwordReset()
            ->brandName('Nasi Darurat')
            ->colors([
                'primary' => Color::hex('#00668F'),
                'warning' => Color::hex('#F5E26B'),
            ])
            ->font('Inter')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->darkMode(false)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('admin-theme'))
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                $items = Dashboard::getNavigationItems();

                $items[] = NavigationItem::make('Manajemen Pengguna')
                    ->icon('heroicon-o-users')
                    ->url(fn () => ManageUsers::getUrl())
                    ->isActiveWhen(fn () => request()->routeIs(
                        ManageUsers::getRouteName() . '*',
                        'filament.admin.resources.users.*',
                    ));

                // Manajemen Donatur: halaman custom ManageDonors (daftar + profil).
                // Tetap menyala juga saat membuka resource pendaftaran donatur.
                $items[] = NavigationItem::make('Manajemen Donatur')
                    ->icon('heroicon-o-heart')
                    ->url(fn () => ManageDonors::getUrl())
                    ->isActiveWhen(fn () => request()->routeIs(
                        ManageDonors::getRouteName() . '*',
                        DonorApplicationResource::getRouteBaseName() . '.*',
                    ));

                // Manajemen Penyaluran: halaman custom ManageDistributions (daftar penyaluran).
                // Tetap menyala juga saat membuka form Buat/Ubah resource penyaluran.
                $items[] = NavigationItem::make('Manajemen Penyaluran')
                    ->icon('heroicon-o-truck')
                    ->url(fn () => ManageDistributions::getUrl())
                    ->isActiveWhen(fn () => request()->routeIs(
                        ManageDistributions::getRouteName() . '*',
                        'filament.admin.resources.distributions.*',
                    ));

                return $builder->items([
                    ...$items,
                    // Laporan: belum dibuat (placeholder).
                    NavigationItem::make('Laporan')->icon('heroicon-o-chart-bar')->url('#'),
                    // Pesan: halaman custom ManageMessages (Pusat Pesan & Koordinasi).
                    NavigationItem::make('Pesan')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->url(fn () => ManageMessages::getUrl())
                        ->isActiveWhen(fn () => request()->routeIs(ManageMessages::getRouteName() . '*')),
                    NavigationItem::make('Pengaturan')->icon('heroicon-o-cog-6-tooth')->url('#'),
                ]);
            });
    }
}