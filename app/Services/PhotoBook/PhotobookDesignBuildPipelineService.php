<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use ZipArchive;
use DOMDocument;
use DOMXPath;
use RuntimeException;

class PhotobookDesignBuildPipelineService
{
    private const SCRIBUS_TIMEOUT_SECONDS = 120;
    private const SCRIBUS_IDLE_TIMEOUT_SECONDS = 60;
    public function __construct(
        private readonly PhotobookPdfPreviewService $pdfPreviewService,
        private readonly IdmlLayoutParserService $idmlLayoutParserService,
    ) {
    }

    public function build(PhotobookContributorDesign $design, bool $force = false, ?callable $progress = null): PhotobookContributorDesign
    {
        $idmlFile = $design->package_idml_file ?: $design->idml_file;
        $progress && $progress(10, 'Mengecek package desain');

        if (empty($idmlFile)) {
            throw new RuntimeException('File IDML tidak ditemukan dalam package desain.');
        }

        if (empty($design->package_pdf_file)) {
            throw new RuntimeException('PDF preview tidak ditemukan. Upload package ZIP yang berisi file PDF.');
        }

        if ($design->idml_file !== $idmlFile) {
            $design->idml_file = $idmlFile;
            $design->save();
        }

        $progress && $progress(20, 'Mengekstrak package ZIP');
        $progress && $progress(30, 'Membaca PDF preview');
        $pagePreviews = $this->pdfPreviewService->generatePagePreviews($design);
        $progress && $progress(45, 'Membuat preview halaman dari PDF');
        if (count($pagePreviews) < 1) {
            throw new RuntimeException('Preview halaman tidak berhasil dibuat.');
        }

        $progress && $progress(60, 'Membaca struktur IDML');
        $schema = $this->idmlLayoutParserService->parseToSchema($design, null, $pagePreviews, ['allow_out_of_bounds' => $force]);
        $progress && $progress(75, 'Membaca spread, frame, dan text dari IDML');
        $schemaPages = $schema['pages'] ?? [];
        if (count($schemaPages) < 1) {
            throw new RuntimeException('Schema desain tidak memiliki halaman.');
        }

        $photoFrameCount = collect($schemaPages)->sum(fn (array $page) => count($page['frames'] ?? []));
        if ($photoFrameCount < 1) {
            Log::warning('Parser IDML tidak menemukan frame foto; lanjut sebagai background-only template.', [
                'design_id' => $design->id ?? null,
            ]);
        }

        $editorBackgroundMeta = $this->generateCleanEditorBackgrounds($design, $schemaPages);
        $editorPages = $editorBackgroundMeta['pages'] ?? [];

        $schemaPagesByNumber = collect($schemaPages)
            ->filter(fn ($page) => is_array($page))
            ->keyBy(fn (array $page) => (int) ($page['page_number'] ?? 0));

        $totalPageCount = max(count($pagePreviews), count($schemaPages));
        $mergedPages = [];

        for ($pageNumber = 1; $pageNumber <= $totalPageCount; $pageNumber++) {
            $schemaPage = $schemaPagesByNumber->get($pageNumber, []);
            $previewPath = $pagePreviews[$pageNumber] ?? null;
            $previewUrl = $previewPath ? asset('storage/'.ltrim((string) $previewPath, '/')) : null;
            $editorPath = $editorPages[$pageNumber] ?? null;
            $editorUrl = $editorPath ? asset('storage/'.ltrim((string) $editorPath, '/')) : null;

            $mergedPages[] = array_merge($schemaPage, [
                'page_number' => $pageNumber,
                'background_url' => $previewUrl ?? ($schemaPage['background_url'] ?? null),
                'preview_url' => $previewUrl ?? ($schemaPage['preview_url'] ?? null),
                'editor_background_url' => $editorUrl,
                'clean_background_url' => $editorUrl,
                'background_missing' => empty($previewUrl),
                'frames' => $schemaPage['frames'] ?? [],
                'texts' => $schemaPage['texts'] ?? [],
            ]);
        }

        $progress && $progress(85, 'Menggabungkan background PDF dengan layout IDML');
        $schema['pages'] = $mergedPages;
        $schema['version'] = '1.0';
        $schema['source'] = 'idml_package';
        $schema['meta'] = array_merge($schema['meta'] ?? [], [
            'photo_frames_detected' => $photoFrameCount,
            'text_frames_detected' => collect($schema['pages'] ?? [])->sum(fn (array $page) => count($page['texts'] ?? [])),
            'clean_background_status' => $editorBackgroundMeta['status'] ?? 'failed',
            'clean_background_pages_count' => count($editorPages),
            'clean_background_error' => $editorBackgroundMeta['error'] ?? null,
            'clean_background_renderer' => $editorBackgroundMeta['renderer'] ?? null,
        ]);
        if (! empty($editorBackgroundMeta['warning'])) {
            $schema['meta']['clean_background_warning'] = $editorBackgroundMeta['warning'];
        }
        if ($photoFrameCount < 1) {
            $schema['meta']['warning'] = 'Tidak ada frame foto terdeteksi; template diproses sebagai background-only.';
        }
        $previewPagesCount = count($pagePreviews);
        $schemaPagesCount = count($schema['pages'] ?? []);

        $totalPages = (int) $design->total_pages;
        $pagesCountSource = (string) ($design->pages_count_source ?: 'manual');
        if ($previewPagesCount > 0) {
            $totalPages = $previewPagesCount;
            $pagesCountSource = 'pdf';
        } elseif ($schemaPagesCount > 0) {
            $totalPages = $schemaPagesCount;
            $pagesCountSource = 'idml';
        }

        $progress && $progress(95, 'Menyimpan design schema');
        $design->update([
            'design_schema' => $schema,
            'design_schema_source' => 'idml_package',
            'design_schema_version' => '1.0',
            'design_schema_generated_at' => now(),
            'design_schema_parser_meta' => $schema['meta'] ?? null,
            'preview_status' => 'ready',
            'preview_error' => null,
            'schema_status' => 'ready',
            'schema_error' => null,
            'schema_generated_at' => now(),
            'schema_pages_count' => $schemaPagesCount > 0 ? $schemaPagesCount : null,
            'preview_pages_count' => $previewPagesCount > 0 ? $previewPagesCount : null,
            'total_pages' => $totalPages,
            'pages_count_source' => $pagesCountSource,
        ]);

        return $design->fresh();
    }

