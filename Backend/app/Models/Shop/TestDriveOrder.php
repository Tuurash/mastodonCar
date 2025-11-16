<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class TestDriveOrder extends Model
{
    use HasFactory;
    use SoftDeletes;
    use Notifiable;

    protected $table = 'shop_testdrive_orders';

  	protected $appends = ['payment_status', 'payment_link'];

    //Account number generation
    public static function generateUniqueOrderNum()
    {
        try {
            $lastRecord = TestDriveOrder::whereNotNull('number')->orderBy('number', 'desc')->first();

            if ($lastRecord != null) {
                //$code = $lastRecord->number + 1;
                preg_match_all('/\d+/', $lastRecord->number, $matches);
                $code = 'TD'.($matches[0][0] + 1);
            } else {
                $code = 'TD100001';
            }
        } catch (\Throwable $th) {
            $code = 'TD' . random_int(100000, 109999);
        }

        return $code;
    }

  	public function paymentLink(){
        return route('testDrivePayment', ['request_id' => encrypt($this->number)]);
        //return url( '/ssl-pay?request_id='.encrypt($this->number) );;
    }

  	public function getPaymentStatusAtrribute($value=null){
        $value = $this->payment_status;
        if($value=='1' || $value=='Processing' || $value == 'Complete'){
            return 1;
        }
        return 0;
    }

    //Test drive
    public function testdrive()
    {
        return $this->belongsTo(TestDrive::class, 'testdrive_id');
    }

    /** @return BelongsTo<Customer,self> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'shop_customer_id');
    }

    //Test drive
    public function product()
    {
        return $this->belongsTo(Product::class, 'shop_product_id', 'id');
    }

    //Test drive
    public function addon()
    {
        return $this->belongsTo(TestDriveAddon::class, 'addon_id');
    }

    /**
     * Get all of the order's comments.
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'paymentable');
    }
}
