<?php

namespace App\Models;

use CodeIgniter\Model;

class SellerBankDetailsModel extends Model
{
    protected $table            = 'seller_bank_details';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'seller_id',
        'account_holder_name',
        'bank_name',
        'account_number_encrypted',
        'account_last_four',
        'ifsc_code',
        'branch_name',
        'account_type',
        'upi_id',
        'verification_status',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}