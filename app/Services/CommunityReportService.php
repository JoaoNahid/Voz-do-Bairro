<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommunityReportService
{
    /**
     * Create a new community report and its polymorphic address inside a transaction.
     *
     * @param array<string, mixed> $data
     */
    public function createReport(User $user, array $data): CommunityReport
    {
        return DB::transaction(function () use ($user, $data) {
            $report = CommunityReport::create([
                'user_id' => $user->id,
                'title' => (string) $data['title'],
                'description' => (string) $data['description'],
                'category' => (string) $data['category'],
                'status' => 'aberto',
                'votes_count' => 0,
            ]);

            if (isset($data['address']) && is_array($data['address'])) {
                $addressData = $data['address'];
                $cleanCep = preg_replace('/\D/', '', (string) ($addressData['cep'] ?? '')) ?? '';

                $report->address()->create([
                    'cep' => $cleanCep,
                    'logradouro' => (string) ($addressData['logradouro'] ?? ''),
                    'numero' => (string) ($addressData['numero'] ?? 'S/N'),
                    'complemento' => isset($addressData['complemento']) ? (string) $addressData['complemento'] : null,
                    'bairro' => (string) ($addressData['bairro'] ?? ''),
                    'cidade' => (string) ($addressData['cidade'] ?? ''),
                    'uf' => mb_strtoupper((string) ($addressData['uf'] ?? 'MG')),
                ]);
            }

            return $report->load(['address', 'user:id,name']);
        });
    }

    /**
     * Update an open community report and optionally its address.
     *
     * @param array<string, mixed> $data
     */
    public function updateReport(CommunityReport $report, array $data): CommunityReport
    {
        return DB::transaction(function () use ($report, $data) {
            $updatePayload = [];

            if (isset($data['title'])) {
                $updatePayload['title'] = (string) $data['title'];
            }
            if (isset($data['description'])) {
                $updatePayload['description'] = (string) $data['description'];
            }
            if (isset($data['category'])) {
                $updatePayload['category'] = (string) $data['category'];
            }

            if (!empty($updatePayload)) {
                $report->update($updatePayload);
            }

            if (isset($data['address']) && is_array($data['address'])) {
                $addressData = $data['address'];
                $cleanCep = preg_replace('/\D/', '', (string) ($addressData['cep'] ?? '')) ?? '';

                $report->address()->updateOrCreate(
                    [
                        'addressable_type' => CommunityReport::class,
                        'addressable_id' => $report->id,
                    ],
                    [
                        'cep' => $cleanCep,
                        'logradouro' => (string) ($addressData['logradouro'] ?? ''),
                        'numero' => (string) ($addressData['numero'] ?? 'S/N'),
                        'complemento' => isset($addressData['complemento']) ? (string) $addressData['complemento'] : null,
                        'bairro' => (string) ($addressData['bairro'] ?? ''),
                        'cidade' => (string) ($addressData['cidade'] ?? ''),
                        'uf' => mb_strtoupper((string) ($addressData['uf'] ?? 'MG')),
                    ]
                );
            }

            return $report->fresh(['address', 'user:id,name']);
        });
    }

    /**
     * Mark an open report as resolved.
     */
    public function resolveReport(CommunityReport $report): CommunityReport
    {
        $report->update(['status' => 'resolvido']);

        return $report->fresh(['address', 'user:id,name']);
    }

    /**
     * Cancel an open report.
     */
    public function cancelReport(CommunityReport $report): CommunityReport
    {
        $report->update(['status' => 'cancelado']);

        return $report->fresh(['address', 'user:id,name']);
    }
}
