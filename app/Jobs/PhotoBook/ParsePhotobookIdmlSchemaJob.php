<?php

namespace App\Jobs\PhotoBook;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ParsePhotobookIdmlSchemaJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $designId)
    {
    }

    public function handle(IdmlLayoutParserService $parser): void
    {
        $design = PhotobookContributorDesign::find($this->designId);

        if (! $design || empty($design->idml_file)) {
            return;
        }

        $design->update([
            'schema_status' => 'processing',
            'schema_error' => null,
        ]);

        try {
            $schema = $parser->parseToSchema($design);
            $frameCount = collect($schema['pages'] ?? [])->sum(fn ($page) => count($page['frames'] ?? []));

            if ($frameCount <= 0) {
                $meta = $schema['meta'] ?? [];
                $scanned = $meta['graphic_containers_scanned'] ?? [];
                $detailedError = sprintf(
                    'Parser IDML tidak menemukan frame foto. Debug: spreads=%d, pages=%d, rectangles=%d, polygons=%d, objects_with_image=%d, accepted=%d. Kemungkinan mapping page/bounds gagal.',
                    (int) ($meta['spreads_detected'] ?? 0),
                    (int) ($meta['pages_detected'] ?? 0),
                    (int) ($scanned['Rectangle'] ?? 0),
                    (int) ($scanned['Polygon'] ?? 0),
                    (int) ($scanned['objects_with_image'] ?? 0),
                    (int) ($scanned['accepted'] ?? 0),
                );
                $design->update([
                    'schema_status' => 'failed',
                    'schema_error' => $detailedError,
                ]);

                return;
            }

            $design->update([
                'design_schema' => $schema,
                'design_schema_source' => 'idml',
                'design_schema_version' => '1.0',
                'design_schema_generated_at' => now(),
                'design_schema_parser_meta' => $schema['meta'] ?? null,
                'schema_status' => 'ready',
                'schema_generated_at' => now(),
                'schema_error' => null,
                'schema_pages_count' => count($schema['pages'] ?? []),
                'total_pages' => count($schema['pages'] ?? []) > 0 ? count($schema['pages'] ?? []) : $design->total_pages,
                'pages_count_source' => count($schema['pages'] ?? []) > 0 ? 'idml' : $design->pages_count_source,
            ]);
        } catch (\Throwable $e) {
            $design->update([
                'schema_status' => 'failed',
                'schema_error' => $e->getMessage(),
            ]);

            Log::error('Parse IDML schema job gagal.', [
                'design_id' => $design->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
