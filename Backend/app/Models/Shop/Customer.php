<?php

namespace App\Models\Shop;

use App\Models\Address;
use App\Models\Comment;
use App\Notifications\AppEmailVerificationNotification;
use App\Notifications\EmailVerificationNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Customer extends Authenticatable implements MustVerifyEmail, HasMedia
{
    use Notifiable;
    use HasFactory;
    use SoftDeletes;
    use HasApiTokens;
    use InteractsWithMedia;

    /**
     * The database connection that should be used by the model.
     *
     * @var string
     */
    //protected $connection = 'mastodon';

    /**
     * @var string
     */
    protected $table = 'shop_customers';
    //protected $table = 'users';

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'birthday' => 'date',
        'email_verified_at' => 'datetime',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function sendEmailVerificationNotification()
    {
        $this->notify(new AppEmailVerificationNotification());
    }

    /** @return MorphToMany<Address> */
    public function addresses(): MorphToMany
    {
        return $this->morphToMany(Address::class, 'addressable');
    }

    /** @return HasMany<Comment> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasManyThrough<Payment> */
    public function carts(): HasManyThrough
    {
        return $this->hasManyThrough(Product::class, CustomerCart::class, 'customer_id', 'id', 'id', 'id');
    }

    /** @return HasManyThrough<Payment> */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Order::class, 'shop_customer_id', 'paymentable_id')->where('paymentable_type', 'App\Models\Shop\Order');
    }

    public function getPhotoAttribute()
    {
        return $this->firstGalleryMedia?->getUrl();
    }

    public function firstGalleryMedia(): MorphOne
    {
        return $this->morphOne(config('media-library.media_model'), 'model')
            ->where('collection_name', 'photo');
            //->where('order_column', 1);
    }

    //Registering media
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }
}