    private function generateCleanEditorBackgrounds(PhotobookContributorDesign $design, array $schemaPages, bool $keepTemp = false, bool $debug = false): array
    {
        $idmlRelative = $design->package_idml_file ?: $design->idml_file;
        $idmlPath = $idmlRelative ? Storage::disk('public')->path($idmlRelative) : null;
        if (! $idmlPath || ! is_file($idmlPath)) {
            return ['status' => 'failed', 'error' => 'File IDML tidak tersedia untuk editor background.'];
        }

        $textObjectIds = collect($schemaPages)->flatMap(fn (array $p) => $p['texts'] ?? [])->pluck('source_object_id')->filter()->unique()->values()->all();
        $textStoryIds = collect($schemaPages)->flatMap(fn (array $p) => $p['texts'] ?? [])->pluck('source_story')->filter()->unique()->values()->all();
        if (empty($textObjectIds) && empty($textStoryIds)) {
            return ['status' => 'failed', 'error' => 'Text editable tidak ditemukan untuk dibersihkan.'];
        }

        $tmpBase = storage_path('app/tmp/photobook/idml-clean');
        if (! is_dir($tmpBase)) mkdir($tmpBase, 0775, true);
        $tmpDir = $tmpBase.'/design-'.$design->id.'-'.uniqid('', true);
        $extractDir = $tmpDir.'/extract';
        $cleanDir = $tmpDir.'/clean';
        $cleanIdml = $tmpDir.'/clean.idml';
        mkdir($tmpDir, 0775, true);
        mkdir($extractDir, 0775, true);
        mkdir($cleanDir, 0775, true);

        try {
            $zip = new ZipArchive();
            if ($zip->open($idmlPath) !== true) throw new RuntimeException('IDML asli tidak valid/corrupt.');
            $zip->extractTo($extractDir);
            $zip->close();

            $this->copyDirectory($extractDir, $cleanDir);

            $removedTextFramesCount = 0;
            foreach (glob($cleanDir.'/Spreads/*.xml') ?: [] as $spreadFile) {
                $dom = new DOMDocument();
                $dom->load($spreadFile);
                $xpath = new DOMXPath($dom);
                $nodes = $xpath->query('//*[local-name()="TextFrame"]');
                $toDelete = [];
                foreach ($nodes ?: [] as $node) {
                    if (! $node instanceof \DOMElement) continue;
                    $self = trim((string) $node->getAttribute('Self'));
                    $story = trim((string) $node->getAttribute('ParentStory'));
                    if (($self !== '' && in_array($self, $textObjectIds, true)) || ($story !== '' && in_array($story, $textStoryIds, true))) {
                        $toDelete[] = $node;
                    }
                }
                foreach ($toDelete as $node) {
                    $node->parentNode?->removeChild($node);
                }
                $removedTextFramesCount += count($toDelete);
                $dom->save($spreadFile);
            }
            Log::info('Clean IDML editor background generated.', [
                'design_id' => $design->id,
                'text_frames_removed' => $removedTextFramesCount,
                'clean_idml_path' => $cleanIdml,
            ]);

            $archive = new ZipArchive();
            if ($archive->open($cleanIdml, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat clean.idml.');
            }
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($cleanDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isDir()) continue;
                $filePath = $file->getRealPath();
                if (! $filePath || $filePath === $cleanIdml) continue;
                $local = ltrim(str_replace($cleanDir, '', $filePath), '/');
                $archive->addFile($filePath, $local);
            }
            $archive->close();

            $editorDir = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages";
            try {
                $convertResult = $this->convertIdmlToPdf($cleanIdml, $tmpDir, $design);
                $pdfRelative = $convertResult['pdf_path'];
                Log::info('Clean PDF generated for editor background.', [
                    'design_id' => $design->id,
                    'clean_pdf_generated' => ! empty($pdfRelative),
                    'clean_pdf_path' => $pdfRelative,
                    'clean_background_renderer' => $convertResult['renderer'] ?? null,
                ]);
                $pages = $this->pdfPreviewService->generateEditorPagePreviewsFromPdfPath($design, $pdfRelative, $editorDir);
                Log::info('Clean editor JPG pages generated.', [
                    'design_id' => $design->id,
                    'clean_jpg_pages_generated_count' => count($pages),
                ]);

                return ['status' => 'ready', 'pages' => $pages, 'renderer' => $convertResult['renderer'] ?? null, 'debug' => $debug ? ($convertResult['debug'] ?? []) : []];
            } catch (\Throwable $convertError) {
                Log::warning('Convert clean IDML ke PDF gagal. Beralih ke laravel schema fallback.', [
                    'design_id' => $design->id,
                    'error' => $convertError->getMessage(),
                ]);

                return $this->generateSchemaFallbackEditorBackgrounds($design, $schemaPages, $convertError->getMessage());
            }
        } catch (\Throwable $e) {
            Log::warning('Generate clean editor background gagal.', ['design_id' => $design->id, 'error' => $e->getMessage()]);
            return ['status' => 'failed', 'error' => $e->getMessage()];
        } finally {
            if (! $keepTemp) $this->deleteDirectory($tmpDir);
        }
    }

