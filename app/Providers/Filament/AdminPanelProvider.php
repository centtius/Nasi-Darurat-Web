<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageDistributions;
use App\Filament\Pages\ManageDonors;
use App\Filament\Pages\ManageMessages;
use App\Filament\Pages\ManageUsers;
use App\Filament\Pages\Reports;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Auth\Login;
use App\Filament\Resources\DistributionResource\Pages\CreateDistribution;
use App\Filament\Resources\DistributionResource\Pages\EditDistribution;
use App\Filament\Resources\DonorApplicationResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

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
            ->brandLogo(fn () => new HtmlString('
                <div class="nd-brand">
                    <img src="https://res.cloudinary.com/uklf3y6w/image/upload/v1793025807/nasi-darurat-ikon-biru.svg" alt="Nasi Darurat">
                    <span class="nd-brand-text">Nasi Darurat</span>
                </div>
            '))
            ->brandLogoHeight('2.5rem')
            ->colors([
                'primary' => Color::hex('#00668F'),
                'warning' => Color::hex('#00668F'),
            ])
            ->font('Inter')

            // Sidebar bisa ciut (ikon saja) dan dilebarkan lagi
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('18rem')
            ->collapsedSidebarWidth('5rem')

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

            // CSS & JS tema ada di resources/views/admin-theme.blade.php
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('admin-theme'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('firebase-realtime'))

            // Tombol "Kembali ke Penyaluran" di atas judul (form Ubah & Buat penyaluran)
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                fn () => view('admin.distribution-back'),
                scopes: [EditDistribution::class, CreateDistribution::class],
            )

            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                $items = Dashboard::getNavigationItems();

                $items[] = NavigationItem::make('Manajemen Pengguna')
                    ->icon('heroicon-o-users')
                    ->url(fn () => ManageUsers::getUrl())
                    ->isActiveWhen(fn () => request()->routeIs(
                        ManageUsers::getRouteName().'*',
                        'filament.admin.resources.users.*',
                    ));

                // Tetap menyala juga saat membuka resource pendaftaran donatur.
                $items[] = NavigationItem::make('Manajemen Donatur')
                    ->icon('heroicon-o-heart')
                    ->url(fn () => ManageDonors::getUrl())
                    ->isActiveWhen(fn () => request()->routeIs(
                        ManageDonors::getRouteName().'*',
                        DonorApplicationResource::getRouteBaseName().'.*',
                    ));

                // Tetap menyala juga saat membuka form Buat/Ubah resource penyaluran.
                $items[] = NavigationItem::make('Manajemen Penyaluran')
                    ->icon('heroicon-o-truck')
                    ->url(fn () => ManageDistributions::getUrl())
                    ->isActiveWhen(fn () => request()->routeIs(
                        ManageDistributions::getRouteName().'*',
                        'filament.admin.resources.distributions.*',
                    ));

                return $builder->items([
                    ...$items,
                    NavigationItem::make('Laporan')
                        ->icon('heroicon-o-chart-bar')
                        ->url(fn () => Reports::getUrl())
                        ->isActiveWhen(fn () => request()->routeIs(Reports::getRouteName().'*')),
                    NavigationItem::make('Pesan')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->url(fn () => ManageMessages::getUrl())
                        ->isActiveWhen(fn () => request()->routeIs(ManageMessages::getRouteName())),
                    NavigationItem::make('Pengaturan')
                        ->icon('heroicon-o-cog-6-tooth')
                        ->url(fn () => Settings::getUrl())
                        ->isActiveWhen(fn () => request()->routeIs(Settings::getRouteName().'*')),
                ]);
            });
    }
}