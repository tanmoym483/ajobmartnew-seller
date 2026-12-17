
<?php
$seller = $seller ?? [];
$addresses = $addresses ?? [];
$bank = $bank ?? [];

$e = static fn($value) => esc((string) ($value ?? ''));
?>

<div class="container-fluid aj-profile-page">

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h3 class="mb-1">Store Profile</h3>
            <p class="text-muted mb-0">
                Manage your business, pickup addresses and bank details.
            </p>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- BUSINESS PROFILE -->
    <div class="card border-0 shadow-sm mb-4 aj-profile-card">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                <i class="fa-solid fa-store me-2 text-primary"></i>
                Business Information
            </h5>
        </div>

        <div class="card-body">
            <form action="<?= site_url('seller/profile/save-business') ?>"
                  method="post">

                <?= csrf_field() ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Business Name *</label>
                        <input type="text"
                               name="business_name"
                               class="form-control"
                               maxlength="150"
                               value="<?= $e($seller['business_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Owner Name *</label>
                        <input type="text"
                               name="owner_name"
                               class="form-control"
                               maxlength="120"
                               value="<?= $e($seller['owner_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email"
                               class="form-control"
                               value="<?= $e($seller['email'] ?? '') ?>"
                               readonly>
                        <small class="text-muted">
                            Your registered email cannot be changed here.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Mobile Number</label>
                        <input type="text"
                               name="phone"
                               class="form-control"
                               maxlength="25"
                               value="<?= $e($seller['phone'] ?? '') ?>">
                    </div>

                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>
                        Save Business Profile
                    </button>
                </div>

            </form>
        </div>
    </div>


    <!-- PICKUP ADDRESSES -->
    <div class="card border-0 shadow-sm mb-4 aj-profile-card">

        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1">
                    <i class="fa-solid fa-location-dot me-2 text-primary"></i>
                    Pickup Addresses
                </h5>
                <small class="text-muted">
                    Courier partners will collect orders from your default pickup address.
                </small>
            </div>

            <button type="button"
                    class="btn btn-primary btn-sm"
                    onclick="ajOpenAddressModal()">
                <i class="fa-solid fa-plus me-1"></i>
                Add Address
            </button>
        </div>

        <div class="card-body">

            <?php if (!empty($addresses)): ?>

                <div class="row g-3">

                    <?php foreach ($addresses as $address): ?>

                        <div class="col-lg-6">
                            <div class="border rounded-3 p-3 h-100 aj-address-card">

                                <div class="d-flex justify-content-between align-items-start mb-2">

                                    <div>
                                        <strong>
                                            <?= $e($address['contact_name']) ?>
                                        </strong>

                                        <?php if ((int) $address['is_default'] === 1): ?>
                                            <span class="badge bg-success ms-2">
                                                Default
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <span class="text-muted small">
                                        #<?= (int) $address['id'] ?>
                                    </span>

                                </div>

                                <div class="text-muted small mb-1">
                                    <i class="fa-solid fa-phone me-1"></i>
                                    <?= $e($address['mobile']) ?>
                                </div>

                                <div class="small mb-3">
                                    <?= $e($address['address_line1']) ?><br>

                                    <?php if (!empty($address['address_line2'])): ?>
                                        <?= $e($address['address_line2']) ?><br>
                                    <?php endif; ?>

                                    <?php if (!empty($address['landmark'])): ?>
                                        Near <?= $e($address['landmark']) ?><br>
                                    <?php endif; ?>

                                    <?= $e($address['city']) ?>,
                                    <?= $e($address['state']) ?> -
                                    <strong><?= $e($address['pincode']) ?></strong>
                                </div>

                                <div class="d-flex flex-wrap gap-2">

                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-address="<?= esc(json_encode($address), 'attr') ?>"
                                            onclick="ajEditAddress(this)">
                                        <i class="fa-solid fa-pen me-1"></i>
                                        Edit
                                    </button>

                                    <?php if ((int) $address['is_default'] !== 1): ?>

                                        <form action="<?= site_url('seller/profile/address/default') ?>"
                                              method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden"
                                                   name="address_id"
                                                   value="<?= (int) $address['id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-check me-1"></i>
                                                Make Default
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                    <form action="<?= site_url('seller/profile/address/delete') ?>"
                                          method="post"
                                          onsubmit="return confirm('Are you sure you want to remove this pickup address?')">

                                        <?= csrf_field() ?>

                                        <input type="hidden"
                                               name="address_id"
                                               value="<?= (int) $address['id'] ?>">

                                        <button type="submit"
                                                class="btn btn-outline-danger btn-sm">
                                            <i class="fa-solid fa-trash me-1"></i>
                                            Delete
                                        </button>
                                    </form>

                                </div>

                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="text-center py-5">
                    <i class="fa-solid fa-location-dot fa-2x text-muted mb-3"></i>
                    <h6>No Pickup Address Added</h6>
                    <p class="text-muted small">
                        Add your first pickup address to enable courier pickup.
                    </p>

                    <button type="button"
                            class="btn btn-primary btn-sm"
                            onclick="ajOpenAddressModal()">
                        Add Pickup Address
                    </button>
                </div>

            <?php endif; ?>

        </div>
    </div>


    <!-- BANK DETAILS -->
    <div class="card border-0 shadow-sm mb-4 aj-profile-card">

        <div class="card-header bg-white py-3">
            <h5 class="mb-1">
                <i class="fa-solid fa-building-columns me-2 text-primary"></i>
                Bank Account Details
            </h5>

            <small class="text-muted">
                Add the bank account where Ajobmart seller payouts should be sent.
            </small>
        </div>

        <div class="card-body">

            <?php if (!empty($bank)): ?>

                <div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <strong>Bank verification status</strong>
                        <div class="small text-muted">
                            Account ending in <?= $e($bank['account_last_four'] ?? '') ?>
                        </div>
                    </div>

                    <?php
                    $status = $bank['verification_status'] ?? 'pending';
                    $badgeClass = match ($status) {
                        'verified' => 'bg-success',
                        'rejected' => 'bg-danger',
                        default => 'bg-warning text-dark',
                    };
                    ?>

                    <span class="badge <?= $badgeClass ?>">
                        <?= esc(ucfirst($status)) ?>
                    </span>
                </div>

            <?php endif; ?>

            <form action="<?= site_url('seller/profile/bank/save') ?>"
                  method="post"
                  autocomplete="off">

                <?= csrf_field() ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Account Holder Name *</label>
                        <input type="text"
                               name="account_holder_name"
                               class="form-control"
                               maxlength="150"
                               value="<?= $e($bank['account_holder_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Bank Name *</label>
                        <input type="text"
                               name="bank_name"
                               class="form-control"
                               maxlength="150"
                               value="<?= $e($bank['bank_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            Account Number
                            <?= empty($bank) ? '*' : '' ?>
                        </label>

                        <input type="password"
                               name="account_number"
                               class="form-control"
                               inputmode="numeric"
                               autocomplete="new-password"
                               minlength="8"
                               maxlength="18"
                               placeholder="<?= !empty($bank) ? 'Enter new number only to change it' : 'Enter bank account number' ?>"
                               <?= empty($bank) ? 'required' : '' ?>>

                        <?php if (!empty($bank)): ?>
                            <small class="text-muted">
                                Saved account ends in <?= $e($bank['account_last_four'] ?? '') ?>.
                                Leave blank to keep the existing number.
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">IFSC Code *</label>
                        <input type="text"
                               name="ifsc_code"
                               class="form-control text-uppercase"
                               maxlength="11"
                               pattern="[A-Za-z]{4}0[A-Za-z0-9]{6}"
                               value="<?= $e($bank['ifsc_code'] ?? '') ?>"
                               placeholder="e.g. SBIN0001234"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Branch Name</label>
                        <input type="text"
                               name="branch_name"
                               class="form-control"
                               maxlength="150"
                               value="<?= $e($bank['branch_name'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Account Type *</label>
                        <select name="account_type" class="form-select" required>
                            <option value="savings"
                                <?= ($bank['account_type'] ?? 'savings') === 'savings' ? 'selected' : '' ?>>
                                Savings
                            </option>
                            <option value="current"
                                <?= ($bank['account_type'] ?? '') === 'current' ? 'selected' : '' ?>>
                                Current
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">UPI ID (Optional)</label>
                        <input type="text"
                               name="upi_id"
                               class="form-control"
                               maxlength="150"
                               value="<?= $e($bank['upi_id'] ?? '') ?>"
                               placeholder="example@bank">
                    </div>

                </div>

                <div class="alert alert-info small mt-4 mb-3">
                    <i class="fa-solid fa-lock me-1"></i>
                    Your bank account number is encrypted before it is stored.
                    It is never displayed in full after saving.
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>
                        Save Bank Details
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>


