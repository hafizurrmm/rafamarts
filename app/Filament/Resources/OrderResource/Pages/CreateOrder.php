<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;

/** ফোন/ফেসবুক/হোয়াটসঅ্যাপে পাওয়া অর্ডার হাতে এন্ট্রি করার পেজ */
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'নতুন অর্ডার';
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('কাস্টমার')->schema([
                Forms\Components\TextInput::make('customer_name')->label('নাম')->required(),
                Forms\Components\TextInput::make('customer_phone')->label('ফোন')->tel()->required(),
                Forms\Components\Textarea::make('customer_address')->label('ঠিকানা')->required()->columnSpanFull(),
                Forms\Components\Textarea::make('customer_note')->label('নোট')->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('পণ্য')->schema([
                Forms\Components\Repeater::make('items')
                    ->label('')
                    ->relationship()
                    ->minItems(1)
                    ->addActionLabel('+ আরেকটি পণ্য')
                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data) {
                        $data['product_name'] = Product::whereKey($data['product_id'])->value('name') ?? 'পণ্য';

                        return $data;
                    })
                    ->schema([
                        Forms\Components\Select::make('product_id')->label('প্রোডাক্ট')->required()->searchable()
                            ->options(fn () => Product::orderBy('name')->pluck('name', 'id'))
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set) => $set('price', Product::whereKey($state)->value('price'))),
                        Forms\Components\TextInput::make('quantity')->label('পরিমাণ')->numeric()->default(1)->minValue(1)->required(),
                        Forms\Components\TextInput::make('price')->label('দাম')->numeric()->prefix('৳')->required(),
                    ])->columns(3),
            ]),

            Forms\Components\Section::make('ডেলিভারি ও পেমেন্ট')->schema([
                Forms\Components\Select::make('source')->label('সোর্স')->options(Order::SOURCES)->default('phone')->required(),
                Forms\Components\Select::make('status')->label('স্ট্যাটাস')->options(OrderResource::STATUS_OPTIONS)->default('processing')->required(),
                Forms\Components\Select::make('delivery_zone')->label('ডেলিভারি জোন')->options(Order::ZONE_LABELS)->live()->required()
                    ->afterStateUpdated(fn ($state, callable $set) => $set('delivery_charge', Order::allDeliveryCharges()[$state] ?? 0)),
                Forms\Components\TextInput::make('delivery_charge')->label('ডেলিভারি চার্জ')->numeric()->prefix('৳')->default(0)->required(),
                Forms\Components\TextInput::make('discount')->label('ডিসকাউন্ট')->numeric()->prefix('৳')->default(0),
                Forms\Components\Select::make('payment_method')->label('পেমেন্ট')->options(Order::PAYMENT_LABELS)->default('cod')->required(),
            ])->columns(3),
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sub_total'] = 0;
        $data['total_amount'] = 0; // আইটেম সেভ হলে মডেল নিজেই হিসাব করে নেয়

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('index');
    }
}
