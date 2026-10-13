<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssistanceRequestResource\Pages;
use App\Filament\Resources\AssistanceRequestResource\RelationManagers;
use App\Models\AssistanceRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AssistanceRequestResource extends Resource
{
    protected static ?string $model = AssistanceRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Permintaan Bantuan';
    protected static ?string $navigationGroup = 'Manajemen Penyaluran';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Permintaan';
    protected static ?string $pluralModelLabel = 'Permintaan Bantuan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('assistance_type')
                    ->required()
                    ->maxLength(20),
                Forms\Components\Textarea::make('need_description')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('reason')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('recipient_name')
                    ->required()
                    ->maxLength(150),
                Forms\Components\TextInput::make('contact_phone')
                    ->tel()
                    ->required()
                    ->maxLength(30),
                Forms\Components\TextInput::make('requested_amount')
                    ->numeric(),
                Forms\Components\TextInput::make('fulfillment_method')
                    ->required()
                    ->maxLength(20),
                Forms\Components\TextInput::make('requested_provider')
                    ->maxLength(100),
                Forms\Components\Textarea::make('delivery_address')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('latitude')
                    ->numeric(),
                Forms\Components\TextInput::make('longitude')
                    ->numeric(),
                Forms\Components\TextInput::make('recipient_payment_channel')
                    ->maxLength(20),
                Forms\Components\TextInput::make('recipient_payment_provider')
                    ->maxLength(100),
                Forms\Components\TextInput::make('recipient_account_number')
                    ->maxLength(100),
                Forms\Components\TextInput::make('recipient_account_name')
                    ->maxLength(150),
                Forms\Components\DateTimePicker::make('processing_started_at'),
                Forms\Components\DatePicker::make('quota_month'),
                Forms\Components\TextInput::make('status')
                    ->required()
                    ->maxLength(30)
                    ->default('pending'),
                Forms\Components\DateTimePicker::make('cancelled_at'),
                Forms\Components\Textarea::make('cancellation_reason')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('status_before_cancellation')
                    ->maxLength(30),
                Forms\Components\TextInput::make('deleted_by')
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('assistance_type')
                    ->searchable(),
                Tables\Columns\TextColumn::make('recipient_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('contact_phone')
                    ->searchable(),
                Tables\Columns\TextColumn::make('requested_amount')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fulfillment_method')
                    ->searchable(),
                Tables\Columns\TextColumn::make('requested_provider')
                    ->searchable(),
                Tables\Columns\TextColumn::make('latitude')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('longitude')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('recipient_payment_channel')
                    ->searchable(),
                Tables\Columns\TextColumn::make('recipient_payment_provider')
                    ->searchable(),
                Tables\Columns\TextColumn::make('recipient_account_number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('recipient_account_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('processing_started_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('quota_month')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->searchable(),
                Tables\Columns\TextColumn::make('cancelled_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status_before_cancellation')
                    ->searchable(),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_by')
                    ->numeric()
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
            'index' => Pages\ListAssistanceRequests::route('/'),
            'create' => Pages\CreateAssistanceRequest::route('/create'),
            'edit' => Pages\EditAssistanceRequest::route('/{record}/edit'),
        ];
    }
}
