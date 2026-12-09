<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DistributionResource\Pages;
use App\Models\AssistanceRequest;
use App\Models\Distribution;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class DistributionResource extends Resource
{
    protected static ?string $model = Distribution::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Penyaluran';

    protected static ?string $navigationGroup = 'Manajemen Penyaluran';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Penyaluran';

    protected static ?string $pluralModelLabel = 'Penyaluran';

    /** Semua permintaan yang layak dibuatkan penyaluran (query asli, tidak diubah). */
    public static function eligibleRequests(): Builder
    {
        return AssistanceRequest::active()->whereNull('cancelled_at')
            ->where(fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('status', 'pending')->whereDoesntHave('currentReview'))
                ->orWhere(fn (Builder $q) => $q->where('status', 'approved')
                    ->whereHas('currentReview', fn (Builder $q) => $q->where('decision', 'approved')->where('approved_budget', '>', 0))))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('distributions')->whereColumn('distributions.request_id', 'assistance_requests.id'));
    }

    /** Khusus halaman Buat Penyaluran: hanya bantuan barang (sembako), bukan uang/transfer. */
    public static function packageRequests(): Builder
    {
        return static::eligibleRequests()
            ->whereNotIn('assistance_type', ['money', 'cash'])
            ->where(fn (Builder $q) => $q->whereNull('fulfillment_method')->orWhere('fulfillment_method', '!=', 'transfer'));
    }

    public static function requestLabel($request): string
    {
        return $request->recipient_name.' — '.Str::limit($request->need_description, 55).' (#'.$request->id.')';
    }

    public static function methodLabel(?string $method): string
    {
        return match ($method) {
            'external_delivery' => 'Pengiriman Eksternal (Biteship)', 'ranger' => 'Diantar Ranger',
            'transfer' => 'Transfer', default => 'Belum dipilih',
        };
    }

    public static function form(Form $form): Form
    {
        $selected = fn (Forms\Get $get) => AssistanceRequest::with('currentReview')->find($get('request_id'));

        $isExternal = fn (Forms\Get $get): bool => $selected($get)?->fulfillment_method === 'external_delivery';

        // Opsi & pencarian permintaan dipakai di kedua mode, jadi dibuat sekali.
        $requestSelect = fn (bool $disabledOnEdit) => Forms\Components\Select::make('request_id')->label('Permintaan bantuan')
            ->required()->searchable()->live()
            ->disabled(fn (string $operation) => $disabledOnEdit && $operation === 'edit')
            ->options(fn () => static::packageRequests()->latest('created_at')->limit(30)->get()->mapWithKeys(fn ($r) => [$r->id => static::requestLabel($r)])->all())
            ->getSearchResultsUsing(fn (string $search) => static::packageRequests()->where(function ($q) use ($search) {
                $q->where('recipient_name', 'like', '%'.$search.'%')->orWhere('need_description', 'like', '%'.$search.'%');
            })->limit(30)->get()->mapWithKeys(fn ($r) => [$r->id => static::requestLabel($r)])->all())
            ->getOptionLabelUsing(fn ($value) => ($r = AssistanceRequest::find($value)) ? static::requestLabel($r) : null)
            ->afterStateUpdated(function ($state, Forms\Set $set) {
                $request = AssistanceRequest::find($state);
                $set('shipping_fee', 0);
                // Sesuaikan nama kolom kode pos penerima dengan tabel assistance_requests kamu.
                $set('destination_postal_code', $request?->delivery_postal_code);
            })
            ->columnSpanFull();

        return $form->schema([

            // =====================================================================
            // CREATE: khusus paket sembako (tanpa nominal bantuan & biaya transfer)
            // =====================================================================
            Forms\Components\Section::make()
                ->visibleOn('create')
                ->columns(1)
                ->schema([
                    $requestSelect(false)
                        ->helperText('Hanya permintaan bantuan barang (sembako). Bantuan uang diatur lewat alur transfer.'),

                    Forms\Components\Placeholder::make('recipient_info')->hiddenLabel()
                        ->content(function (Forms\Get $get) use ($selected) {
                            $r = $selected($get);

                            return $r
                                ? new HtmlString('<div style="font-weight:600">'.e($r->recipient_name).'</div><div>'.e($r->delivery_address).'</div>')
                                : 'Pilih permintaan terlebih dahulu.';
                        }),

                    // Kolom Biteship: hanya untuk metode pengiriman eksternal.
                    Forms\Components\TextInput::make('sender_name')->label('Nama pengirim')
                        ->required()->dehydrated(false)->visible($isExternal),
                    Forms\Components\TextInput::make('sender_phone')->label('Telepon pengirim')
                        ->tel()->required()->dehydrated(false)->visible($isExternal),
                    Forms\Components\TextInput::make('pickup_address')->label('Alamat penjemputan')
                        ->required()->dehydrated(false)->visible($isExternal),
                    Forms\Components\TextInput::make('origin_postal_code')->label('Kode pos asal')
                        ->required()->maxLength(5)->dehydrated(false)->visible($isExternal),
                    Forms\Components\TextInput::make('destination_postal_code')->label('Kode pos penerima')
                        ->required()->maxLength(5)->dehydrated(false)->visible($isExternal),
                    Forms\Components\TextInput::make('weight_grams')->label('Berat paket (gram)')
                        ->numeric()->minValue(1)->required()->dehydrated(false)->visible($isExternal),

                    // Diantar Ranger: hanya biaya pengiriman.
                    Forms\Components\TextInput::make('shipping_fee')->label('Biaya pengiriman')->prefix('Rp')
                        ->numeric()->minValue(0)->default(0)
                        ->visible(fn (Forms\Get $get) => $selected($get)?->fulfillment_method === 'ranger'),
                ]),

            // =====================================================================
            // EDIT: tampilan lama (tidak diubah)
            // =====================================================================
            Forms\Components\Section::make('Pengajuan bantuan')
                ->visibleOn('edit')
                ->columns(2)
                ->schema([
                    $requestSelect(true)
                        ->helperText('Permintaan langsung dapat diatur tanpa persetujuan terpisah. Pengajuan di atas kuota tetap melalui tinjauan batas permintaan.'),
                    Forms\Components\Placeholder::make('recipient')->label('Penerima dan kontak')
                        ->content(fn (Forms\Get $get) => ($r = $selected($get)) ? $r->recipient_name.' · '.$r->contact_phone : 'Pilih pengajuan terlebih dahulu.'),
                    Forms\Components\Placeholder::make('destination')->label('Tujuan bantuan')
                        ->content(fn (Forms\Get $get) => $selected($get)?->delivery_address ?: 'Sesuai rekening tujuan pengajuan untuk bantuan transfer.'),
                    Forms\Components\Placeholder::make('method')->label('Metode penyaluran')
                        ->content(fn (Forms\Get $get) => static::methodLabel($selected($get)?->fulfillment_method)),
                    Forms\Components\Placeholder::make('review')->label('Alur permintaan')
                        ->content(fn (Forms\Get $get) => $selected($get)?->currentReview?->decision === 'approved' ? 'Alokasi tercatat; siap diatur penyalurannya.' : ($selected($get) ? 'Permintaan masuk langsung; atur penyaluran tanpa ACC terpisah.' : 'Belum ada permintaan dipilih.')),
                ]),

            Forms\Components\Section::make('Rincian penyaluran')
                ->visibleOn('edit')
                ->columns(2)
                ->schema([
                    Forms\Components\Placeholder::make('officer')->label('Petugas penyaluran')
                        ->content(fn (?Distribution $record) => $record ? (User::find($record->operator_id)?->email ?? 'Petugas tercatat') : (auth()->user()?->email ?? 'Akun yang sedang login')),
                    Forms\Components\TextInput::make('assistance_amount')->label('Nominal bantuan')->prefix('Rp')
                        ->numeric()->minValue(0.01)->required()
                        ->disabled(fn (Forms\Get $get, ?Distribution $record) => $record !== null || $selected($get)?->currentReview !== null)
                        ->dehydrated(fn (Forms\Get $get, ?Distribution $record) => $record === null && $selected($get)?->currentReview === null)
                        ->helperText('Isi alokasi bantuan sesuai kebutuhan dan batas biaya pada Pengaturan. Alokasi yang sudah tercatat tidak dapat ditimpa.'),
                    Forms\Components\TextInput::make('shipping_fee')->label('Biaya pengiriman')->prefix('Rp')->numeric()->minValue(0)->default(0)
                        ->disabled(fn (Forms\Get $get, ?Distribution $record) => $selected($get)?->fulfillment_method !== 'ranger' || ($record && $record->status !== 'preparing'))
                        ->helperText('Pengiriman eksternal: ongkir diisi otomatis setelah pemesanan Biteship.'),
                    Forms\Components\TextInput::make('transfer_fee')->label('Biaya transfer')->prefix('Rp')->numeric()->minValue(0)->default(0)
                        ->disabled(fn (Forms\Get $get, ?Distribution $record) => $selected($get)?->fulfillment_method !== 'transfer' || ($record && $record->status !== 'preparing')),
                    Forms\Components\Placeholder::make('display_status')->label('Status')->content(fn (?Distribution $record) => match ($record?->status) {
                        'disbursed' => 'Sudah Disalurkan', 'completed' => 'Selesai', 'stopped' => 'Dihentikan', default => 'Disiapkan',
                    }),
                    Forms\Components\Placeholder::make('proof_help')->label('Bukti penyaluran')
                        ->content('Setelah penyaluran dibuat, gunakan tombol Salurkan Bantuan untuk mengunggah foto bukti. Foto disimpan privat.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('request_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('review_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('operator_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('assistance_amount')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('shipping_fee')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('transfer_fee')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->searchable(),
                Tables\Columns\TextColumn::make('disbursed_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('completed_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stopped_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('biteship')->label('Pengiriman Biteship')->icon('heroicon-o-truck')
                    ->visible(fn (Distribution $record) => $record->request?->fulfillment_method === 'external_delivery')
                    ->url(fn (Distribution $record) => route('admin.shipping.show', $record)),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDistributions::route('/'),
            'create' => Pages\CreateDistribution::route('/create'),
            'edit' => Pages\EditDistribution::route('/{record}/edit'),
        ];
    }
}