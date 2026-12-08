<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class SellerPayments extends BaseController
{
    protected $layout = 'layouts/dashboard/default_dashboard';

    public function index()
    {
        $sellerId = (int) session()->get('seller_id');

        if (!$sellerId) {
            return redirect()->to(site_url('seller/login'));
        }

        $tab = $this->request->getGet('tab') ?? 'upcoming';

        $allowedTabs = [
            'upcoming',
            'current',
            'paid',
            'total'
        ];

        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'upcoming';
        }

        /*
         * Only shipping-admin verified delivery counts.
         * COD/online order must also have payment_status = paid.
         */
        $sql = "
            SELECT
                sp.id,
                sp.seller_id,
                sp.order_id,
                sp.payout_amount,
                sp.payment_status,
                sp.paid_at,
                sp.transaction_reference,
                sp.payment_note,

                o.order_number,
                o.payment_method,
                o.created_at AS order_date,

                d.delivered_at,

                DATE_ADD(
                    d.delivered_at,
                    INTERVAL 7 DAY
                ) AS eligible_at,

                CASE
                    WHEN d.delivered_at IS NOT NULL
                     AND NOW() >= DATE_ADD(
                        d.delivered_at,
                        INTERVAL 7 DAY
                     )
                    THEN 1
                    ELSE 0
                END AS is_eligible

            FROM ajobmart_seller_payouts sp

            INNER JOIN ajobmart_orders o
                ON o.id = sp.order_id

            LEFT JOIN (
                SELECT
                    seller_id,
                    order_id,
                    MAX(delivered_at) AS delivered_at
                FROM ajobmart_shipping_label_bookings
                WHERE admin_status = 'delivered'
                  AND delivered_at IS NOT NULL
                GROUP BY seller_id, order_id
            ) d
                ON d.seller_id = sp.seller_id
               AND d.order_id = sp.order_id

            WHERE sp.seller_id = ?
              AND o.payment_status = 'paid'
              AND o.order_status <> 'cancelled'

            ORDER BY sp.created_at DESC
        ";

        $allPayments = $this->db->query(
            $sql,
            [$sellerId]
        )->getResultArray();

        $summary = [
            'upcoming' => 0,
            'current'  => 0,
            'paid'     => 0,
            'total'    => 0,
        ];

        $filteredPayments = [];

        foreach ($allPayments as $payment) {

            $amount = (float) $payment['payout_amount'];

            $summary['total'] += $amount;

            if ($payment['payment_status'] === 'paid') {

                $summary['paid'] += $amount;

                if ($tab === 'paid' || $tab === 'total') {
                    $filteredPayments[] = $payment;
                }

                continue;
            }

            if (empty($payment['delivered_at'])) {

                // Not delivered yet: not eligible for upcoming/current.
                if ($tab === 'total') {
                    $filteredPayments[] = $payment;
                }

                continue;
            }

            if ((int) $payment['is_eligible'] === 1) {

                $summary['current'] += $amount;

                if ($tab === 'current' || $tab === 'total') {
                    $filteredPayments[] = $payment;
                }

            } else {

                $summary['upcoming'] += $amount;

                if ($tab === 'upcoming' || $tab === 'total') {
                    $filteredPayments[] = $payment;
                }
            }
        }

        return $this->view('seller/payments/index', [
            'title'           => 'Seller Payments - Ajobmart',
            'activeTab'       => $tab,
            'summary'         => $summary,
            'payments'        => $filteredPayments,
        ]);
    }
}