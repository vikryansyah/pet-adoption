<?php

namespace App\Filament\Resources\Pets;

use App\Filament\Resources\Pets\Pages;
use App\Models\Pet;
use App\Models\Adoption;
use Filament\Forms;
use Filament\Schemas\Schema; // Wajib untuk Filament V4
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class PetResource extends Resource
{
    protected static ?string $model = Pet::class;
    
    // Icon menu
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $recordTitleAttribute = 'name';

    // FORM (INPUT DATA)
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->label('Nama Hewan'),
                Forms\Components\Select::make('species')
                    ->options([
                        'kucing' => 'Kucing',
                        'anjing' => 'Anjing',
                        'lainnya' => 'Lainnya',
                    ])
                    ->required(),
                Forms\Components\FileUpload::make('image')
                    ->image()
                    ->directory('pets')
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),
                Forms\Components\Hidden::make('user_id')
                    ->default(auth()->id()),
                Forms\Components\Hidden::make('status')
                    ->default('available'),
            ]);
    }

    // TABEL (LIST DATA)
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image'),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('species'),
                Tables\Columns\TextColumn::make('user.name')->label('Pemilik'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'pending' => 'warning',
                        'adopted' => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'available' => 'Tersedia',
                        'adopted' => 'Sudah Diadopsi',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn ($record) => $record->user_id === auth()->id()),
                Tables\Actions\Action::make('adopt')
                    ->label('Ajukan Adopsi')
                    ->icon('heroicon-m-heart')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Adopsi Hewan Ini?')
                    ->modalSubmitActionLabel('Ya, Saya Mau')
                    ->visible(fn ($record) => $record->user_id !== auth()->id() && $record->status === 'available')
                    ->action(function (Pet $record) {
                        Adoption::create([
                            'pet_id' => $record->id,
                            'user_id' => auth()->id(),
                            'status' => 'pending'
                        ]);
                        $record->update(['status' => 'pending']);
                        Notification::make()->title('Berhasil!')->success()->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPets::route('/'),
            'create' => Pages\CreatePet::route('/create'),
            'edit' => Pages\EditPet::route('/{record}/edit'),
        ];
    }
}