    public function debugCleanEditorBackground(PhotobookContributorDesign $design, bool $keepTemp = false): array
    {
        $schema = $this->idmlLayoutParserService->parseToSchema($design, null, [], ['allow_out_of_bounds' => true]);
        $schemaPages = $schema['pages'] ?? [];
        return $this->generateCleanEditorBackgrounds($design, $schemaPages, $keepTemp, true);
    }

    private function convertIdmlToPdf(string $cleanIdmlPath, string $tmpDir, PhotobookContributorDesign $design): array
    {
        $outDir = $tmpDir.'/pdf';
        if (! is_dir($outDir)) mkdir($outDir, 0775, true);
        $libreOfficeUnsupportedIdml = false;
        $resolvedBinary = $this->resolveLibreOfficeBinary();
        if ($resolvedBinary) {
            $cmd = sprintf(
                '%s --headless --convert-to pdf --outdir %s %s',
                escapeshellarg($resolvedBinary),
                escapeshellarg($outDir),
                escapeshellarg($cleanIdmlPath)
            );
            $fullCmd = $cmd.' 2>&1';
            $lines = [];
            $code = 0;
            exec($fullCmd, $lines, $code);
            $stdout = trim(implode("\n", $lines));
            $stderr = $stdout;
            $libreOfficeUnsupportedIdml = str_contains(strtolower($stdout.' '.$stderr), 'source file could not be loaded');
            Log::info('LibreOffice clean IDML convert execution.', [
                'design_id' => $design->id,
                'resolved_libreoffice_binary' => $resolvedBinary,
                'clean_idml_path' => $cleanIdmlPath,
                'convert_command' => $cmd,
                'stdout' => $stdout,
                'stderr' => $stderr,
                'exit_code' => $code,
                'libreoffice_idml_supported' => ! $libreOfficeUnsupportedIdml,
            ]);
            if (! $libreOfficeUnsupportedIdml && $code === 0) {
                $pdf = $outDir.'/clean.pdf';
                if (! is_file($pdf)) $pdf = (glob($outDir.'/*.pdf') ?: [])[0] ?? '';
                if ($pdf && is_file($pdf)) {
                    $target = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages/clean.pdf";
                    Storage::disk('public')->put($target, file_get_contents($pdf));
                    return ['renderer' => 'libreoffice', 'pdf_path' => $target, 'debug' => ['libreoffice_stdout' => $stdout, 'libreoffice_stderr' => $stderr, 'libreoffice_exit_code' => $code]];
                }
            }
        }

        $scribus = $this->resolveScribusBinary();
        if (! $scribus) {
            throw new RuntimeException('Scribus tidak ditemukan untuk convert clean.idml.');
        }
        $scriptPath = $tmpDir.'/scribus_export_pdf.py';
        $outputPdf = $outDir.'/clean.pdf';
        file_put_contents($scriptPath, implode("\n", [
            'import sys',
            'import scribus',
            'doc_opened = False',
            'input_idml = r"'.$cleanIdmlPath.'"',
            'output_pdf = r"'.$outputPdf.'"',
            'try:',
            '    if not scribus.openDoc(input_idml):',
            '        raise Exception("Scribus gagal membuka IDML")',
            '    doc_opened = True',
            '    pdf = scribus.PDFfile()',
            '    pdf.file = output_pdf',
            '    pdf.save()',
            '    if doc_opened:',
            '        scribus.closeDoc()',
            '    scribus.fileQuit()',
            '    sys.exit(0)',
            'except Exception as e:',
            '    print(str(e))',
            '    try:',
            '        if doc_opened:',
            '            scribus.closeDoc()',
            '    except Exception:',
            '        pass',
            '    sys.exit(1)',
        ]));
        $useXvfb = filter_var(env('PHOTOBOOK_SCRIBUS_USE_XVFB', true), FILTER_VALIDATE_BOOLEAN);
        $xvfbRun = $this->resolveXvfbRunBinary();
        if (! $useXvfb || ! $xvfbRun) throw new RuntimeException('xvfb-run wajib tersedia untuk server headless Scribus.');
        $renderer = 'scribus_xvfb';

        $command = [$xvfbRun, '-a', $scribus, '-g', '-ns', '-py', $scriptPath];
        $fullScribusCmd = implode(' ', array_map('escapeshellarg', $command));
        $startedAt = now();
        Log::info('Scribus clean IDML convert starting.', [
            'design_id' => $design->id,
            'command' => $fullScribusCmd,
            'clean_idml_path' => $cleanIdmlPath,
            'script_path' => $scriptPath,
            'output_pdf_path' => $outputPdf,
            'scribus_binary' => $scribus,
            'xvfb_run_binary' => $xvfbRun,
            'timeout_seconds' => self::SCRIBUS_TIMEOUT_SECONDS,
            'started_at' => $startedAt->toDateTimeString(),
        ]);
        $process = new Process($command, null, [
            'QT_QPA_PLATFORM' => (string) env('QT_QPA_PLATFORM', 'offscreen'),
            'HOME' => (string) env('PHOTOBOOK_SCRIBUS_HOME', '/tmp'),
        ]);
        $process->setTimeout(self::SCRIBUS_TIMEOUT_SECONDS);
        $process->setIdleTimeout(self::SCRIBUS_IDLE_TIMEOUT_SECONDS);
        $timedOut = false;
        try {
            $process->run();
        } catch (ProcessTimedOutException $e) {
            $timedOut = true;
            $process->stop(1, SIGKILL);
            @exec('pkill -f '.escapeshellarg('scribus -g -ns -py '.$scriptPath));
            @exec('pkill -f '.escapeshellarg($xvfbRun.' -a '.$scribus.' -g -ns -py '.$scriptPath));
            @exec('pkill -f '.escapeshellarg('Xvfb'));
        }
        $exitCode = $process->getExitCode() ?? 1;
        $output = trim($process->getOutput());
        $stderr = trim($process->getErrorOutput());
        $outputFiles = glob($outDir.'/*') ?: [];
        $duration = $startedAt->diffInSeconds(now());
        Log::info('Scribus clean IDML convert execution.', [
            'design_id' => $design->id,
            'scribus_binary' => $scribus,
            'xvfb_run_binary' => $xvfbRun,
            'use_xvfb' => true,
            'clean_idml_path' => $cleanIdmlPath,
            'script_path' => $scriptPath,
            'command' => $fullScribusCmd,
            'duration_seconds' => $duration,
            'stdout' => $output,
            'stderr' => $stderr,
            'exit_code' => $exitCode,
            'output_pdf_path' => $outputPdf,
            'output_files' => $outputFiles,
            'expected_pdf_exists' => is_file($outputPdf) ? 'yes' : 'no',
            'timeout' => $timedOut ? 'yes' : 'no',
        ]);
        if ($timedOut) {
            throw new RuntimeException('Scribus timeout saat import/export clean.idml');
        }
        if ($exitCode !== 0 || ! is_file($outputPdf)) {
            throw new RuntimeException('Scribus convert failed. exit_code='.$exitCode.', stderr='.$stderr.', stdout='.$output.', command='.$fullScribusCmd);
        }
        $target = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages/clean.pdf";
        Storage::disk('public')->put($target, file_get_contents($outputPdf));
        return ['renderer' => $renderer, 'pdf_path' => $target, 'debug' => ['scribus_stdout' => $output, 'scribus_stderr' => $stderr, 'scribus_exit_code' => $exitCode]];
    }



