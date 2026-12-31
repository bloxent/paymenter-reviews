<?php

namespace Paymenter\Extensions\Others\BloxentReviews\Admin\Resources;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentReviews\Models\Review;
use Paymenter\Extensions\Others\BloxentReviews\Reviews;

class ReviewResource extends Resource
{
    public const array STATES = ['waiting' => 'Waits for you', 'shown' => 'Shown', 'hidden' => 'Not shown'];

    protected static ?string $model = Review::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-star-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Reviews';

    protected static ?string $modelLabel = 'review';

    protected static ?string $slug = 'bloxent-reviews';

    public static function getNavigationBadge(): ?string
    {
        return (string) (Review::where('state', 'waiting')->count() ?: '') ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('written_at', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['product', 'user']))->emptyStateHeading('Nobody wrote one yet')
            ->columns([
                TextColumn::make('stars')->label('Stars')->formatStateUsing(fn (int $state): string => "$state of 5")->sortable(),
                TextColumn::make('text')->label('What they say')->placeholder('Only stars')->wrap()->limit(400)->searchable()->description(fn (Review $record): ?string => $record->answer ? "Your answer: $record->answer" : null),
                TextColumn::make('product.name')->label('Product')->description(fn (Review $record): string => $record->name.($record->user ? ", {$record->user->email}" : '')),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state)->description(fn (Review $record): ?string => $record->state === 'hidden' ? (Review::WHY[$record->why] ?? null) : null),
                TextColumn::make('written_at')->label('When')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('state')->label('State')->options(self::STATES), SelectFilter::make('product_id')->label('Product')->relationship('product', 'name')])
            ->recordActions([
                Action::make('answer')->label('Answer')->authorize('update')->fillForm(fn (Review $record): array => ['answer' => $record->answer])->schema([Textarea::make('answer')->label('Everybody can read it')->rows(5)->maxLength(2000)])
                    ->action(fn (Review $record, array $data) => $record->update(['answer' => trim((string) $data['answer']) ?: null, 'answered_at' => trim((string) $data['answer']) ? now() : null])),
                Action::make('show')->label('Show')->color('success')->authorize('update')->visible(fn (Review $record): bool => $record->state !== 'shown')->action(fn (Review $record) => $record->update(['state' => 'shown', 'why' => null])),
                Action::make('hide')->label('Do not show')->color('danger')->authorize('update')->visible(fn (Review $record): bool => $record->state !== 'hidden')
                    ->modalDescription('A bad opinion is no reason. How many are not shown stands beside the others, for everybody.')
                    ->schema([Select::make('why')->label('Why')->options(Review::WHY)->required()])->action(fn (Review $record, array $data) => Reviews::hide($record, $data['why'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ReviewResource\Pages\ManageReviews::route('/')];
    }
}
