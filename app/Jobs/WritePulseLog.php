<?php

namespace App\Jobs;

use App\Models\PulseLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class WritePulseLog implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string  $entityId,
        public string  $entityType,
        public string  $action,
        public ?string $performedBy,
        public ?array  $before,
        public ?array  $after,
    ) {}

    public function handle(): void
    {
        PulseLog::create([
            'entity_id'    => $this->entityId,
            'entity_type'  => $this->entityType,
            'action'       => $this->action,
            'performed_by' => $this->performedBy,
            'before_state' => $this->before,
            'after_state'  => $this->after,
        ]);
    }
}