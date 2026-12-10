<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table = 'ajobmart_orders';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'order_number',
        'user_id',
        'referred_by_customer_id',
        'referred_by_user_id',
        'referred_by_name',
        'address_id',
        'subtotal',
        'shipping_charge',
        'actual_shipping',
        'cashback_deduct',
        'platform_fee',
        'included_shipping',
        'total_amount',

        // WOW discount details
        'wow_eligible_subtotal',
        'product_wow_discount',
        'payment_wow_discount',
        'wow_discount_rate',

        'purchase_type',

        'payment_method',
        'payment_gateway',
        'payment_status',
        'order_status',
        'razorpay_order_id',
        'razorpay_payment_id',
        'stock_deducted',
        'stock_restored',
        'qr_token',
    ];

    protected $useTimestamps = true;


    public function getOrderItems(int $orderId): array
    {
        return $this->db->table('ajobmart_order_items')
            ->where('order_id', $orderId)
            ->get()
            ->getResultArray();
    }

    
}
