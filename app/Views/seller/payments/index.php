
<?php
$money = static function ($amount) {
    return '₹' . number_format((float) $amount, 2);
};

$tabs = [
    'upcoming' => 'Upcoming Payments',
    'current'  => 'Current Payments',
    'paid'     => 'Already Paid',
    'total'    => 'Total Earnings',
];
?>

<div class="container-fluid py-3">

    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= site_url('seller/dashboard') ?>"
           class="btn btn-outline-secondary rounded-circle">
            <i class="bi bi-arrow-left"></i>
        </a>

        <div>
            <h4 class="mb-1">My Payments</h4>
            <small class="text-muted">
                Track your earnings and payment history
            </small>
        </div>
    </div>

    <!-- Summary cards -->

    <div class="row g-3 mb-4">

        <?php
        $cards = [
            'upcoming' => [
                'title' => 'Upcoming Payments',
                'icon'  => 'bi-hourglass-split',
                'color' => 'warning',
            ],
            'current' => [
                'title' => 'Current Payments',
                'icon'  => 'bi-wallet2',
                'color' => 'success',
            ],
            'paid' => [
                'title' => 'Already Paid',
                'icon'  => 'bi-check-circle',
                'color' => 'primary',
            ],
            'total' => [
                'title' => 'Total Earnings',
                'icon'  => 'bi-currency-rupee',
                'color' => 'dark',
            ],
        ];
        ?>

        <?php foreach ($cards as $key => $card): ?>

            <div class="col-6 col-xl-3">

                <a href="<?= site_url('seller/payments?tab=' . $key) ?>"
                   class="text-decoration-none">

                    <div class="card h-100 border shadow-sm
                        <?= $activeTab === $key ? 'border-warning border-2' : '' ?>">

                        <div class="card-body">

                            <div class="d-flex justify-content-between
                                        align-items-center mb-3">

                                <span class="text-muted small">
                                    <?= esc($card['title']) ?>
                                </span>

                                <i class="bi <?= esc($card['icon']) ?>
                                    text-<?= esc($card['color']) ?> fs-4"></i>

                            </div>

                            <h4 class="mb-0 text-dark">
                                <?= $money($summary[$key]) ?>
                            </h4>

                        </div>

                    </div>

                </a>

            </div>

        <?php endforeach; ?>

    </div>


    <!-- Toggle tabs -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <div class="d-flex flex-wrap gap-2">

                <?php foreach ($tabs as $key => $label): ?>

                    <a href="<?= site_url('seller/payments?tab=' . $key) ?>"
                       class="btn btn-sm
                       <?= $activeTab === $key
                           ? 'btn-warning'
                           : 'btn-outline-secondary' ?>">

                        <?= esc($label) ?>

                    </a>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- Payment records -->

        <div class="card-body">

            <?php if (empty($payments)): ?>

                <div class="text-center py-5">

                    <i class="bi bi-wallet2 fs-1 text-muted"></i>

                    <h6 class="mt-3">No payment records found</h6>

                    <p class="text-muted small mb-0">
                        Your payment information will appear here.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>Order ID</th>
                                <th>Order Date</th>
                                <th>Delivered Date</th>
                                <th>Eligible Date</th>
                                <th>Payment Amount</th>
                                <th>Status</th>
                                <th>Payment Details</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($payments as $payment): ?>

                                <?php
                                $status = $payment['payment_status'];

                                if ($status === 'paid') {
                                    $badge = 'success';
                                    $label = 'Paid';
                                } elseif (empty($payment['delivered_at'])) {
                                    $badge = 'secondary';
                                    $label = 'Not Delivered';
                                } elseif ((int) $payment['is_eligible'] === 1) {
                                    $badge = 'primary';
                                    $label = 'Current';
                                } else {
                                    $badge = 'warning';
                                    $label = 'Upcoming';
                                }
                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= esc($payment['order_number']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= esc(date(
                                            'd M Y',
                                            strtotime($payment['order_date'])
                                        )) ?>
                                    </td>

                                    <td>
                                        <?= !empty($payment['delivered_at'])
                                            ? esc(date('d M Y', strtotime($payment['delivered_at'])))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <?= !empty($payment['eligible_at'])
                                            ? esc(date('d M Y', strtotime($payment['eligible_at'])))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= $money($payment['payout_amount']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= esc($badge) ?>">
                                            <?= esc($label) ?>
                                        </span>
                                    </td>

                                    <td>

                                        <?php if ($status === 'paid'): ?>

                                            <small class="d-block">
                                                Paid:
                                                <?= !empty($payment['paid_at'])
                                                    ? esc(date('d M Y', strtotime($payment['paid_at'])))
                                                    : '-' ?>
                                            </small>

                                            <small class="text-muted">
                                                UTR:
                                                <?= esc($payment['transaction_reference'] ?? '-') ?>
                                            </small>

                                        <?php elseif ((int) $payment['is_eligible'] === 1): ?>

                                            <small class="text-success">
                                                Eligible for payment
                                            </small>

                                        <?php elseif (!empty($payment['eligible_at'])): ?>

                                            <small class="text-muted">
                                                Waiting for eligibility
                                            </small>

                                        <?php else: ?>

                                            <small class="text-muted">
                                                Awaiting delivery
                                            </small>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
