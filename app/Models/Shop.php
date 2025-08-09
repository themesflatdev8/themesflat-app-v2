<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Shop extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $table = 'shops';

    protected $fillable = [
        'id',
        'name',
        'shopify_domain',
        'domain',
        'shopify_plan',
        'shopify_theme',
        'email',
        'phone',
        'app_status',
        'app_version',
        'billing_on',
        'cancelled_on',
        'deleted_at',
        'access_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'access_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'app_status' => 'boolean',
        'billing_on' => 'datetime',
        'cancelled_on' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}
