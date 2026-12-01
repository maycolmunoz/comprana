<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Models\Order;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $modelLabel = 'Pedido';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pedido')->schema([
                    TextEntry::make('status')
                        ->label('Estado')
                        ->badge(),
                    TextEntry::make('total')
                        ->label('Total')
                        ->prefix('$')
                        ->numeric(),
                    TextEntry::make('invoice')
                        ->label('Factura')
                        ->formatStateUsing(fn (?string $state, Order $record): ?string => filled($state) ? $record->invoiceLabel() : null)
                        ->url(fn (Order $record): ?string => filled($record->invoice) ? route('orders.invoice', ['name' => $record->invoice]) : null)
                        ->openUrlInNewTab()
                        ->placeholder('Sin factura'),
                    TextEntry::make('created_at')
                        ->label('Fecha')
                        ->dateTime(),
                ])->columns(['default' => 1, 'md' => 2, 'xl' => 4]),
                Section::make('Entrega')->schema([
                    TextEntry::make('phone')
                        ->label('Teléfono de entrega'),
                    TextEntry::make('address')
                        ->label('Dirección de entrega'),
                ])->columns(['default' => 1, 'md' => 2]),
                Section::make('Pago')->schema([
                    TextEntry::make('payment_status')
                        ->label('Estado de pago')
                        ->badge()
                        ->state(fn (Order $record): ?PaymentStatus => $record->paymentStatus())
                        ->placeholder('Sin pago'),
                    TextEntry::make('payment_id')
                        ->label('ID de pago')
                        ->placeholder('—'),
                    TextEntry::make('stock_shortage')
                        ->label('Faltantes de stock')
                        ->state(fn (Order $record): ?string => filled($record->stock_shortage) ? $record->stockShortageLabel() : null)
                        ->icon(Heroicon::OutlinedExclamationTriangle)
                        ->iconColor('danger')
                        ->visible(fn (Order $record): bool => filled($record->stock_shortage))
                        ->columnSpanFull(),
                ])->columns(['default' => 1, 'md' => 2]),
                Section::make('Cliente')->schema([
                    TextEntry::make('user.name')
                        ->label('Nombre')
                        ->placeholder('Cliente eliminado'),
                    TextEntry::make('user.email')
                        ->label('Correo')
                        ->placeholder('—'),
                ])->columns(['default' => 1, 'md' => 2]),
                Section::make('Personal Comprana')->schema([
                    TextEntry::make('dispatcher.name')
                        ->label('Despachador')
                        ->placeholder('Sin asignar'),
                    TextEntry::make('delivery.name')
                        ->label('Repartidor')
                        ->placeholder('Sin asignar'),
                ])->columns(['default' => 1, 'md' => 2]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('status')
                    ->label('Estado')
                    ->options(fn (Order $record): array => $record->statusOptions())
                    ->disableOptionWhen(fn (string $value, Order $record): bool => $value === $record->status->value)
                    ->in(fn (Select $component): array => array_keys($component->getEnabledOptions()))
                    ->helperText('Solo puedes avanzar al siguiente estado del pedido.')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),
                TextColumn::make('payment_id')
                    ->label('ID de pago'),
                TextColumn::make('payment_status')
                    ->label('Estado de pago')
                    ->badge()
                    ->state(fn (Order $record): ?PaymentStatus => $record->paymentStatus())
                    ->color(fn (?PaymentStatus $state): string => $state?->getColor() ?? 'gray')
                    ->placeholder('Sin pago'),
                IconColumn::make('stock_shortage')
                    ->label('Stock')
                    ->state(fn (Order $record): bool => filled($record->stock_shortage))
                    ->trueIcon(Heroicon::OutlinedExclamationTriangle)
                    ->trueColor('danger')
                    ->falseIcon(null)
                    ->tooltip(fn (Order $record): ?string => filled($record->stock_shortage) ? $record->stockShortageLabel() : null),
                TextColumn::make('total')
                    ->prefix('$')
                    ->numeric(),
                TextColumn::make('invoice')
                    ->label('Factura')
                    ->formatStateUsing(fn (?string $state, Order $record): ?string => filled($state) ? $record->invoiceLabel() : null)
                    ->url(fn (Order $record): ?string => filled($record->invoice) ? route('orders.invoice', ['name' => $record->invoice]) : null)
                    ->openUrlInNewTab()
                    ->placeholder('Sin factura'),
                TextColumn::make('user.name')
                    ->label('Cliente')
                    ->searchable()
                    ->placeholder('Cliente eliminado'),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->since(),
                TextColumn::make('address')
                    ->label('Dirección de entrega')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')
                    ->label('Teléfono de entrega')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('dispatcher.name')
                    ->label('Despachador')
                    ->default('Sin asignar')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('delivery.name')
                    ->label('Repartidor')
                    ->default('Sin asignar')
                    ->toggleable(isToggledHiddenByDefault: true),

            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->modalWidth(Width::FiveExtraLarge),
                    EditAction::make()
                        ->using(function (Order $record, array $data): Model {
                            $target = OrderStatus::tryFrom((string) ($data['status'] ?? ''));

                            if (! $target || ! $record->status->canTransitionTo($target)) {
                                throw ValidationException::withMessages([
                                    'status' => 'El estado seleccionado no es válido para este pedido.',
                                ]);
                            }

                            $user = Auth::user();

                            if ($user->isDispatcher() && $record->status === OrderStatus::Processing) {
                                $data['dispatcher_id'] = $user->id;
                            }

                            if ($user->isDelivery() && $record->status === OrderStatus::InTransit) {
                                $data['delivery_id'] = $user->id;
                            }

                            $record->update($data);

                            return $record;
                        }),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user:id,name,email',
            'dispatcher:id,name',
            'delivery:id,name',
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOrders::route('/'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', OrderStatus::Processing)->count();

        return $count === 0 ? null : (string) $count;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return OrderStatus::Processing->getColor();
    }
}
