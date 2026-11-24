<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IdentityDocumentResource\Pages;
use App\Filament\Resources\IdentityDocumentResource\RelationManagers;
use App\Models\IdentityDocument;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class IdentityDocumentResource extends Resource
{
    protected static ?string $model = IdentityDocument::class;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Dokumen Identitas';
    protected static ?string $navigationGroup = 'Manajemen Pengguna';
    protected static ?int $navigationSort = 3;
    protected static ?string $modelLabel = 'Dokumen';
    protected static ?string $pluralModelLabel = 'Dokumen Identitas';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Placeholder::make('ktp_preview')
                    ->label('Foto KTP')
                    ->content(fn (?IdentityDocument $record) => view('admin.identity_documents.preview', ['document' => $record]))
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('user_id')
                    ->disabled()->dehydrated(false)
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('nik')
                    ->maxLength(16),
                Forms\Components\Textarea::make('ktp_path')
                    ->disabled()->dehydrated(false)
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('ktp_disk')
                    ->label('Penyimpanan KTP')->disabled()->dehydrated(false),
                Forms\Components\DateTimePicker::make('uploaded_at')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nik')
                    ->searchable(),
                Tables\Columns\TextColumn::make('uploaded_at')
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
                Tables\Actions\Action::make('lihat_ktp')->label('Lihat KTP')
                    ->url(fn (IdentityDocument $record) => route('admin.identity-documents.file', $record))
                    ->openUrlInNewTab(),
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

    public static function canCreate(): bool { return false; }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIdentityDocuments::route('/'),
            'create' => Pages\CreateIdentityDocument::route('/create'),
            'edit' => Pages\EditIdentityDocument::route('/{record}/edit'),
        ];
    }
}
