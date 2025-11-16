<?php

namespace App\Filament\Resources\Shop\OrderResource\Pages;

use App\Filament\Resources\Shop\OrderResource;
use App\Models\Shop\ShippingCharge;
use App\Notifications\OrderStatusUpdate;
use App\Services\OTP\Ajura;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditOrder extends EditRecord
{
    //protected $oldRecord = null;
    protected static string $resource = OrderResource::class;

    protected function getActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\RestoreAction::make(),
            Actions\ForceDeleteAction::make(),
        ];
    }

    /* protected function beforeSave() {
        $this->oldRecord = $this->record;
    } */

    protected function afterSave(): void
    {
        /** @var Order $order */
        $order = $this->record;

        //update
        $subtotal = $order->items->sum(function($item) {
            return $item->qty * $item->unit_price;
        });

        $order->subtotal = $subtotal;
        $order->total_price = $subtotal - $order->discount_amount;

        if($order->address && $order->address?->city != null) {
            $shippingCharge = ShippingCharge::select('id', 'inside_dhaka', 'outside_dhaka')->first();
            $order->shipping_price = Str::contains($order->address?->city, 'dhaka', ignoreCase: true) ? $shippingCharge->inside_dhaka : $shippingCharge->outside_dhaka;
        }

        $order->save();

        //dd($order->status->value);

        $orderStatus = $order->status->value;
        //Sending update notification
        if($order->wasChanged('status') && strtolower($orderStatus) != 'new') {
            try {
                $customer = $order->customer;
                if ($customer->email) {
                    $customer->notify(new OrderStatusUpdate($order->number, $orderStatus));
                }

                if ($customer->phone) {
                    $message = config("app.name", "Mastodon ");
                    if(strtolower($orderStatus) == 'processing'){
                        $message .= ' your order #' . $order->number. ' is being '.$orderStatus;
                    } else {
                        $message .= ' your order #' . $order->number. ' has been '.$orderStatus;
                    }

                    $message .= ', Thank you!';
                    $smsResponse = (new Ajura())->send($customer->phone, env('APP_NAME'), $message, null);
                }
            } catch (\Throwable $th) {
                //throw $th;
            }
        }

        /** @var User $user */
        //$user = auth()->user();

        /* Notification::make()
            ->title('New order')
            ->icon('heroicon-o-shopping-bag')
            ->body("**{$order->customer?->name} ordered {$order->items->count()} products.**")
            ->actions([
                Action::make('View')
                    ->url(OrderResource::getUrl('edit', ['record' => $order])),
            ])
            ->sendToDatabase($user); */
    }
}
