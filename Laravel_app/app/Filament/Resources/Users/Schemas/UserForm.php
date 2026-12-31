<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Forms\Components\AddressRepeater;
use App\Models\User;
use App\Support\UserRoleAssignments;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...self::userFields(),
                Section::make(__('Employee profile'))
                    ->relationship('employee')
                    ->description(__('Profile settings.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('first_name')->translateLabel()
                            ->label(__('First name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('last_name')->translateLabel()
                            ->label(__('Last name'))
                            ->required()
                            ->maxLength(255),
                        Select::make('type_identity')->translateLabel()
                            ->label(__('Type of identity'))
                            ->options([
                                'DNI' => __('DNI'),
                                'Passport' => __('Passport'),
                                'Other' => __('Other'),
                            ])
                            ->required(),
                        TextInput::make('identity_number')->translateLabel()
                            ->label(__('Identity number'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('CUIL')->translateLabel()
                            ->label(__('CUIL'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('phone')->translateLabel()
                            ->label(__('Phone'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('position')->translateLabel()
                            ->label(__('Position'))
                            ->required()
                            ->maxLength(255),
                        AddressRepeater::make(),
                        DatePicker::make('birthdate')->translateLabel()
                            ->label(__('Birthdate')),
                        Select::make('marital_status')->translateLabel()
                            ->label(__('Marital status'))
                            ->options([
                                'Single' => __('Single'),
                                'Married' => __('Married'),
                                'Divorced' => __('Divorced'),
                                'Widowed' => __('Widowed'),
                            ])
                            ->required(),
                    ]),
            ]);
    }

    public static function userFields(): array
    {
        return [
            TextInput::make('user_name')->translateLabel()
                ->required(),
            TextInput::make('email')->translateLabel()
                ->label(__('Email address'))
                ->email()
                ->unique(ignoreRecord: true)
                ->required(),
            Select::make('role_id')->translateLabel()
                ->label(__('Role'))
                ->options(fn (?User $record): array => app(UserRoleAssignments::class)->options(Filament::auth()->user(), $record))
                ->searchable()
                ->preload()
                ->visible(fn (): bool => app(UserRoleAssignments::class)->allowedRoles(Filament::auth()->user()) !== [])
                ->required(),
            Placeholder::make('current_role')->translateLabel()
                ->label(__('Role'))
                ->content(fn (?User $record): string => $record?->getRoleNames()->join(', ') ?: __('No role'))
                ->visible(fn (?User $record): bool => $record !== null && app(UserRoleAssignments::class)->allowedRoles(Filament::auth()->user()) === []),
            TextInput::make('password')->translateLabel()
                ->password()
                ->revealable()
                ->visibleOn('create')
                ->required()
                ->dehydrated(fn (?string $state, string $operation): bool => filled($state) && $operation === 'create')
                ->same('passwordConfirmation')
                ->validationAttribute('password'),
            TextInput::make('passwordConfirmation')->translateLabel()
                ->label(__('Confirm password'))
                ->password()
                ->revealable()
                ->visibleOn('create')
                ->required()
                ->dehydrated(false),
            Grid::make(2)
                ->components([
                    DateTimePicker::make('email_verified_at')->translateLabel()
                        ->disabled()
                        ->dehydrated(false),
                    Toggle::make('is_active')->translateLabel()
                        ->label(__('Active'))
                        ->inline(false),
                ]),
        ];
    }
}
