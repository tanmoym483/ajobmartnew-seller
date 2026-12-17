<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\SellerModel;
use App\Models\SellerAddressModel;
use App\Models\SellerBankDetailsModel;

class SellerProfile extends BaseController
{
    protected $layout = 'layouts/dashboard/default_dashboard';

    protected SellerModel $sellers;
    protected SellerAddressModel $addresses;
    protected SellerBankDetailsModel $banks;

    public function __construct()
    {
        $this->sellers   = new SellerModel();
        $this->addresses = new SellerAddressModel();
        $this->banks     = new SellerBankDetailsModel();
    }

    private function sellerId(): int
    {
        return (int) session()->get('seller_id');
    }

    private function requireSeller()
    {
        if ($this->sellerId() <= 0) {
            return redirect()->to(site_url('seller/login'));
        }

        return null;
    }

    public function index()
    {
        if ($redirect = $this->requireSeller()) {
            return $redirect;
        }

        $sellerId = $this->sellerId();

        $seller = $this->sellers->find($sellerId);

        if (!$seller) {
            session()->remove('seller_id');
            return redirect()->to(site_url('seller/login'));
        }

        $addresses = $this->addresses
            ->where('seller_id', $sellerId)
            ->where('is_active', 1)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();

        $bank = $this->banks
            ->where('seller_id', $sellerId)
            ->first();

        return $this->view('seller/profile', [
            'title'     => 'Store Profile - Ajobmart',
            'seller'    => $seller,
            'addresses' => $addresses,
            'bank'      => $bank,
        ]);
    }

    public function saveBusiness()
    {
        if ($redirect = $this->requireSeller()) {
            return $redirect;
        }

        $sellerId = $this->sellerId();

        $rules = [
            'business_name' => 'required|min_length[2]|max_length[150]',
            'owner_name'    => 'required|min_length[2]|max_length[120]',
            'phone'         => 'permit_empty|max_length[25]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('error', $this->validator->listErrors());
        }

        $this->sellers->update($sellerId, [
            'business_name' => trim((string) $this->request->getPost('business_name')),
            'owner_name'    => trim((string) $this->request->getPost('owner_name')),
            'phone'         => trim((string) $this->request->getPost('phone')),
        ]);

        return redirect()->to(site_url('seller/profile'))
            ->with('success', 'Business profile updated successfully.');
    }

    public function saveAddress()
    {
        if ($redirect = $this->requireSeller()) {
            return $redirect;
        }

        $sellerId = $this->sellerId();
        $addressId = (int) $this->request->getPost('address_id');

        $rules = [
            'contact_name' => 'required|min_length[2]|max_length[150]',
            'mobile'       => 'required|min_length[10]|max_length[20]',
            'pincode'      => 'required|regex_match[/^[0-9]{6}$/]',
            'state'        => 'required|max_length[100]',
            'city'         => 'required|max_length[100]',
            'address_line1'=> 'required|max_length[255]',
            'address_line2'=> 'permit_empty|max_length[255]',
            'landmark'     => 'permit_empty|max_length[150]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('error', $this->validator->listErrors());
        }

        $data = [
            'contact_name'  => trim((string) $this->request->getPost('contact_name')),
            'mobile'        => trim((string) $this->request->getPost('mobile')),
            'pincode'       => trim((string) $this->request->getPost('pincode')),
            'state'         => trim((string) $this->request->getPost('state')),
            'city'          => trim((string) $this->request->getPost('city')),
            'address_line1' => trim((string) $this->request->getPost('address_line1')),
            'address_line2' => trim((string) $this->request->getPost('address_line2')),
            'landmark'      => trim((string) $this->request->getPost('landmark')),
        ];

        if ($addressId > 0) {
            $existing = $this->addresses
                ->where('id', $addressId)
                ->where('seller_id', $sellerId)
                ->first();

            if (!$existing) {
                return redirect()->back()
                    ->with('error', 'Address not found.');
            }

            $this->addresses->update($addressId, $data);
        } else {
            $data['seller_id'] = $sellerId;
            $data['is_default'] = 0;
            $data['is_active'] = 1;

            $this->addresses->insert($data);

            $addressId = (int) $this->addresses->getInsertID();

            $hasDefault = $this->addresses
                ->where('seller_id', $sellerId)
                ->where('is_active', 1)
                ->where('is_default', 1)
                ->first();

            if (!$hasDefault) {
                $this->setDefaultAddressRecord($sellerId, $addressId);
            }
        }

        return redirect()->to(site_url('seller/profile'))
            ->with('success', 'Pickup address saved successfully.');
    }

