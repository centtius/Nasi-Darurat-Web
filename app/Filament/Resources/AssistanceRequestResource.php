<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssistanceRequestResource\Pages;
use App\Models\AssistanceRequest;
use App\Support\OperationalAlerts as OA;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Support\Colors\Color;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Daftar permintaan bantuan untuk admin: hanya lihat.
 * Keputusan (setuju / tolak) dibuat lewat halaman tinjauan, bukan dengan mengubah baris di sini.
 */
class AssistanceRequestResource extends Resource
{
    protected static ?string $model = AssistanceRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';
    protected static ?string $navigationLabel = 'Permintaan Bantuan';
    protected static ?string $navigationGroup = 'Manajemen Penyaluran';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Permintaan';
    protected static ?string $pluralModelLabel = 'Permintaan Bantuan';

    private const STATUSES = ['pending', 'approved', 'processing', 'dispatched', 'completed', 'rejected', 'cancelled'];
    private const TYPES = ['food', 'staples', 'money'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = static::getModel()::query()->where('status', 'pending')->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /**
     * Warna badge. Kuning memakai palet Amber (bukan "warning" butter milik brand)
     * supaya teksnya tetap terbaca di atas latar kuning muda.
     */
    private static function tone(?string $status): string|array
    {
        return match (OA::status($status)[1]) {
            'yellow' => Color::Amber,
            'blue'   => 'info',
            'red'    => 'danger',
            'green'  => 'success',
            default  => 'gray',
        };
    }

    private static function rupiah($v): string
    {
        return $v ? 'Rp ' . number_format((float) $v, 0, ',', '.') : '—';
    }

    /** Ubah nilai mentah seperti "external_delivery" jadi teks yang enak dibaca. */
    private static function methodLabel(?string $method): string
    {
        if (! $method) {
            return '—';
        }

        return match ($method) {
            'external_delivery' => 'Diantar kurir',
            'self_pickup', 'pickup' => 'Diambil sendiri',
            'ranger_delivery', 'ranger' => 'Diantar relawan',
            'bank_transfer', 'transfer' => 'Transfer bank',
            'cash' => 'Tunai',
            default => Str::headline($method),
        };
    }

    /** Kanal pembayaran: "e_wallet" -> "E-Wallet". */
    private static function channelLabel(?string $channel): string
    {
        if (! $channel) {
            return '—';
        }

        return match ($channel) {
            'e_wallet', 'ewallet' => 'E-Wallet',
            'bank_transfer', 'bank' => 'Transfer Bank',
            default => Str::headline($channel),
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y, H.i')->timezone(OA::TZ)
                    ->sortable(),
                Tables\Columns\TextColumn::make('recipient_name')
                    ->label('Penerima')
                    ->description(fn ($record) => $record->contact_phone)
                    ->searchable(['recipient_name', 'contact_phone']),
                Tables\Columns\TextColumn::make('assistance_type')
                    ->label('Jenis')
                    ->badge()->color('gray')
                    ->formatStateUsing(fn ($state) => OA::typeLabel($state)),
                Tables\Columns\TextColumn::make('need_description')
                    ->label('Kebutuhan')
                    ->limit(48)->tooltip(fn ($record) => $record->need_description)
                    ->wrap(),
                Tables\Columns\TextColumn::make('requested_amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => static::rupiah($state))
                    ->alignEnd()->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => OA::status($state)[0])
                    ->color(fn ($state) => static::tone($state)),
                Tables\Columns\TextColumn::make('quota_month')
                    ->label('Jatah Bulanan')
                    ->formatStateUsing(fn ($state) => $state ? 'Terhitung' : '—')
                    ->description(fn ($record) => $record->quota_month ? OA::fmt($record->quota_month, 'F Y') : null)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(self::STATUSES)->mapWithKeys(fn ($s) => [$s => OA::status($s)[0]])->all()),
                Tables\Filters\SelectFilter::make('assistance_type')
                    ->label('Jenis Bantuan')
                    ->options(collect(self::TYPES)->mapWithKeys(fn ($t) => [$t => OA::typeLabel($t)])->all()),
                // Sumber yang sama dengan kartu dashboard dan halaman Tinjau Batas Kuota.
                Tables\Filters\Filter::make('over_quota')
                    ->label('Melebihi batas bulan ini (menunggu admin)')
                    ->query(fn (Builder $q) => $q
                        ->whereIn('user_id', array_map(fn ($r) => (int) $r->user_id, OA::quotaUsers()))
                        ->where('assistance_type', '<>', 'staples')
                        ->whereIn('status', ['pending', 'approved'])
                        ->whereNull('quota_month')
                        ->whereNull('cancelled_at')
                        ->whereNotExists(fn ($review) => $review->selectRaw('1')
                            ->from('assistance_reviews as reserved_review')
                            ->whereColumn('reserved_review.request_id', 'assistance_requests.id')
                            ->where('reserved_review.is_current', true)
                            ->where('reserved_review.review_type', 'normal')
                            ->where('reserved_review.decision', 'approved'))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Detail'),
            ])
            ->bulkActions([])
            ->emptyStateHeading('Belum ada permintaan bantuan');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Ringkasan')
                ->icon('heroicon-o-document-text')
                ->columns(3)
                ->schema([
                    TextEntry::make('recipient_name')->label('Penerima')
                        ->weight('bold')->size(TextEntry\TextEntrySize::Large),
                    TextEntry::make('contact_phone')->label('Kontak')->placeholder('—'),
                    TextEntry::make('created_at')->label('Diajukan')
                        ->dateTime('d F Y, H.i')->timezone(OA::TZ),

                    TextEntry::make('assistance_type')->label('Jenis Bantuan')
                        ->badge()->color('primary')
                        ->formatStateUsing(fn ($state) => OA::typeLabel($state)),
                    TextEntry::make('status')->label('Status')
                        ->badge()->size(TextEntry\TextEntrySize::Medium)
                        ->formatStateUsing(fn ($state) => OA::status($state)[0])
                        ->color(fn ($state) => static::tone($state)),
                    // state() dipakai agar tidak kosong ketika nilainya null.
                    TextEntry::make('quota_month')->label('Jatah Bulanan')
                        ->state(fn ($record) => $record->quota_month
                            ? 'Terhitung ' . OA::fmt($record->quota_month, 'F Y')
                            : 'Belum dihitung'),

                    TextEntry::make('need_description')->label('Kebutuhan')->columnSpanFull(),
                    TextEntry::make('reason')->label('Alasan')->placeholder('—')->columnSpanFull(),
                ]),

            Section::make('Pengiriman')
                ->icon('heroicon-o-truck')
                ->columns(2)
                ->schema([
                    TextEntry::make('fulfillment_method')->label('Metode')
                        ->formatStateUsing(fn ($state) => static::methodLabel($state))
                        ->placeholder('—'),
                    TextEntry::make('delivery_address')->label('Alamat Pengiriman')->placeholder('—'),
                    TextEntry::make('latitude')->label('Latitude')->placeholder('Belum ditambahkan'),
                    TextEntry::make('longitude')->label('Longitude')->placeholder('Belum ditambahkan'),
                ]),

            Section::make('Rekening Penerima')
                ->icon('heroicon-o-banknotes')
                ->columns(2)
                ->visible(fn ($record) => $record->assistance_type === 'money')
                ->schema([
                    TextEntry::make('requested_amount')->label('Nominal')
                        ->formatStateUsing(fn ($state) => static::rupiah($state)),
                    TextEntry::make('recipient_payment_channel')->label('Kanal')
                        ->formatStateUsing(fn ($state) => static::channelLabel($state))->placeholder('—'),
                    TextEntry::make('recipient_payment_provider')->label('Bank / Penyedia')->placeholder('—'),
                    TextEntry::make('recipient_account_number')->label('Nomor Rekening')->placeholder('—'),
                    TextEntry::make('recipient_account_name')->label('Atas Nama')->placeholder('—'),
                ]),

            Section::make('Pembatalan')
                ->icon('heroicon-o-x-circle')
                ->columns(2)
                ->visible(fn ($record) => $record->cancelled_at !== null)
                ->schema([
                    TextEntry::make('cancelled_at')->label('Dibatalkan')
                        ->dateTime('d F Y, H.i')->timezone(OA::TZ),
                    TextEntry::make('cancellation_reason')->label('Alasan')->placeholder('—'),
                ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssistanceRequests::route('/'),
            'view'  => Pages\ViewAssistanceRequest::route('/{record}'),
        ];
    }
}
