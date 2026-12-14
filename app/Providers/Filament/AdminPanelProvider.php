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
                    <img src="'.e(asset('brand/nasi-darurat.svg')).'" alt="Nasi Darurat">
                    <span class="nd-brand-text">Nasi Darurat</span>
                </div>
            '))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('brand/nasi-darurat.svg'))
            ->colors([
                'primary' => Color::hex('#00668F'),
                'warning' => Color::hex('#00668F'),
            ])
            ->font('Inter')
            ->topbar(false)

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
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('admin-quota-notifications'))

            ->renderHook(PanelsRenderHook::CONTENT_BEFORE, fn () => view('admin-menu-toggle'))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_END, fn () => view('admin-sidebar-account'))

            // Tombol Logout di dasar sidebar
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_END, fn () => $this->logoutBlock())

            // Tombol "Kembali ke Penyaluran" di atas judul (form Ubah & Buat penyaluran)
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                fn () => view('admin-distributions-back'),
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
                        \App\Filament\Pages\Shipping::getRouteName(),
                        \App\Filament\Pages\ReceiptReview::getRouteName(),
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

    /** Tombol Logout di dasar sidebar + modal konfirmasi (inline, tanpa file view tambahan). */
    private function logoutBlock(): HtmlString
    {
        $html = <<<'HTML'
<style>
    .fi-sidebar-nav { display:flex !important; flex-direction:column; min-height:0; }
    .ndl { position:sticky; bottom:0; z-index:5; background:#fbf8f1; padding:.75rem 0 .25rem; font-family:'Inter',system-ui,sans-serif; }
    .ndl-btn { width:100%; min-height:2.6rem; border:0; border-radius:10px; padding:.55rem .9rem; display:flex; align-items:center; justify-content:center; gap:.55rem; cursor:pointer; background:#fde9e7; color:#a42922; font:inherit; font-size:.85rem; font-weight:700; transition:filter .15s, transform .15s; }
    .ndl-btn:hover { filter:brightness(.96); }
    .ndl-btn:active { transform:scale(.98); }
    .ndl-btn:focus-visible { outline:3px solid #f5e26b; outline-offset:2px; }
    .ndl-btn svg { width:1.15rem; height:1.15rem; flex:none; }
    .ndl-back { position:fixed; z-index:70; inset:0; display:grid; place-items:center; padding:20px; background:rgba(14,33,31,.48); backdrop-filter:blur(2px); font-family:'Inter',system-ui,sans-serif; }
    .ndl-modal { width:min(100%,420px); padding:25px; border-radius:20px; background:#fff; box-shadow:0 25px 70px #10241f40; color:#1d302f; }
    .ndl-modal h3 { margin:0; font-size:18px; font-weight:700; }
    .ndl-modal p { margin:8px 0 0; color:#63716c; font-size:13px; line-height:1.6; }
    .ndl-act { display:flex; justify-content:flex-end; gap:9px; margin-top:22px; }
    .ndl-act button { border:0; border-radius:10px; min-height:40px; padding:9px 16px; cursor:pointer; font:inherit; font-size:13px; font-weight:700; }
    .ndl-act .gh { background:#f4f3ee; color:#53645e; }
    .ndl-act .dg { background:#fde9e7; color:#a42922; }
    .ndl-act button:hover { filter:brightness(.96); }
    [x-cloak] { display:none !important; }
</style>

<div class="ndl" x-data="{ open: false }">
    <button type="button" class="ndl-btn" title="Logout" aria-label="Logout" x-on:click="open = true">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
        <span x-show="$store.sidebar?.isOpen ?? true" x-cloak>Logout</span>
    </button>

    <template x-teleport="body">
        <div class="ndl-back" x-show="open" x-cloak x-on:keydown.escape.window="open = false" x-on:click.self="open = false">
            <div class="ndl-modal" role="dialog" aria-modal="true" aria-labelledby="ndl-title">
                <h3 id="ndl-title">Keluar dari akun?</h3>
                <p>Anda perlu masuk kembali untuk mengakses panel Super Admin.</p>
                <div class="ndl-act">
                    <button type="button" class="gh" x-on:click="open = false">Batal</button>
                    <form method="POST" action="{{ROUTE}}">
                        {{CSRF}}
                        <button type="submit" class="dg">Ya, Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
HTML;

        return new HtmlString(str_replace(
            ['{{ROUTE}}', '{{CSRF}}'],
            [route('filament.admin.auth.logout'), csrf_field()->toHtml()],
            $html,
        ));
    }
}