<!-- ADDRESS MODAL -->
<div class="modal fade" id="ajAddressModal" tabindex="-1"
     aria-labelledby="ajAddressModalTitle" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <form action="<?= site_url('seller/profile/address/save') ?>"
                  method="post">

                <?= csrf_field() ?>

                <div class="modal-header">
                    <h5 class="modal-title" id="ajAddressModalTitle">
                        Add Pickup Address
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden"
                           name="address_id"
                           id="ajAddressId"
                           value="">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Contact Person *</label>
                            <input type="text"
                                   name="contact_name"
                                   id="ajContactName"
                                   class="form-control"
                                   maxlength="150"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Mobile Number *</label>
                            <input type="text"
                                   name="mobile"
                                   id="ajAddressMobile"
                                   class="form-control"
                                   maxlength="20"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">PIN Code *</label>
                            <input type="text"
                                   name="pincode"
                                   id="ajAddressPincode"
                                   class="form-control"
                                   inputmode="numeric"
                                   pattern="[0-9]{6}"
                                   maxlength="6"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">State *</label>
                            <input type="text"
                                   name="state"
                                   id="ajAddressState"
                                   class="form-control"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">City *</label>
                            <input type="text"
                                   name="city"
                                   id="ajAddressCity"
                                   class="form-control"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Address Line 1 *</label>
                            <input type="text"
                                   name="address_line1"
                                   id="ajAddressLine1"
                                   class="form-control"
                                   maxlength="255"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Address Line 2</label>
                            <input type="text"
                                   name="address_line2"
                                   id="ajAddressLine2"
                                   class="form-control"
                                   maxlength="255">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Landmark</label>
                            <input type="text"
                                   name="landmark"
                                   id="ajAddressLandmark"
                                   class="form-control"
                                   maxlength="150">
                        </div>

                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Save Address
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


