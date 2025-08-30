<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TransactionController extends Controller
{
    public function getByEmail($email)
    {
        try {
            // Call your internal API
            $url = "https://octopus-app-3hac5.ondigitalocean.app/api/stripe_data?email=" . urlencode($email);

            $response = Http::get($url);
l̥
            if ($response->failed()) {
                return response()->json([
                    'error' => 'Failed to fetch Stripe data',
                    'details' => $response->body()
                ], 500);
            }

            $data = $response->json();

            if (isset($data['error'])) {
                return response()->json([
                    'error' => $data['error']
                ], 404);
            }

            $results = [];

            // Normalize invoices
            if (!empty($data['invoices'])) {
                foreach ($data['invoices'] as $inv) {
                    $results[] = [
                        'type'    => 'Invoice',
                        'id'      => $inv['id'],
                        'amount'  => $inv['amount_due'],
                        'status'  => $inv['status'],
                        'created' => $inv['created'],
                        'link'    => $inv['hosted_invoice_url'] ?? null,
                    ];
                }
            }

            // Normalize charges
            if (!empty($data['charges'])) {
                foreach ($data['charges'] as $ch) {
                    $results[] = [
                        'type'    => 'Charge',
                        'id'      => $ch['id'],
                        'amount'  => $ch['amount'],
                        'status'  => $ch['status'],
                        'created' => $ch['created'],
                        'link'    => null,
                    ];
                }
            }

            // Sort by created date (newest first)
            usort($results, fn($a, $b) => $b['created'] <=> $a['created']);

            return response()->json($results);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Server error',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}
