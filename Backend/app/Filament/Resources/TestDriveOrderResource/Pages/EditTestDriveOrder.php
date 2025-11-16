<?php

namespace App\Filament\Resources\TestDriveOrderResource\Pages;

use App\Filament\Resources\TestDriveOrderResource;
use App\Notifications\OrderStatusUpdate;
use App\Notifications\TestDriveScheduleUpdate;
use App\Notifications\TestDriveStatusUpdate;
use App\Services\OTP\Ajura;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Mail;

class EditTestDriveOrder extends EditRecord
{
    protected static string $resource = TestDriveOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var TestDriverOrder $order */
        $order = $this->record;

        $orderStatus = $order->status;
        //Sending update notification
        if($order->wasChanged('order_date') || $order->wasChanged('start_time')) {
            try {
                $customer = $order->customer;
                $testDateTime = Carbon::parse($order->order_date.' '.$order->start_time);
                $testDTFormat = $testDateTime->format('M d, Y \a\t h:i A');
                if ($order->email) {
                    //$customer->notify(new OrderStatusUpdate($order->number, $orderStatus));
                    $order->notify(new TestDriveScheduleUpdate($order->number, $orderStatus, $testDTFormat));
                }

                if ($order->phone) {
                    $message = config("app.name", "Mastodon ");
                    $message .= ' your test drive #' . $order->number. ' has been rescheduled on '.$testDTFormat;
                    $message .= '. Thank you!';
                    $smsResponse = (new Ajura())->send($order->phone, env('APP_NAME'), $message, null);
                }
            } catch (\Throwable $th) {
                //throw $th;
            }
        }else if($order->wasChanged('status') && strtolower($orderStatus) != 'new') {
            try {
                $customer = $order->customer;
                if ($order->email) {
                    $order->notify(new TestDriveStatusUpdate($order->number, $orderStatus));
                }

                if ($order->phone) {
                    $message = config("app.name", "Mastodon ");
                    if(strtolower($orderStatus) == 'processing'){
                        $message .= ' your test drive #' . $order->number. ' is being '.$orderStatus;
                    } else {
                        $message .= ' your test drive #' . $order->number. ' has been '.$orderStatus;
                    }

                    $message .= ', Thank you!';
                    $smsResponse = (new Ajura())->send($order->phone, env('APP_NAME'), $message, null);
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