<style>
.aj-profile-page {
    padding-bottom: 35px;
}

.aj-profile-card {
    border-radius: 12px;
    overflow: hidden;
}

.aj-profile-card .card-header {
    border-bottom: 1px solid #eee;
}

.aj-address-card {
    transition: box-shadow .2s ease, border-color .2s ease;
}

.aj-address-card:hover {
    border-color: #b8c9ff !important;
    box-shadow: 0 4px 14px rgba(0,0,0,.05);
}

.aj-profile-page .form-control,
.aj-profile-page .form-select {
    min-height: 42px;
}

.aj-profile-page .form-label {
    font-weight: 600;
    font-size: 14px;
}

@media(max-width:576px) {
    .aj-profile-page .card-body {
        padding: 15px;
    }

    .aj-profile-page .btn {
        font-size: 13px;
    }
}
</style>


<script>
function ajOpenAddressModal() {
    const modalElement = document.getElementById('ajAddressModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

    document.getElementById('ajAddressModalTitle').textContent =
        'Add Pickup Address';

    document.getElementById('ajAddressId').value = '';

    [
        'ajContactName',
        'ajAddressMobile',
        'ajAddressPincode',
        'ajAddressState',
        'ajAddressCity',
        'ajAddressLine1',
        'ajAddressLine2',
        'ajAddressLandmark'
    ].forEach(id => {
        document.getElementById(id).value = '';
    });

    modal.show();
}

function ajEditAddress(button) {
    let address;

    try {
        address = JSON.parse(button.dataset.address);
    } catch (error) {
        alert('Unable to load address details.');
        return;
    }

    document.getElementById('ajAddressModalTitle').textContent =
        'Edit Pickup Address';

    document.getElementById('ajAddressId').value = address.id || '';

    document.getElementById('ajContactName').value =
        address.contact_name || '';

    document.getElementById('ajAddressMobile').value =
        address.mobile || '';

    document.getElementById('ajAddressPincode').value =
        address.pincode || '';

    document.getElementById('ajAddressState').value =
        address.state || '';

    document.getElementById('ajAddressCity').value =
        address.city || '';

    document.getElementById('ajAddressLine1').value =
        address.address_line1 || '';

    document.getElementById('ajAddressLine2').value =
        address.address_line2 || '';

    document.getElementById('ajAddressLandmark').value =
        address.landmark || '';

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('ajAddressModal')
    ).show();
}

// Normalize IFSC before submission.
document.querySelectorAll('input[name="ifsc_code"]').forEach(input => {
    input.addEventListener('input', function () {
        this.value = this.value.toUpperCase();
    });
});
</script>
