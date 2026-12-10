<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ajobmart Courier Label</title>

    <style>
@page { size: A4 portrait; margin: 8mm; }
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; font-family: DejaVu Sans, sans-serif; font-size: 7px; color: #202020; }

.label { width: 120mm; margin: 0 auto; border: 1.5px solid #222; padding: 5px; }
table { width: 100%; border-collapse: collapse; }
td, th { vertical-align: top; text-align: left; }

.top-header { background: #202020; color: #fff; }
.top-header td { padding: 5px 7px; vertical-align: middle; }
.brand { font-size: 15px; font-weight: bold; }
.ids { font-size: 6.5px; line-height: 1.4; }
.badge { padding: 3px 6px; text-align: center; font-weight: bold; font-size: 7px; }
.badge.cod { background: #fff0e8; color: #a32600; }
.badge.prepaid { background: #e8f5e9; color: #176b2c; }
.badge .amount { font-size: 13px; }

.block-heading { font-size: 6.5px; font-weight: bold; color: #555; border-bottom: 1px solid #ccc; padding-bottom: 2px; margin-bottom: 3px; }

.addresses { margin-top: 4px; }
.ship-to { width: 60%; border: 1.5px solid #222; padding: 5px; }
.pickup { background: #f1f1f1; padding: 5px; border-left: 3px solid #555; }
.recipient { font-size: 10px; font-weight: bold; }
.pickup-name { font-size: 8px; font-weight: bold; }
.address { line-height: 1.35; font-size: 7px; }
.pin { font-size: 13px; font-weight: bold; background: #eee; padding: 2px 4px; margin-top: 3px; }

.product-area { margin-top: 4px; }
.qr-cell { width: 27mm; text-align: center; font-size: 6px; font-weight: bold; }
.qr-cell img { width: 24mm; height: 24mm; }

.items th { background: #222; color: #fff; padding: 2px 3px; font-size: 6.5px; }
.items td { border-bottom: 1px solid #ccc; padding: 2px 3px; font-size: 6.5px; }
.items .center { text-align: center; }
.items .right { text-align: right; }

.meta { margin-top: 2px; font-size: 6.5px; font-weight: bold; }

.fold-line { border-top: 1.5px dashed #555; margin: 10px 0 7px; text-align: center; height: 1px; }
.fold-line span { position: relative; top: -6px; background: #fff; padding: 0 8px; font-size: 6.5px; font-weight: bold; color: #555; }

.invoice-title { font-size: 10px; font-weight: bold; text-align: center; margin-bottom: 3px; }
.invoice-info td { width: 50%; line-height: 1.4; padding-bottom: 4px; }
.totals td { padding: 1px 3px; text-align: right; }
.totals .grand td { border-top: 1.5px solid #222; font-size: 9px; font-weight: bold; padding-top: 2px; }

.footer { border-top: 1px dashed #888; margin-top: 5px; padding-top: 3px; text-align: center; font-size: 6px; color: #555; line-height: 1.4; }
    </style>
</head>

<body>

<?php
$labelSettings = $label_settings ?? [];

$companyName = $labelSettings['company_name'] ?? 'Ajobmart';

$showOrderNumber = (int) ($labelSettings['show_order_number'] ?? 1);
$showLabelNumber = (int) ($labelSettings['show_label_number'] ?? 1);
$showSellerDetails = (int) ($labelSettings['show_seller_details'] ?? 1);
$showProductDetails = (int) ($labelSettings['show_product_details'] ?? 1);
$showPaymentDetails = (int) ($labelSettings['show_payment_details'] ?? 1);
$showShipmentDetails = (int) ($labelSettings['show_shipment_details'] ?? 1);
$showInvoice = (int) ($labelSettings['show_invoice'] ?? 1);

$footerText = $labelSettings['footer_text'] ?? '';

$method = strtolower(trim($payment_method ?? ''));
$isCod = in_array($method, ['cod', 'cash_on_delivery', 'cash on delivery'], true);

$codAmount = (float) ($cod_amount ?? 0);
$pickup = $pickup_address ?? [];
$items = array_values($items ?? []);

$recipient = $address['recipient_name'] ?? $customer['name'] ?? 'Customer';
$mobile = $address['mobile'] ?? $customer['mobile'] ?? '';

// Join the non-empty address parts into one short line
$joinAddress = static function (array $a): string {
    return implode(', ', array_filter([
        $a['address_line1'] ?? '',
        $a['address_line2'] ?? '',
        $a['landmark'] ?? '',
        $a['city'] ?? '',
        $a['state'] ?? '',
    ]));
};

// QR CODE: scanning it shows the product details
$qrImage = '';
if ($showProductDetails && class_exists(\chillerlan\QRCode\QRCode::class)) {
    $qrText = $qr_url ?? '';

    if ($qrText === '') {
        $lines = ['Order: ' . ($order['order_number'] ?? '')];
        foreach ($items as $i => $item) {
            $lines[] = ($i + 1) . '. ' . mb_substr($item['product_name'] ?? '', 0, 40)
                . ' | SKU: ' . ($item['sku'] ?? '-')
                . ' | Pack of: ' . ($item['pack_of'] ?? 1)
                . ' | Qty: ' . (int) ($item['quantity'] ?? 0);
        }
        $qrText = implode("\n", $lines);

        // Very large orders do not fit in a readable QR
        if (strlen($qrText) > 800) {
            $qrText = mb_strcut($qrText, 0, 780) . "\n(more items)";
        }
    }

    $qrImage = (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions([
        'outputType'   => 'png', // for chillerlan/php-qrcode 5.x
        'eccLevel'     => \chillerlan\QRCode\Common\EccLevel::M,
        'scale'        => 6,
        'outputBase64' => true,
    ])))->render($qrText);
}

/* ---------- INVOICE AMOUNTS ---------- */

$subtotal = (float) ($order['subtotal'] ?? 0);

$shipping = (float) ($order['shipping_charge'] ?? 0);

$productWowDiscount = (float) (
    $order['product_wow_discount'] ?? 0
);

$cashbackDeduct = (float) (
    $order['cashback_deduct'] ?? 0
);

$platformFee = (float) (
    $order['platform_fee'] ?? 0
);

// Use the final amount saved during checkout.
// Do not recalculate the customer's payable amount here.
$grandTotal = (float) ($order['total_amount'] ?? 0);

$money = static fn ($v): string =>
    '₹' . number_format((float) $v, 2);
?>

<div class="label">

    <!-- HEADER -->
    <table class="top-header">
        <tr>
            <!-- <td width="30%"><div class="brand"><?= esc($companyName) ?></div></td> -->
            <td width="42%" class="ids">
                CUSTOMER ID : <strong>1141438453</strong><br>
                BUSINESS PARCEL: <strong>41358698</strong>
            </td>
            <td width="28%">
                <?php if ($showPaymentDetails): ?>
                    <div class="badge <?= $isCod ? 'cod' : 'prepaid' ?>">
                        <?php if ($isCod): ?>
                            COD - COLLECT<br><span class="amount">₹<?= number_format($codAmount, 2) ?></span>
                        <?php else: ?>
                            PREPAID
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- DELIVER TO + PICKUP FROM -->
    <table class="addresses">
        <tr>
            <td class="ship-to">
                <div class="block-heading">DELIVER TO</div>
                <div class="recipient"><?= esc($recipient) ?></div>
                <div class="address">
                    <strong>+91 <?= esc($mobile) ?></strong><br>
                    <?= esc($joinAddress($address ?? [])) ?>
                </div>
                <div class="pin">PIN: <?= esc($address['pincode'] ?? '') ?></div>
            </td>
            <?php if ($showSellerDetails): ?>
                <td class="pickup">
                    <div class="block-heading">PICKUP FROM</div>
                    <div class="pickup-name"><?= esc($pickup['name'] ?? 'Seller') ?></div>
                    <div class="address">
                        <?= esc($pickup['mobile'] ?? '') ?><br>
                        <?= esc($joinAddress($pickup)) ?> - <?= esc($pickup['pincode'] ?? '') ?>
                    </div>
                </td>
            <?php endif; ?>
        </tr>
    </table>

    <!-- QR + PRODUCT DETAILS -->
    <?php if ($showProductDetails): ?>
        <table class="product-area">
            <tr>
                <?php if ($qrImage !== ''): ?>
                    <td class="qr-cell">
                        <img src="<?= $qrImage ?>" alt="QR"><br>SCAN FOR DETAILS
                    </td>
                <?php endif; ?>
                <td>
                    <table class="items">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th width="24%">SKU</th>
                                <th width="12%" class="center">PACK OF</th>
                                <th width="9%" class="center">QTY</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= esc(mb_strimwidth($item['product_name'] ?? '', 0, 55, '...')) ?></td>
                                    <td><?= esc($item['sku'] ?? '-') ?></td>
                                    <td class="center"><?= esc($item['pack_of'] ?? 1) ?></td>
                                    <td class="center"><?= (int) ($item['quantity'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($showShipmentDetails): ?>
                        <div class="meta">
                            ORDER DATE: <?= esc($order['created_at'] ?? '') ?> &nbsp;|&nbsp;
                            TOTAL: <?= (int) $total_quantity ?> PCS
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    <?php endif; ?>

    <!-- FOLD LINE -->
    <div class="fold-line"><span>FOLD HERE</span></div>

    <!-- INVOICE -->
    <?php if ($showInvoice): ?>
        <div class="invoice-title">INVOICE</div>

        <table class="invoice-info">
            <tr>
                <td>
                    <strong>Sold by:</strong> <?= esc($pickup['name'] ?? $companyName) ?><br>
                    <?= esc($joinAddress($pickup)) ?> - <?= esc($pickup['pincode'] ?? '') ?>
                    <?php if (!empty($pickup['gstin'])): ?><br>GSTIN: <?= esc($pickup['gstin']) ?><?php endif; ?>
                    <br><strong>Bill to:</strong> <?= esc($recipient) ?>,
                    <?= esc($joinAddress($address ?? [])) ?> - <?= esc($address['pincode'] ?? '') ?>
                </td>
                <td>
                    <strong>Invoice No:</strong> <?= esc($invoice_number ?? $order['order_number'] ?? '') ?><br>
                    <strong>Order No:</strong> <?= esc($order['order_number'] ?? '') ?><br>
                    <strong>Order Date:</strong> <?= esc($order['created_at'] ?? '') ?><br>
                    <strong>Payment:</strong> <?= $isCod ? 'Cash on Delivery' : 'Prepaid' ?>
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th width="6%">SL</th>
                    <th>PRODUCT</th>
                    <th width="8%" class="center">QTY</th>
                    <th width="18%" class="right">PRICE</th>
                    <th width="18%" class="right">AMOUNT</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $item): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= esc($item['product_name'] ?? '') ?></td>
                        <td class="center"><?= (int) ($item['quantity'] ?? 0) ?></td>
                        <td class="right"><?= $money($item['_price']) ?></td>
                        <td class="right"><?= $money($item['_price'] === null ? null : (float) $item['_price'] * (int) ($item['quantity'] ?? 0)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Subtotal</td>
                <td width="25%"><?= $money($subtotal) ?></td>
            </tr>

            <?php if ($productWowDiscount > 0): ?>
            <tr>
                <td>Product WOW Discount</td>
                <td>- <?= $money($productWowDiscount) ?></td>
            </tr>
            <?php endif; ?>

            <?php if ($cashbackDeduct > 0): ?>
            <tr>
                <td>Cashback Used</td>
                <td>- <?= $money($cashbackDeduct) ?></td>
            </tr>
            <?php endif; ?>

            <?php if ($shipping > 0): ?>
            <tr>
                <td>Shipping Charge</td>
                <td><?= $money($shipping) ?></td>
            </tr>
            <?php endif; ?>

            <?php if ($platformFee > 0): ?>
            <tr>
                <td>Platform Fee</td>
                <td><?= $money($platformFee) ?></td>
            </tr>
            <?php endif; ?>

            <tr class="grand">
                <td>GRAND TOTAL</td>
                <td><?= $money($grandTotal) ?></td>
            </tr>
        </table>
    <?php endif; ?>

    <!-- FOOTER -->
    <div class="footer">
        <strong><?= esc($companyName) ?></strong> -
        <?= esc($footerText !== '' ? $footerText : 'Please attach this label securely to the package.') ?>
        <br>Generated: <?= esc($generated_at) ?>
    </div>

</div>

</body>
</html>