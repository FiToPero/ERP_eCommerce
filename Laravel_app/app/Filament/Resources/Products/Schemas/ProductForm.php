<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Forms\Components\ProductImageUpload;
use App\Filament\Forms\Components\ProductVideoUpload;
use App\Models\Category;
use App\Models\ProductImage;
use App\Models\ProductVideo;
use App\Services\CategoryHierarchy;
use App\Services\ProductImageStorage;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Exists;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('category_id')->translateLabel()
                    ->label(__('Category'))
                    ->options(fn (): array => app(CategoryHierarchy::class)->treeOptions())
                    ->optionsLimit(fn (): int => max(1, Category::query()->count()))
                    ->searchable()
                    ->exists(Category::class, 'id', modifyRuleUsing: fn (Exists $rule): Exists => $rule->whereNull('deleted_at'))
                    ->required(),

                TextInput::make('name')->translateLabel()
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, $state, callable $set) =>
                        $operation === 'create' ? $set('slug', Str::slug($state)) : null
                    ),

                Hidden::make('image_directory')->translateLabel()
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),

                TextInput::make('slug')->translateLabel()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                TextInput::make('sku')->translateLabel()
                    ->label(__('SKU'))
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                TextInput::make('short_description')->translateLabel()
                    ->label(__('Short description'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Textarea::make('description')->translateLabel()
                    ->label(__('Description'))
                    ->rows(4)
                    ->columnSpanFull(),

                TextInput::make('brand')->translateLabel()
                    ->label(__('Brand'))
                    ->maxLength(255),

                TextInput::make('barcode')->translateLabel()
                    ->label(__('Barcode (GTIN/EAN/UPC)'))
                    ->maxLength(255),

                TextInput::make('mpn')->translateLabel()
                    ->label(__('MPN (manufacturer part number)'))
                    ->maxLength(255),

                Select::make('condition')->translateLabel()
                    ->label(__('Condition'))
                    ->options([
                        'new'          => __('New'),
                        'refurbished'  => __('Refurbished'),
                        'used'         => __('Used'),
                    ])
                    ->default('new')
                    ->required(),

                Toggle::make('identifier_exists')->translateLabel()
                    ->label(__('With valid identifiers? (brand/GTIN/MPN)'))
                    ->default(true)
                    ->columnSpanFull(),

                DateTimePicker::make('availability_date')->translateLabel()
                    ->label(__('Availability date'))
                    ->helperText(__('When the product is pre-order, this field is required.')),

                Repeater::make('images')->translateLabel()
                    ->label(__('Product images'))
                    ->helperText(__('Main image is the first one. Drag to change the order.'))
                    ->relationship()
                    ->orderColumn('position')
                    ->defaultItems(0)
                    ->maxItems(10)
                    ->addActionLabel(__('Add image'))
                    ->schema([
                        self::filenameDescription('images', 'image'),
                        ProductImageUpload::make('path')
                            ->label(__('Image'))
                            ->disk(ProductImage::disk())
                            ->directory(fn (Get $get): string => 'products/'.$get('../../image_directory'))
                            ->productName(fn (Get $get): string => (string) $get('../../name'))
                            ->filenameDescription(fn (Get $get): ?string => $get('filename_description'))
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxFiles(1)
                            ->maxSize(5120)
                            ->required(),
                        TextInput::make('alt_text')->translateLabel()
                            ->label(__('Text alternative'))
                            ->maxLength(255),
                        TextInput::make('title')->translateLabel()
                            ->label(__('Image title'))
                            ->maxLength(255),
                        Textarea::make('description')->translateLabel()
                            ->label(__('Description for the image'))
                            ->rows(3),
                    ])
                    ->columnSpanFull(),

                Repeater::make('videos')->translateLabel()
                    ->label(__('Product videos'))
                    ->helperText(__('Main video is the first one. Drag to change the order.'))
                    ->relationship()
                    ->orderColumn('position')
                    ->defaultItems(0)
                    ->maxItems(10)
                    ->addActionLabel(__('Add video'))
                    ->schema([
                        self::filenameDescription('videos', 'video'),
                        ProductVideoUpload::make('path')
                            ->label(__('Video'))
                            ->helperText(__('The uploaded video is stored in its original format without conversion (MP4, MOV, WebM, MKV or AVI; 100 MB maximum).'))
                            ->disk(ProductVideo::disk())
                            ->directory(fn (Get $get): string => 'products/'.$get('../../image_directory'))
                            ->productName(fn (Get $get): string => (string) $get('../../name'))
                            ->filenameDescription(fn (Get $get): ?string => $get('filename_description'))
                            ->visibility('public')
                            ->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/webm', 'video/x-matroska', 'video/x-msvideo'])
                            ->maxFiles(1)
                            ->maxSize(102400)
                            ->required(),
                        TextInput::make('title')->translateLabel()
                            ->label(__('Video title'))
                            ->maxLength(255),
                        Textarea::make('description')->translateLabel()
                            ->label(__('Description for the video'))
                            ->rows(3),
                    ])
                    ->columnSpanFull(),

                Section::make(__('Product for ecommerce website').': ECOMMERCE')
                    ->relationship('productWebEcommerce')
                    ->description(__('Product data synchronized for the website.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        Toggle::make('is_active')->translateLabel()
                            ->label(__('Enabled for ecommerce website').': ECOMMERCE')
                            ->default(false)
                            ->columnSpanFull(),

                        Select::make('status')->translateLabel()
                            ->label(__('Status'))
                            ->options([
                                'draft' => __('Draft'),
                                'pending' => __('Pending'),
                                'active' => __('Active'),
                                'disapproved' => __('Disapproved'),
                            ])
                            ->default('draft')
                            ->required(),

                        TextInput::make('link')->translateLabel()
                            ->label(__('Product link'))
                            ->url()
                            ->maxLength(2000)
                            ->columnSpanFull(),

                        TextInput::make('seo_title')->translateLabel()
                            ->label(__('SEO title'))
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('seo_description')->translateLabel()
                            ->label(__('Meta description'))
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('product_type')->translateLabel()
                            ->label(__('Product type'))
                            ->maxLength(750),

                        TextInput::make('sale_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->numeric()
                            ->prefix('$'),

                        TextInput::make('item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->maxLength(255),

                        DateTimePicker::make('sale_price_start')->translateLabel()
                            ->label(__('Sale start')),

                        DateTimePicker::make('sale_price_end')->translateLabel()
                            ->label(__('Sale end')),
                    ]),
                
                Section::make(__('Product for ecommerce website').': VENTAS')
                    ->relationship('productWebVenta')
                    ->description(__('Product data synchronized for the website.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        Toggle::make('is_active')->translateLabel()
                            ->label(__('Enabled for ecommerce website').': VENTAS')
                            ->default(false)
                            ->columnSpanFull(),

                        Select::make('status')->translateLabel()
                            ->label(__('Status'))
                            ->options([
                                'draft' => __('Draft'),
                                'pending' => __('Pending'),
                                'active' => __('Active'),
                                'disapproved' => __('Disapproved'),
                            ])
                            ->default('draft')
                            ->required(),

                        TextInput::make('link')->translateLabel()
                            ->label(__('Product link'))
                            ->url()
                            ->maxLength(2000)
                            ->columnSpanFull(),

                        TextInput::make('seo_title')->translateLabel()
                            ->label(__('SEO title'))
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('seo_description')->translateLabel()
                            ->label(__('Meta description'))
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('product_type')->translateLabel()
                            ->label(__('Product type'))
                            ->maxLength(750),

                        TextInput::make('sale_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->numeric()
                            ->prefix('$'),

                        TextInput::make('item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->maxLength(255),

                        DateTimePicker::make('sale_price_start')->translateLabel()
                            ->label(__('Sale start')),

                        DateTimePicker::make('sale_price_end')->translateLabel()
                            ->label(__('Sale end')),
                    ]),

                Section::make(__('Google Merchant Center'))
                    ->relationship('productGoogle')
                    ->description(__('Product data synchronized for Google Shopping.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        Toggle::make('is_active')->translateLabel()
                            ->label(__('Enabled for Google'))
                            ->default(false)
                            ->columnSpanFull(),

                        Select::make('status')->translateLabel()
                            ->label(__('Status'))
                            ->options([
                                'draft' => __('Draft'),
                                'pending' => __('Pending'),
                                'active' => __('Active'),
                                'disapproved' => __('Disapproved'),
                            ])
                            ->default('draft')
                            ->required(),

                        DateTimePicker::make('last_synced_at')->translateLabel()
                            ->label(__('Last synchronized')),

                        TextInput::make('google_id')->translateLabel()
                            ->label(__('Google ID'))
                            ->maxLength(255),

                        TextInput::make('google_url')->translateLabel()
                            ->label(__('Google URL'))
                            ->url()
                            ->maxLength(2000),

                        TextInput::make('title')->translateLabel()
                            ->label(__('Google title'))
                            ->maxLength(150)
                            ->columnSpanFull(),

                        Textarea::make('description')->translateLabel()
                            ->label(__('Google description'))
                            ->rows(4)
                            ->columnSpanFull(),

                        TextInput::make('link')->translateLabel()
                            ->label(__('Product link'))
                            ->url()
                            ->maxLength(2000)
                            ->columnSpanFull(),

                        TextInput::make('price')->translateLabel()
                            ->label(__('Price'))
                            ->numeric()
                            ->prefix('$'),

                        TextInput::make('currency')->translateLabel()
                            ->label(__('Currency'))
                            ->default('USD')
                            ->minLength(3)
                            ->maxLength(3),

                        Select::make('availability')->translateLabel()
                            ->label(__('Availability'))
                            ->options([
                                'in_stock' => __('In stock'),
                                'out_of_stock' => __('Out of stock'),
                                'preorder' => __('Preorder'),
                                'backorder' => __('Backorder'),
                            ])
                            ->default('in_stock')
                            ->required(),

                        TextInput::make('google_product_category')->translateLabel()
                            ->label(__('Google product category'))
                            ->maxLength(255),

                        TextInput::make('product_type')->translateLabel()
                            ->label(__('Product type'))
                            ->maxLength(750),

                        TextInput::make('sale_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->numeric()
                            ->prefix('$'),

                        TextInput::make('item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->maxLength(255),

                        DateTimePicker::make('sale_price_start')->translateLabel()
                            ->label(__('Sale start')),

                        DateTimePicker::make('sale_price_end')->translateLabel()
                            ->label(__('Sale end')),

                        Textarea::make('sync_errors')->translateLabel()
                            ->label(__('Sync errors'))
                            ->helperText(__('JSON array with errors returned by Google.'))
                            ->rows(4)
                            ->formatStateUsing(fn ($state) => blank($state) ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : json_decode($state, true))
                            ->rule('json')
                            ->columnSpanFull(),

                    ]),

                Section::make(__('Mercado Libre'))
                    ->relationship('productMercadolibre')
                    ->description(__('Product data synchronized for Mercado Libre.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        Toggle::make('is_active')->translateLabel()
                            ->label(__('Enabled for Mercado Libre'))
                            ->default(false)
                            ->columnSpanFull(),

                        Select::make('status')->translateLabel()
                            ->label(__('Status'))
                            ->options([
                                'draft' => __('Draft'),
                                'pending' => __('Pending'),
                                'active' => __('Active'),
                                'paused' => __('Paused'),
                                'error' => __('Error'),
                            ])
                            ->default('draft')
                            ->required(),

                        TextInput::make('ml_id')->translateLabel()
                            ->label(__('Mercado Libre ID'))
                            ->maxLength(255),

                        TextInput::make('ml_url')->translateLabel()
                            ->label(__('Mercado Libre URL'))
                            ->url()
                            ->maxLength(2000),

                        DateTimePicker::make('last_synced_at')->translateLabel()
                            ->label(__('Last synchronized')),

                        TextInput::make('title')->translateLabel()
                            ->label(__('Mercado Libre title'))
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')->translateLabel()
                            ->label(__('Mercado Libre description'))
                            ->rows(4)
                            ->columnSpanFull(),

                        TextInput::make('category_id')->translateLabel()
                            ->label(__('Category ID'))
                            ->maxLength(255),

                        TextInput::make('price')->translateLabel()
                            ->label(__('Price'))
                            ->numeric(),

                        TextInput::make('currency_id')->translateLabel()
                            ->label(__('Currency'))
                            ->default('ARS')
                            ->minLength(3)
                            ->maxLength(3),

                        TextInput::make('available_quantity')->translateLabel()
                            ->label(__('Stock available'))
                            ->numeric(),

                        Select::make('buying_mode')->translateLabel()
                            ->label(__('Buying mode'))
                            ->options([
                                'buy_it_now' => __('Buy it now'),
                            ])
                            ->default('buy_it_now')
                            ->required(),

                        TextInput::make('listing_type_id')->translateLabel()
                            ->label(__('Listing type ID'))
                            ->maxLength(255),

                        Textarea::make('attributes')->translateLabel()
                            ->label(__('Attributes'))
                            ->helperText(__('JSON array of dynamic attributes.'))
                            ->rows(4)
                            ->formatStateUsing(fn ($state) => blank($state) ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : json_decode($state, true))
                            ->rule('json')
                            ->columnSpanFull(),

                        Textarea::make('sale_terms')->translateLabel()
                            ->label(__('Sale terms'))
                            ->helperText(__('JSON array of sale terms.'))
                            ->rows(4)
                            ->formatStateUsing(fn ($state) => blank($state) ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : json_decode($state, true))
                            ->rule('json')
                            ->columnSpanFull(),

                        Textarea::make('shipping')->translateLabel()
                            ->label(__('Shipping'))
                            ->helperText(__('JSON object for shipping configuration.'))
                            ->rows(4)
                            ->formatStateUsing(fn ($state) => blank($state) ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : json_decode($state, true))
                            ->rule('json')
                            ->columnSpanFull(),

                        TextInput::make('warranty')->translateLabel()
                            ->label(__('Warranty'))
                            ->maxLength(255),

                        Textarea::make('variations')->translateLabel()
                            ->label(__('Variations'))
                            ->helperText(__('JSON array of variations.'))
                            ->rows(4)
                            ->formatStateUsing(fn ($state) => blank($state) ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : json_decode($state, true))
                            ->rule('json')
                            ->columnSpanFull(),

                        Textarea::make('sync_errors')->translateLabel()
                            ->label(__('Sync errors'))
                            ->helperText(__('JSON array with errors returned by Mercado Libre.'))
                            ->rows(4)
                            ->formatStateUsing(fn ($state) => blank($state) ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : json_decode($state, true))
                            ->rule('json')
                            ->columnSpanFull(),

                    ]),

                Section::make(__('Meta product'))
                    ->relationship('productMeta')
                    ->description(__('Product data synchronized for Meta.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        Toggle::make('is_active')->translateLabel()
                            ->label(__('Enabled for Meta'))
                            ->default(false)
                            ->columnSpanFull(),

                        Select::make('status')->translateLabel()
                            ->label(__('Status'))
                            ->options([
                                'draft' => __('Draft'),
                                'pending' => __('Pending'),
                                'active' => __('Active'),
                                'rejected' => __('Rejected'),
                            ])
                            ->default('draft')
                            ->required(),

                        TextInput::make('meta_id')->translateLabel()
                            ->label(__('Meta ID'))
                            ->maxLength(255),

                        TextInput::make('permalink')->translateLabel()
                            ->label(__('Permalink'))
                            ->url()
                            ->maxLength(2000),

                        DateTimePicker::make('last_synced_at')->translateLabel()
                            ->label(__('Last synchronized')),

                        TextInput::make('title')->translateLabel()
                            ->label(__('Meta title'))
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')->translateLabel()
                            ->label(__('Meta description'))
                            ->rows(4)
                            ->columnSpanFull(),

                        Select::make('availability')->translateLabel()
                            ->label(__('Availability'))
                            ->options([
                                'in stock' => __('In stock'),
                                'out of stock' => __('Out of stock'),
                                'preorder' => __('Preorder'),
                                'available for order' => __('Available for order'),
                            ]),

                        Select::make('condition')->translateLabel()
                            ->label(__('Condition'))
                            ->options([
                                'new' => __('New'),
                                'used' => __('Used'),
                                'refurbished' => __('Refurbished'),
                            ])
                            ->default('new'),

                        TextInput::make('price')->translateLabel()
                            ->label(__('Price'))
                            ->maxLength(255),

                        TextInput::make('link')->translateLabel()
                            ->label(__('Product link'))
                            ->url()
                            ->maxLength(2000)
                            ->columnSpanFull(),

                        TextInput::make('item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->maxLength(255),

                        TextInput::make('color')->translateLabel()
                            ->label(__('Color'))
                            ->maxLength(255),

                        TextInput::make('size')->translateLabel()
                            ->label(__('Size'))
                            ->maxLength(255),

                        TextInput::make('google_product_category')->translateLabel()
                            ->label(__('Google product category'))
                            ->maxLength(255),

                        TextInput::make('product_type')->translateLabel()
                            ->label(__('Product type'))
                            ->maxLength(255),

                        TextInput::make('sale_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->numeric(),

                        DateTimePicker::make('sale_price_start')->translateLabel()
                            ->label(__('Sale start')),

                        DateTimePicker::make('sale_price_end')->translateLabel()
                            ->label(__('Sale end')),

                        Textarea::make('sync_errors')->translateLabel()
                            ->label(__('Sync errors'))
                            ->helperText(__('JSON array with errors returned by Meta.'))
                            ->rows(4)
                            ->formatStateUsing(fn ($state) => blank($state) ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : json_decode($state, true))
                            ->rule('json')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function filenameDescription(string $relationship, string $kind): TextInput
    {
        return TextInput::make('filename_description')->translateLabel()
            ->label(__('File name description'))
            ->helperText(__('The file name description is required and must be unique for each :kind. It is used when uploading or replacing the file.', ['kind' => __($kind)]))
            ->maxLength(100)
            ->required()
            ->rules([
                fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $relationship, $kind): void {
                    if (! is_string($value) || blank($value)) {
                        return;
                    }

                    $slug = ProductImageStorage::descriptionSlug($value);
                    if ($slug === '') {
                        $fail(__('The image description must contain letters or numbers.'));

                        return;
                    }

                    $descriptions = collect($get("../../{$relationship}") ?? [])
                        ->pluck('filename_description')
                        ->filter(fn ($description): bool => is_string($description) && filled($description))
                        ->map(fn (string $description): string => ProductImageStorage::descriptionSlug($description));

                    if ($descriptions->filter(fn (string $description): bool => $description === $slug)->count() > 1) {
                        $fail(__('The file name description must be unique for each :kind.', ['kind' => __($kind)]));

                        return;
                    }
                },
            ]);
    }
}