    private function generateSchemaFallbackEditorBackgrounds(PhotobookContributorDesign $design, array $schemaPages, ?string $previousError = null): array
    {
        try {
            $editorDir = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages";
            Storage::disk('public')->makeDirectory($editorDir);

            $schema = (array) ($design->design_schema ?? []);
            $schemaWidth = (int) ($schema['page_width'] ?? 0);
            $schemaHeight = (int) ($schema['page_height'] ?? 0);

            $pages = [];
            foreach ($schemaPages as $index => $page) {
                $pageNumber = (int) ($page['page_number'] ?? ($index + 1));
                $width = max(1, (int) (($page['page_width'] ?? $schemaWidth) ?: $schemaWidth ?: 1200));
                $height = max(1, (int) (($page['page_height'] ?? $schemaHeight) ?: $schemaHeight ?: 1200));

                $canvas = imagecreatetruecolor($width, $height);
                if ($canvas === false) {
                    throw new RuntimeException('Gagal membuat canvas fallback untuk halaman '.$pageNumber);
                }

                $white = imagecolorallocate($canvas, 255, 255, 255);
                $fill = imagecolorallocate($canvas, 230, 230, 230);
                $border = imagecolorallocate($canvas, 180, 180, 180);
                imagefilledrectangle($canvas, 0, 0, $width, $height, $white);

                foreach (($page['frames'] ?? []) as $frame) {
                    $this->drawFallbackFrame($canvas, (array) $frame, $fill, $border);
                }

                $filename = sprintf('page-%d.jpg', $pageNumber);
                $absolutePath = Storage::disk('public')->path($editorDir.'/'.$filename);
                imagejpeg($canvas, $absolutePath, 88);
                imagedestroy($canvas);

                $pages[$pageNumber] = $editorDir.'/'.$filename;
            }

            return [
                'status' => 'ready',
                'pages' => $pages,
                'renderer' => 'laravel_schema_fallback',
                'error' => null,
                'warning' => 'Generated from parsed schema fallback, not exact InDesign render',
                'previous_error' => $previousError,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'failed',
                'error' => 'Fallback renderer gagal: '.$e->getMessage(),
                'renderer' => 'laravel_schema_fallback',
            ];
        }
    }

