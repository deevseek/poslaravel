<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Service;
use Illuminate\Http\Request;

trait EnsuresServiceDetailsEditable
{
    /**
     * Field detail yang boleh diubah hanya pada status Menunggu/Dikerjakan.
     * Setelah selesai/diambil/batal, data layanan sudah final dan dikunci.
     *
     * @return array<int, string>
     */
    protected function serviceDetailConflicts(Request $request, Service $service): array
    {
        if (! $service->isDetailLocked()) {
            return [];
        }

        $lockedFields = ['diagnosis', 'notes', 'service_fee'];

        return array_values(array_intersect(
            $lockedFields,
            array_map('strval', $request->keys()),
        ));
    }

    protected function serviceDetailLockedMessage(Service $service): string
    {
        return 'Data layanan sudah terkunci karena status '.$service->status
            .'. Diagnosis, catatan, dan biaya layanan hanya dapat diubah pada status menunggu atau dikerjakan.';
    }
}