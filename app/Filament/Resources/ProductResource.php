<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'প্রোডাক্ট';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Product Info')->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state) . '-' . Str::random(5))),

                Forms\Components\TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),

                Forms\Components\Select::make('category_id')
                    ->label('Category (ঐচ্ছিক)')
                    ->helperText('ক্যাটাগরি না থাকলেও প্রোডাক্ট পোস্ট করা যাবে। চাইলে এখান থেকেই নতুন ক্যাটাগরি বানাতে পারেন।')
                    ->options(fn () => Category::orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->placeholder('— ক্যাটাগরি ছাড়া —')
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')->label('ক্যাটাগরির নাম')->required()->maxLength(255),
                    ])
                    ->createOptionUsing(function (array $data) {
                        $slug = \Illuminate\Support\Str::slug($data['name']) ?: 'category';
                        $base = $slug; $i = 2;
                        while (Category::where('slug', $slug)->exists()) { $slug = $base . '-' . $i++; }

                        return Category::create(['name' => $data['name'], 'slug' => $slug, 'is_active' => true])->getKey();
                    }),

                Forms\Components\RichEditor::make('description')
                    ->label('বিস্তারিত বর্ণনা')
                    ->helperText('প্রোডাক্ট পেজের নিচে "বর্ণনা" ট্যাবে দেখাবে (হেডিং, বোল্ড, লিস্ট, ছবি ব্যবহার করা যাবে)।')
                    ->toolbarButtons(['h2', 'h3', 'bold', 'italic', 'underline', 'bulletList', 'orderedList', 'blockquote', 'link', 'attachFiles', 'undo', 'redo'])
                    ->fileAttachmentsDirectory('product-descriptions')
                    ->columnSpanFull(),

            ])->columns(2),

            Forms\Components\Section::make('Media')
                ->description('মূল ছবি প্রোডাক্ট কার্ডে দেখায়; গ্যালারির ছবিগুলো প্রোডাক্ট পেজে নিচে থাম্বনেইল হিসেবে দেখায়।')
                ->schema([
                    Forms\Components\FileUpload::make('image')
                        ->label('মূল ছবি')
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->visibility('public')
                        ->imageEditor()
                        ->maxSize(4096)
                        ->helperText('PNG, JPG বা WebP, সর্বোচ্চ ৪ MB।')
                        ->hintAction(static::libraryAction('image', false)),

                    Forms\Components\FileUpload::make('gallery')
                        ->label('গ্যালারি')
                        ->image()
                        ->multiple()
                        ->reorderable()
                        ->appendFiles()
                        ->panelLayout('grid')
                        ->disk('public')
                        ->directory('products')
                        ->visibility('public')
                        ->maxFiles(10)
                        ->maxSize(4096)
                        ->helperText('একাধিক ছবি দিন, টেনে সাজানো যাবে। সর্বোচ্চ ১০টি, প্রতিটি ৪ MB পর্যন্ত।')
                        ->hintAction(static::libraryAction('gallery', true)),

                    Forms\Components\TextInput::make('video_url')
                        ->label('Video URL (ঐচ্ছিক)')
                        ->url()
                        ->placeholder('https://www.youtube.com/watch?v=...')
                        ->columnSpanFull(),
                ])->columns(2),

            Forms\Components\Section::make('Pricing & Stock')->schema([
                Forms\Components\TextInput::make('price')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),

                Forms\Components\TextInput::make('cost_price')
                    ->label('ক্রয়মূল্য (Cost)')
                    ->numeric()
                    ->prefix('৳')
                    ->helperText('শুধু আপনি দেখবেন — ড্যাশবোর্ডের লাভের হিসাবে লাগে।'),

                Forms\Components\TextInput::make('compare_price')
                    ->numeric()
                    ->prefix('৳')
                    ->helperText('Original price shown with strikethrough, for discount badge.'),

                Forms\Components\TextInput::make('stock')
                    ->numeric()
                    ->default(0)
                    ->required(),

                Forms\Components\TextInput::make('sku')
                    ->label('SKU'),

                Forms\Components\Toggle::make('is_flash_sale')
                    ->label('Show in Flash Sale'),

                Forms\Components\Toggle::make('is_active')
                    ->default(true),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // "category.name" কলামটা দেখাতে প্রতিটা রো-র জন্য আলাদা করে category কোয়েরি
            // চালানো এড়াতে (N+1 প্রবলেম) — এক কোয়েরিতেই সব ক্যাটাগরি এক সাথে লোড হয়।
            ->modifyQueryUsing(fn ($query) => $query->with('category'))
            ->columns([
            Tables\Columns\ImageColumn::make('image'),
            Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('category.name')->label('Category')->sortable(),
            Tables\Columns\TextColumn::make('price')->money('BDT')->sortable(),
            Tables\Columns\TextColumn::make('compare_price')->money('BDT')->toggleable(),
            Tables\Columns\TextColumn::make('stock')->sortable(),
            Tables\Columns\IconColumn::make('is_flash_sale')->boolean()->label('Flash'),
            Tables\Columns\IconColumn::make('is_active')->boolean(),
        ])
        ->filters([
            Tables\Filters\SelectFilter::make('category_id')
                ->label('Category')
                ->options(Category::pluck('name', 'id')),
            Tables\Filters\TernaryFilter::make('is_flash_sale'),
        ])
        ->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make(),
        ])
        ->bulkActions([
            Tables\Actions\BulkActionGroup::make([
                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ]);
    }

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        if (static::class !== self::class) {
            return $items;
        }

        return array_map(fn ($item) => $item->isActiveWhen(fn () => true), $items);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }

    /** মিডিয়া লাইব্রেরি (সব আপলোড করা ছবি) থেকে আগে আপলোড করা ছবি বাছাইয়ের অ্যাকশন */
    protected static function libraryAction(string $field, bool $multiple): Forms\Components\Actions\Action
    {
        return Forms\Components\Actions\Action::make('pick_' . $field)
            ->label('লাইব্রেরি থেকে বাছুন')
            ->icon('heroicon-o-photo')
            ->modalHeading('মিডিয়া লাইব্রেরি')
            ->modalWidth('5xl')
            ->modalSubmitActionLabel('বাছাই করুন')
            ->form([
                Forms\Components\CheckboxList::make('picked')->label('')->options(fn () => static::libraryOptions())->allowHtml()->columns(5)->gridDirection('row')
                    ->helperText($multiple ? 'এক বা একাধিক ছবিতে টিক দিন।' : 'একটি ছবিতে টিক দিন (একাধিক দিলে প্রথমটি নেওয়া হবে)।'),
            ])
            ->action(function (array $data, Forms\Set $set, Forms\Get $get) use ($field, $multiple) {
                $picked = $data['picked'] ?? null;
                if (! $picked) {
                    return;
                }
                if ($multiple) {
                    $cur = array_values((array) ($get($field) ?? []));
                    $set($field, array_values(array_unique(array_merge($cur, (array) $picked))));
                } else {
                    $set($field, [(string) (is_array($picked) ? reset($picked) : $picked)]);
                }
            });
    }

    /** media/ ফোল্ডারের সর্বশেষ ৬০টি ছবি (থাম্বনেইলসহ) */
    protected static function libraryOptions(): array
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $files = collect($disk->allFiles())
            ->filter(fn ($f) => ! str_starts_with($f, 'livewire-tmp/') && preg_match('/\.(jpe?g|png|webp|gif)$/i', $f))
            ->sortByDesc(fn ($f) => $disk->lastModified($f))
            ->take(60);

        return $files->mapWithKeys(fn ($f) => [
            $f => '<img src="' . e(asset('storage/' . $f)) . '" style="width:100%;height:90px;object-fit:cover;border-radius:6px" loading="lazy">',
        ])->all();
    }
}
