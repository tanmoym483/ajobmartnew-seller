<?php

namespace App\Models;

use CodeIgniter\Model;

class SellerAddressModel extends Model
{
    protected $table            = 'ajobmart_seller_addresses';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'seller_id',
        'contact_name',
        'mobile',
        'pincode',
        'state',
        'city',
        'address_line1',
        'address_line2',
        'landmark',
        'is_default',
        'is_active',
    ];

    protected $useTimestamps = false;
}