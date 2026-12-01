<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DonorApplicationResource\Pages;
use App\Models\DonorApplication;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Services\DonorApplicationReviewService;
use Illuminate\Database\Eloquent\Model;

class DonorApplicationResource extends Resource
{
    protected static ?string $model = DonorApplication::class;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Pendaftaran Donatur';
    protected static ?string $navigationGroup = 'Manajemen Donatur';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Pendaftaran Donatur';
    protected static ?string $pluralModelLabel = 'Pendaftaran Donatur';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('status')
                    ->required()
                    ->maxLength(30)
                    ->default('pending'),
                Forms\Components\DateTimePicker::make('submitted_at')
                    ->required(),
                Forms\Components\TextInput::make('reviewed_by')
                    ->numeric(),
                Forms\Components\DateTimePicker::make('reviewed_at'),
                Forms\Components\Textarea::make('review_note')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.profile.full_name')
                    ->label('Nama Pendaftar')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Diajukan')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('reviewed_at')
                    ->label('Ditinjau')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']),
            ])
            ->actions([
                Tables\Actions\Action::make('review')
                    ->label('Tinjau')
                    ->icon('heroicon-o-check-circle')
                    ->modalHeading('Tinjau Profil dan Pengajuan Donatur')
                    ->modalWidth('3xl')
                    ->modalContent(fn (DonorApplication $record) => view('admin.donor-applications.applicant-profile', [
                        'application' => $record->loadMissing(['user.profile', 'user.identityDocument']),
                    ]))
                    ->visible(fn (DonorApplication $record): bool => $record->status === 'pending')
                    ->form([
                        Forms\Components\Select::make('decision')
                            ->label('Keputusan')
                            ->options(['approved' => 'Setujui sebagai Donatur', 'rejected' => 'Tolak'])
                            ->live()
                            ->required(),
                        Forms\Components\Textarea::make('review_note')
                            ->label('Catatan')
                            ->maxLength(2000)
                            ->visible(fn (Forms\Get $get): bool => $get('decision') === 'rejected')
                            ->required(fn (Forms\Get $get): bool => $get('decision') === 'rejected'),
                    ])
                    ->action(function (DonorApplication $record, array $data): void {
                        app(DonorApplicationReviewService::class)->review(
                            $record,
                            auth()->user(),
                            $data['decision'],
                            $data['review_note'] ?? null,
                        );

                        Notification::make()->title('Pendaftaran Donatur telah ditinjau.')->success()->send();
                    }),
            ])
            ->bulkActions([]);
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
            'index' => Pages\ListDonorApplications::route('/'),
        ];
    }
}
