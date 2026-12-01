<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $modelLabel = 'Producto';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información del producto')->schema([
                    TextEntry::make('name')
                        ->label('Nombre'),
                    TextEntry::make('section.name')
                        ->label('Sección'),
                    TextEntry::make('price')
                        ->label('Precio')
                        ->prefix('$')
                        ->numeric(),
                    TextEntry::make('stock')
                        ->label('Existencias')
                        ->numeric(),
                    TextEntry::make('description')
                        ->label('Descripción')
                        ->columnSpanFull(),
                ])->columns(['default' => 1, 'md' => 2]),
                Section::make('Imágenes')->schema([
                    ImageEntry::make('images')
                        ->disk('public')
                        ->columnSpanFull(),
                ]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información del producto')->schema([
                    Select::make('section_id')
                        ->label('Sección')
                        ->relationship('section', 'name')
                        ->preload()
                        ->required(),
                    TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(100),
                    TextInput::make('price')
                        ->label('Precio')
                        ->required()
                        ->integer()
                        ->minValue(0)
                        ->prefix('$'),
                    TextInput::make('stock')
                        ->label('Existencias')
                        ->required()
                        ->integer()
                        ->minValue(0),
                    Textarea::make('description')
                        ->label('Descripción')
                        ->required()
                        ->rows(4)
                        ->maxLength(65535)
                        ->columnSpanFull(),
                ])->columns(['default' => 1, 'md' => 2]),
                Section::make('Imágenes')->schema([
                    FileUpload::make('images')
                        ->disk('public')
                        ->directory('products')
                        ->multiple()
                        ->image()
                        ->imageEditor()
                        ->reorderable()
                        ->maxFiles(4)
                        ->required()
                        ->columnSpanFull()
                        ->panelLayout('grid'),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('section.name')
                    ->label('Sección')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('stock')
                    ->label('Existencias')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('price')
                    ->prefix('$')
                    ->numeric()
                    ->label('Precio')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Creación')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualización')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->modalWidth(Width::FiveExtraLarge),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('section:id,name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
