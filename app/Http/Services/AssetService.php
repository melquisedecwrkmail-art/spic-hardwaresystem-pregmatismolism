<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\User;
use App\Jobs\WritePulseLog;

class AssetService
{
    public function __construct(protected QrService $qrService) {}

    public function create(array $data, User $actor): Asset
    {
        $data['qr_code'] = $this->qrService->generateCode('asset');

        $asset = Asset::create($data);

        WritePulseLog::dispatch(
            entityId:    $asset->id,
            entityType:  'asset',
            action:      'created',
            performedBy: $actor->id,
            before:      null,
            after:       $asset->toArray(),
        );

        return $asset;
    }

    public function update(Asset $asset, array $data, User $actor): Asset
    {
        $before = $asset->toArray();
        $asset->update($data);

        WritePulseLog::dispatch(
            entityId:    $asset->id,
            entityType:  'asset',
            action:      'updated',
            performedBy: $actor->id,
            before:      $before,
            after:       $asset->fresh()->toArray(),
        );

        return $asset->fresh();
    }
}