    private function drawFallbackFrame($canvas, array $frame, int $fill, int $border): void
    {
        $polygonPoints = $frame['polygon_points'] ?? null;
        if (is_array($polygonPoints) && count($polygonPoints) >= 3) {
            $points = [];
            foreach ($polygonPoints as $point) {
                $x = (int) round((float) ($point['x'] ?? 0));
                $y = (int) round((float) ($point['y'] ?? 0));
                $points[] = $x;
                $points[] = $y;
            }
            $pointCount = (int) floor(count($points) / 2);
            if ($pointCount >= 3) {
                imagefilledpolygon($canvas, $points, $pointCount, $fill);
                imagepolygon($canvas, $points, $pointCount, $border);
                return;
            }
        }

        $x = (int) round((float) ($frame['x'] ?? 0));
        $y = (int) round((float) ($frame['y'] ?? 0));
        $w = max(1, (int) round((float) ($frame['width'] ?? 1)));
        $h = max(1, (int) round((float) ($frame['height'] ?? 1)));
        imagefilledrectangle($canvas, $x, $y, $x + $w, $y + $h, $fill);
        imagerectangle($canvas, $x, $y, $x + $w, $y + $h, $border);
    }

    private function resolveLibreOfficeBinary(): ?string
    {
        $envBinary = env('LIBREOFFICE_BINARY');
        $candidates = [
            is_string($envBinary) ? trim($envBinary) : '',
            '/usr/bin/soffice',
            '/usr/bin/libreoffice',
            '/usr/local/bin/soffice',
            '/usr/local/bin/libreoffice',
            trim((string) shell_exec('command -v soffice 2>/dev/null')),
            trim((string) shell_exec('command -v libreoffice 2>/dev/null')),
            trim((string) shell_exec('which soffice 2>/dev/null')),
            trim((string) shell_exec('which libreoffice 2>/dev/null')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }

            $absolutePath = str_starts_with($candidate, '/') ? realpath($candidate) ?: $candidate : null;
            if (! $absolutePath || ! str_starts_with($absolutePath, '/')) {
                continue;
            }

            if (file_exists($absolutePath) && is_executable($absolutePath)) {
                return $absolutePath;
            }
        }

        return null;
    }