    public function deleteAddress()
    {
        if ($redirect = $this->requireSeller()) {
            return $redirect;
        }

        $sellerId = $this->sellerId();
        $addressId = (int) $this->request->getPost('address_id');

        $address = $this->addresses
            ->where('id', $addressId)
            ->where('seller_id', $sellerId)
            ->first();

        if (!$address) {
            return redirect()->back()
                ->with('error', 'Address not found.');
        }

        // Soft deactivate the address.
        $this->addresses->update($addressId, [
            'is_active' => 0,
            'is_default' => 0,
        ]);

        if ((int) $address['is_default'] === 1) {
            $next = $this->addresses
                ->where('seller_id', $sellerId)
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->first();

            if ($next) {
                $this->setDefaultAddressRecord(
                    $sellerId,
                    (int) $next['id']
                );
            }
        }

        return redirect()->to(site_url('seller/profile'))
            ->with('success', 'Pickup address removed.');
    }

    public function setDefaultAddress()
    {
        if ($redirect = $this->requireSeller()) {
            return $redirect;
        }

        $sellerId = $this->sellerId();
        $addressId = (int) $this->request->getPost('address_id');

        $address = $this->addresses
            ->where('id', $addressId)
            ->where('seller_id', $sellerId)
            ->where('is_active', 1)
            ->first();

        if (!$address) {
            return redirect()->back()
                ->with('error', 'Invalid pickup address.');
        }

        $this->setDefaultAddressRecord($sellerId, $addressId);

        return redirect()->to(site_url('seller/profile'))
            ->with('success', 'Default pickup address updated.');
    }

    private function setDefaultAddressRecord(int $sellerId, int $addressId): void
    {
        $this->db->transStart();

        $this->addresses
            ->where('seller_id', $sellerId)
            ->set(['is_default' => 0])
            ->update();

        $this->addresses
            ->where('id', $addressId)
            ->where('seller_id', $sellerId)
            ->set(['is_default' => 1])
            ->update();

        $this->db->transComplete();
    }

    public function saveBankDetails()
    {
        if ($redirect = $this->requireSeller()) {
            return $redirect;
        }

        $sellerId = $this->sellerId();

        $existing = $this->banks
            ->where('seller_id', $sellerId)
            ->first();

        $accountNumber = preg_replace(
            '/\s+/',
            '',
            (string) $this->request->getPost('account_number')
        );

        $rules = [
            'account_holder_name' => 'required|min_length[2]|max_length[150]',
            'bank_name'           => 'required|max_length[150]',
            'ifsc_code'           => 'required|regex_match[/^[A-Z]{4}0[A-Z0-9]{6}$/]',
            'branch_name'         => 'permit_empty|max_length[150]',
            'account_type'        => 'required|in_list[savings,current]',
            'upi_id'              => 'permit_empty|max_length[150]',
        ];

        if (!$existing || $accountNumber !== '') {
            $rules['account_number'] = 'required|regex_match[/^[0-9]{8,18}$/]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('error', $this->validator->listErrors());
        }

        $data = [
            'account_holder_name' => trim((string) $this->request->getPost('account_holder_name')),
            'bank_name'           => trim((string) $this->request->getPost('bank_name')),
            'ifsc_code'           => strtoupper(trim((string) $this->request->getPost('ifsc_code'))),
            'branch_name'         => trim((string) $this->request->getPost('branch_name')),
            'account_type'        => $this->request->getPost('account_type'),
            'upi_id'              => trim((string) $this->request->getPost('upi_id')),
        ];

        if ($accountNumber !== '') {
            try {
                $encrypted = service('encrypter')->encrypt($accountNumber);
                $data['account_number_encrypted'] = base64_encode($encrypted);
                $data['account_last_four'] = substr($accountNumber, -4);
            } catch (\Throwable $e) {
                log_message('error', 'Bank account encryption failed: ' . $e->getMessage());

                return redirect()->back()
                    ->with('error', 'Unable to securely save bank details. Please contact support.');
            }
        }

        $data['seller_id'] = $sellerId;

        // Any bank detail change requires fresh verification.
        $data['verification_status'] = 'pending';

        if ($existing) {
            $this->banks->update($existing['id'], $data);
        } else {
            $this->banks->insert($data);
        }

        return redirect()->to(site_url('seller/profile'))
            ->with('success', 'Bank details saved. Verification is pending.');
    }
}
