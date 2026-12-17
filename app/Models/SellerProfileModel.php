<?php

namespace App\Models;

use CodeIgniter\Model;

class SellerProfileModel extends Model
{
    protected $table            = 'seller_profiles';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'seller_id',
        'description',
        'address',
        'city',
        'state',
        'pincode',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}