    private function resolveScribusBinary(): ?string
    {
        $envBinary = env('SCRIBUS_BINARY');
        $candidates = [
            is_string($envBinary) ? trim($envBinary) : '',
            '/usr/bin/scribus',
            '/usr/bin/scribus-ng',
            '/usr/bin/scribus-trunk',
            trim((string) shell_exec('command -v scribus 2>/dev/null')),
            trim((string) shell_exec('command -v scribus-ng 2>/dev/null')),
            trim((string) shell_exec('command -v scribus-trunk 2>/dev/null')),
        ];
        foreach ($candidates as $candidate) {
            if ($candidate === '') continue;
            $absolutePath = str_starts_with($candidate, '/') ? realpath($candidate) ?: $candidate : null;
            if (! $absolutePath || ! str_starts_with($absolutePath, '/')) continue;
            if (file_exists($absolutePath) && is_executable($absolutePath)) return $absolutePath;
        }
        return null;
    }

    private function resolveXvfbRunBinary(): ?string
    {
        $envBinary = env('XVFB_RUN_BINARY');
        $candidates = [
            is_string($envBinary) ? trim($envBinary) : '',
            '/usr/bin/xvfb-run',
            '/usr/local/bin/xvfb-run',
            trim((string) shell_exec('command -v xvfb-run 2>/dev/null')),
            trim((string) shell_exec('which xvfb-run 2>/dev/null')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') continue;
            $absolutePath = str_starts_with($candidate, '/') ? realpath($candidate) ?: $candidate : null;
            if (! $absolutePath || ! str_starts_with($absolutePath, '/')) continue;
            if (file_exists($absolutePath) && is_executable($absolutePath)) return $absolutePath;
        }

        return null;
    }

    private function deleteDirectory(string $directory): void
    {
        if (! is_dir($directory)) return;
        foreach (scandir($directory) ?: [] as $item) {
            if (in_array($item, ['.', '..'], true)) continue;
            $path = $directory.'/'.$item;
            is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);
        }
        @rmdir($directory);
    }

    private function copyDirectory(string $source, string $destination): void
    {
        if (! is_dir($source)) {
            throw new RuntimeException('Folder source clean background tidak ditemukan.');
        }

        if (! is_dir($destination)) {
            mkdir($destination, 0775, true);
        }

        foreach (scandir($source) ?: [] as $item) {
            if (in_array($item, ['.', '..'], true)) continue;
            $from = $source.'/'.$item;
            $to = $destination.'/'.$item;
            if (is_dir($from)) {
                $this->copyDirectory($from, $to);
                continue;
            }
            copy($from, $to);
        }
    }
}
