<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
        use HasFactory;

    protected $fillable = [
        'user_id',
        'total_amount',
        'status',
        'payment_status',
        'shipping_address'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Accessors
    public function getFormattedTotalAttribute()
    {
        return '$' . number_format($this->total_amount, 2);
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            'pending' => 'badge-warning',
            'processing' => 'badge-info',
            'shipped' => 'badge-primary',
            'delivered' => 'badge-success',
            'cancelled' => 'badge-danger'
        ];
        
        return $badges[$this->status] ?? 'badge-secondary';
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Pending',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled'
        ];
        
        return $labels[$this->status] ?? ucfirst($this->status);
    }

    public function getPaymentStatusBadgeAttribute()
    {
        $badges = [
            'unpaid' => 'badge-danger',
            'paid' => 'badge-success',
            'refunded' => 'badge-warning'
        ];
        
        return $badges[$this->payment_status] ?? 'badge-secondary';
    }

    public function getPaymentStatusLabelAttribute()
    {
        $labels = [
            'unpaid' => 'Unpaid',
            'paid' => 'Paid',
            'refunded' => 'Refunded'
        ];
        
        return $labels[$this->payment_status] ?? ucfirst($this->payment_status);
    }

    public function getItemCountAttribute()
    {
        return $this->orderItems()->sum('quantity');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    public function scopeShipped($query)
    {
        return $query->where('status', 'shipped');
    }

    public function scopeDelivered($query)
    {
        return $query->where('status', 'delivered');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    // Helper methods
    public function updateTotal()
    {
        $total = $this->orderItems()->sum(\DB::raw('price * quantity'));
        $this->total_amount = $total;
        $this->save();
        
        return $this;
    }

    public function markAsPaid()
    {
        $this->payment_status = 'paid';
        return $this->save();
    }

    public function markAsRefunded()
    {
        $this->payment_status = 'refunded';
        return $this->save();
    }

    public function updateStatus($newStatus)
    {
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        
        if (in_array($newStatus, $validStatuses)) {
            $this->status = $newStatus;
            return $this->save();
        }
        
        return false;
    }

    public function canBeCancelled()
    {
        return in_array($this->status, ['pending', 'processing']);
    }

    public function isDelivered()
    {
        return $this->status === 'delivered';
    }

    // Boot method to handle events
    protected static function boot()
    {
        parent::boot();
        
        static::deleting(function ($order) {
            // Optionally handle what happens when order is deleted
            // For example, restore product stock
            foreach ($order->orderItems as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increaseStock($item->quantity);
                }
            }
        });
    }

}
