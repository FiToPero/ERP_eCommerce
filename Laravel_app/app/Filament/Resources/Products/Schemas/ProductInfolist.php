<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextEntry::make('id')->translateLabel()
                    ->label(__('ID')),

                TextEntry::make('name')->translateLabel()
                    ->label(__('Name')),

                TextEntry::make('productWebEcommerce.category.name')->translateLabel()
                    ->label(__('Category')),

                TextEntry::make('sku')->translateLabel()
                    ->label(__('SKU')),

                TextEntry::make('slug')->translateLabel(),

                TextEntry::make('short_description')->translateLabel()
                    ->label(__('Short description'))
                    ->columnSpanFull(),

                TextEntry::make('description')->translateLabel()
                    ->label(__('Description'))
                    ->placeholder('-')
                    ->columnSpanFull(),

                TextEntry::make('brand')->translateLabel()
                    ->label(__('Brand'))
                    ->placeholder('-'),

                TextEntry::make('barcode')->translateLabel()
                    ->label(__('Barcode'))
                    ->placeholder('-'),

                TextEntry::make('mpn')->translateLabel()
                    ->label(__('MPN'))
                    ->placeholder('-'),

                TextEntry::make('condition')->translateLabel()
                    ->label(__('Condition'))
                    ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new'         => 'success',
                        'refurbished' => 'warning',
                        'used'        => 'danger',
                        default       => 'gray',
                    }),

                IconEntry::make('identifier_exists')->translateLabel()
                    ->label(__('Valid identifiers'))
                    ->boolean(),

                TextEntry::make('availability_date')->translateLabel()
                    ->label(__('Availability date'))
                    ->dateTime()
                    ->placeholder('-'),

                Section::make(__('Product Details'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('productDetail.color')->translateLabel()
                            ->label(__('Color'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.size')->translateLabel()
                            ->label(__('Size'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.size_type')->translateLabel()
                            ->label(__('Size Type'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.size_system')->translateLabel()
                            ->label(__('Size System'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.material')->translateLabel()
                            ->label(__('Material'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.pattern')->translateLabel()
                            ->label(__('Pattern'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.gender')->translateLabel()
                            ->label(__('Gender'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.age_group')->translateLabel()
                            ->label(__('Age Group'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.product_length')->translateLabel()
                            ->label(__('Product length'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.product_width')->translateLabel()
                            ->label(__('Product width'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.product_height')->translateLabel()
                            ->label(__('Product height'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.product_weight')->translateLabel()
                            ->label(__('Product weight'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.product_dimension_unit')->translateLabel()
                            ->label(__('Dimension unit'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.product_weight_unit')->translateLabel()
                            ->label(__('Weight unit'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.specifications')->translateLabel()
                            ->label(__('Specifications'))
                            ->getStateUsing(fn (Product $record): ?string => self::formatJson($record->productDetail?->specifications))
                            ->placeholder('-')
                            ->extraAttributes(['style' => 'white-space: pre-wrap'])
                            ->columnSpanFull(),

                        TextEntry::make('productDetail.product_highlights')->translateLabel()
                            ->label(__('Product highlights'))
                            ->getStateUsing(fn (Product $record): ?string => self::formatJson($record->productDetail?->product_highlights))
                            ->placeholder('-')
                            ->extraAttributes(['style' => 'white-space: pre-wrap'])
                            ->columnSpanFull(),

                        TextEntry::make('productDetail.custom_label_0')->translateLabel()
                            ->label(__('Custom label 0'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.custom_label_1')->translateLabel()
                            ->label(__('Custom label 1'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.custom_label_2')->translateLabel()
                            ->label(__('Custom label 2'))
                            ->placeholder('-'),

                        TextEntry::make('productDetail.custom_label_3')->translateLabel()
                            ->label(__('Custom label 3'))
                            ->placeholder('-'),

                        IconEntry::make('productDetail.is_adult')->translateLabel()
                            ->label(__('Adult product'))
                            ->boolean()
                            ->placeholder('-'),

                        IconEntry::make('productDetail.is_bundle')->translateLabel()
                            ->label(__('Bundle'))
                            ->boolean()
                            ->placeholder('-'),
                    ]),

                RepeatableEntry::make('images')->translateLabel()
                    ->label(__('Image data'))
                    ->getStateUsing(fn (Product $record) => $record->images)
                    ->schema([
                        ImageEntry::make('url')->translateLabel()
                            ->label(__('Image'))
                            ->imageHeight(120),
                        TextEntry::make('filename_description')->translateLabel()
                            ->label(__('File name description')),
                        TextEntry::make('alt_text')->translateLabel()
                            ->label(__('Text alternative'))
                            ->placeholder('-'),
                        TextEntry::make('title')->translateLabel()
                            ->label(__('Image title'))
                            ->placeholder('-'),
                        TextEntry::make('description')->translateLabel()
                            ->label(__('Description for the image'))
                            ->placeholder('-'),
                    ])
                    ->columnSpanFull(),

                RepeatableEntry::make('videos')->translateLabel()
                    ->label(__('Product videos'))
                    ->getStateUsing(fn (Product $record) => $record->videos)
                    ->schema([
                        TextEntry::make('filename_description')->translateLabel()
                            ->label(__('File name description')),
                        TextEntry::make('title')->translateLabel()
                            ->label(__('Video title'))
                            ->placeholder('-'),
                        TextEntry::make('description')->translateLabel()
                            ->label(__('Description for the video'))
                            ->placeholder('-'),
                        ViewEntry::make('url')->translateLabel()
                            ->label(__('Video'))
                            ->view('filament.infolists.components.product-video')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make(__('Product for ecommerce website').': ECOMMERCE')
                    ->description(__('Product data synchronized for the website.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        IconEntry::make('productWebEcommerce.is_active')->translateLabel()
                            ->label(__('Enabled for ecommerce website').': ECOMMERCE')
                            ->boolean(),

                        TextEntry::make('productWebEcommerce.link')->translateLabel()
                            ->label(__('Product link'))
                            ->url(fn (?string $state) => $state)
                            ->openUrlInNewTab()
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productWebEcommerce.seo_title')->translateLabel()
                            ->label(__('SEO title'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productWebEcommerce.seo_description')->translateLabel()
                            ->label(__('Meta description'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productWebEcommerce.sale_price')->translateLabel()
                            ->label(__('Sale price'))
                            ->placeholder('-'),

                        TextEntry::make('productWebEcommerce.offer_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->placeholder('-'),

                        TextEntry::make('productWebEcommerce.item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->placeholder('-'),

                        TextEntry::make('productWebEcommerce.sale_price_start')->translateLabel()
                            ->label(__('Sale start'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productWebEcommerce.sale_price_end')->translateLabel()
                            ->label(__('Sale end'))
                            ->dateTime()
                            ->placeholder('-'),
                    ]),

                Section::make(__('Product for ecommerce website').': VENTAS')
                    ->description(__('Product data synchronized for the website.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        IconEntry::make('productWebVenta.is_active')->translateLabel()
                            ->label(__('Enabled for ecommerce website').': VENTAS')
                            ->boolean(),

                        TextEntry::make('productWebVenta.link')->translateLabel()
                            ->label(__('Product link'))
                            ->url(fn (?string $state) => $state)
                            ->openUrlInNewTab()
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productWebVenta.seo_title')->translateLabel()
                            ->label(__('SEO title'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productWebVenta.seo_description')->translateLabel()
                            ->label(__('Meta description'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productWebVenta.sale_price')->translateLabel()
                            ->label(__('Sale price'))
                            ->placeholder('-'),

                        TextEntry::make('productWebVenta.offer_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->placeholder('-'),

                        TextEntry::make('productWebVenta.item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->placeholder('-'),

                        TextEntry::make('productWebVenta.sale_price_start')->translateLabel()
                            ->label(__('Sale start'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productWebVenta.sale_price_end')->translateLabel()
                            ->label(__('Sale end'))
                            ->dateTime()
                            ->placeholder('-'),
                    ]),


                Section::make(__('Google Merchant Center'))
                    ->description(__('Product data synchronized for Google Shopping.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        IconEntry::make('productGoogle.is_active')->translateLabel()
                            ->label(__('Enabled for Google'))
                            ->boolean(),

                        TextEntry::make('productGoogle.status')->translateLabel()
                            ->label(__('Status'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->badge()
                            ->color(fn (?string $state): string => match ($state) {
                                'active' => 'success',
                                'pending' => 'warning',
                                'disapproved' => 'danger',
                                'draft' => 'gray',
                                default => 'gray',
                            })
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.google_id')->translateLabel()
                            ->label(__('Google ID'))
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.last_synced_at')->translateLabel()
                            ->label(__('Last synchronized'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.google_url')->translateLabel()
                            ->label(__('Google URL'))
                            ->url(fn (?string $state) => $state)
                            ->openUrlInNewTab()
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productGoogle.title')->translateLabel()
                            ->label(__('Google title'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productGoogle.description')->translateLabel()
                            ->label(__('Google description'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productGoogle.link')->translateLabel()
                            ->label(__('Product link'))
                            ->url(fn (?string $state) => $state)
                            ->openUrlInNewTab()
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productGoogle.price')->translateLabel()
                            ->label(__('Price'))
                            ->money('USD')
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.currency')->translateLabel()
                            ->label(__('Currency'))
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.availability')->translateLabel()
                            ->label(__('Availability'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->badge()
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.google_product_category')->translateLabel()
                            ->label(__('Google product category'))
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.product_type')->translateLabel()
                            ->label(__('Product type'))
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.sale_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->money('USD')
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.sale_price_start')->translateLabel()
                            ->label(__('Sale start'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.sale_price_end')->translateLabel()
                            ->label(__('Sale end'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productGoogle.sync_errors')->translateLabel()
                            ->label(__('Sync errors'))
                            ->formatStateUsing(fn ($state) => blank($state) ? '-' : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),

                    ]),

                Section::make(__('MercadoLibre'))
                    ->description(__('Product data synchronized for MercadoLibre.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        IconEntry::make('productMercadolibre.is_active')->translateLabel()
                            ->label(__('Enabled for MercadoLibre'))
                            ->boolean(),

                        TextEntry::make('productMercadolibre.status')->translateLabel()
                            ->label(__('Status'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->badge()
                            ->color(fn (?string $state): string => match ($state) {
                                'active' => 'success',
                                'pending' => 'warning',
                                'paused' => 'warning',
                                'error' => 'danger',
                                'draft' => 'gray',
                                default => 'gray',
                            })
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.ml_id')->translateLabel()
                            ->label(__('MercadoLibre ID'))
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.ml_url')->translateLabel()
                            ->label(__('MercadoLibre URL'))
                            ->url(fn (?string $state) => $state)
                            ->openUrlInNewTab()
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.last_synced_at')->translateLabel()
                            ->label(__('Last synchronized'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.title')->translateLabel()
                            ->label(__('MercadoLibre title'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productMercadolibre.description')->translateLabel()
                            ->label(__('MercadoLibre description'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productMercadolibre.category_id')->translateLabel()
                            ->label(__('Category ID'))
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.price')->translateLabel()
                            ->label(__('Price'))
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.currency_id')->translateLabel()
                            ->label(__('Currency'))
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.available_quantity')->translateLabel()
                            ->label(__('Stock available'))
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.buying_mode')->translateLabel()
                            ->label(__('Buying mode'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->badge()
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.listing_type_id')->translateLabel()
                            ->label(__('Listing type ID'))
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.attributes')->translateLabel()
                            ->label(__('Attributes'))
                            ->formatStateUsing(fn ($state) => blank($state) ? '-' : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),

                        TextEntry::make('productMercadolibre.sale_terms')->translateLabel()
                            ->label(__('Sale terms'))
                            ->formatStateUsing(fn ($state) => blank($state) ? '-' : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),

                        TextEntry::make('productMercadolibre.shipping')->translateLabel()
                            ->label(__('Shipping'))
                            ->formatStateUsing(fn ($state) => blank($state) ? '-' : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),

                        TextEntry::make('productMercadolibre.warranty')->translateLabel()
                            ->label(__('Warranty'))
                            ->placeholder('-'),

                        TextEntry::make('productMercadolibre.variations')->translateLabel()
                            ->label(__('Variations'))
                            ->formatStateUsing(fn ($state) => blank($state) ? '-' : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),

                        TextEntry::make('productMercadolibre.sync_errors')->translateLabel()
                            ->label(__('Sync errors'))
                            ->formatStateUsing(fn ($state) => blank($state) ? '-' : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),

                    ]),

                Section::make(__('Meta product'))
                    ->description(__('Product data synchronized for Meta.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        IconEntry::make('productMeta.is_active')->translateLabel()
                            ->label(__('Enabled for Meta'))
                            ->boolean(),

                        TextEntry::make('productMeta.status')->translateLabel()
                            ->label(__('Status'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->badge()
                            ->color(fn (?string $state): string => match ($state) {
                                'active' => 'success',
                                'pending' => 'warning',
                                'rejected' => 'danger',
                                'draft' => 'gray',
                                default => 'gray',
                            })
                            ->placeholder('-'),

                        TextEntry::make('productMeta.meta_id')->translateLabel()
                            ->label(__('Meta ID'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.permalink')->translateLabel()
                            ->label(__('Permalink'))
                            ->url(fn (?string $state) => $state)
                            ->openUrlInNewTab()
                            ->placeholder('-'),

                        TextEntry::make('productMeta.last_synced_at')->translateLabel()
                            ->label(__('Last synchronized'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productMeta.title')->translateLabel()
                            ->label(__('Meta title'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productMeta.description')->translateLabel()
                            ->label(__('Meta description'))
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productMeta.availability')->translateLabel()
                            ->label(__('Availability'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->badge()
                            ->placeholder('-'),

                        TextEntry::make('productMeta.condition')->translateLabel()
                            ->label(__('Condition'))
                            ->formatStateUsing(fn (?string $state): ?string => self::translateState($state))
                            ->badge()
                            ->placeholder('-'),

                        TextEntry::make('productMeta.price')->translateLabel()
                            ->label(__('Price'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.link')->translateLabel()
                            ->label(__('Product link'))
                            ->url(fn (?string $state) => $state)
                            ->openUrlInNewTab()
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('productMeta.item_group_id')->translateLabel()
                            ->label(__('Item group ID'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.color')->translateLabel()
                            ->label(__('Color'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.size')->translateLabel()
                            ->label(__('Size'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.google_product_category')->translateLabel()
                            ->label(__('Google product category'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.product_type')->translateLabel()
                            ->label(__('Product type'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.sale_price')->translateLabel()
                            ->label(__('Offer price'))
                            ->placeholder('-'),

                        TextEntry::make('productMeta.sale_price_start')->translateLabel()
                            ->label(__('Sale start'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productMeta.sale_price_end')->translateLabel()
                            ->label(__('Sale end'))
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('productMeta.sync_errors')->translateLabel()
                            ->label(__('Sync errors'))
                            ->formatStateUsing(fn ($state) => blank($state) ? '-' : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->columnSpanFull(),
                    ]),

                TextEntry::make('created_at')->translateLabel()
                    ->label(__('Created'))
                    ->dateTime()
                    ->placeholder('-'),

                TextEntry::make('updated_at')->translateLabel()
                    ->label(__('Updated'))
                    ->dateTime()
                    ->placeholder('-'),

                TextEntry::make('deleted_at')->translateLabel()
                    ->label(__('Deleted'))
                    ->dateTime()
                    ->visible(fn (Product $record): bool => $record->trashed()),
            ]);
    }

    private static function formatJson(?array $state): ?string
    {
        return $state === null
            ? null
            : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private static function translateState(?string $state): ?string
    {
        if (blank($state)) {
            return $state;
        }

        return __(ucfirst(str_replace('_', ' ', $state)));
    }
}
