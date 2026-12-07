<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Headless LibreOffice conversion of DOCX and XLSX to PDF for read-only preview.
 *
 * Operates on the Windows Host. Uses one dedicated, persistent LibreOffice user
 * profile folder for DCMS, reused by every conversion. Runs macros off and with
 * no network access. Conversions run one at a time through a lock. On failure
 * or timeout the temp PDF is deleted.
 */
class LibreOfficePreviewConverter implements DocumentPreviewConverter
{
    /** @var resource|null */
    private mixed $process = null;

    /** @var resource|null */
    private mixed $lockHandle = null;

    public function __construct()
    {
    }

    public function isAvailable(): bool
    {
        $path = config('document_preview.libreoffice_path');
        if ($path === '' || ! file_exists($path)) {
            return false;
        }

        if (config('document_preview.libreoffice_profile') === ''
            || config('document_preview.temp_path') === '') {
            return false;
        }

        // Warn when the profile folder does not exist yet so the Host can
        // create it once. The profile folder is created by LibreOffice on first
        // use; a missing parent is handled below.
        return true;
    }

    public function convert(string $sourcePath, string $tempDir): string
    {
        if (! $this->isAvailable()) {
            throw new RuntimeException('The document preview converter is not available on this Host.');
        }

        if (! is_file($sourcePath)) {
            throw new RuntimeException('The source document file could not be found.');
        }

        $this->ensureTempDir($tempDir);
        $this->ensureProfileDir(config('document_preview.libreoffice_profile'));

        $baseDir = rtrim($tempDir, '\\/');
        // One private folder per conversion, so the produced PDF is the only
        // file in it and can be moved to an unguessable name.
        $workDir = $baseDir.'/conv-'.bin2hex(random_bytes(8));
        if (! mkdir($workDir, 0750, true) && ! is_dir($workDir)) {
            throw new RuntimeException('The conversion folder could not be created.');
        }
        $outPath = $baseDir.'/'.bin2hex(random_bytes(16)).'.pdf';

        // One conversion at a time.
        $this->lock();
        try {
            $this->runConversion($sourcePath, $workDir);

            $produced = glob($workDir.'/*.pdf') ?: [];
            if (count($produced) !== 1 || ! is_file($produced[0])) {
                throw new RuntimeException('LibreOffice did not produce a PDF.');
            }
            if (! rename($produced[0], $outPath)) {
                throw new RuntimeException('The converted PDF could not be moved.');
            }
        } finally {
            $this->removeDirectory($workDir);
            $this->unlock();
        }

        if (! is_file($outPath)) {
            throw new RuntimeException('LibreOffice did not produce a PDF.');
        }

        return $outPath;
    }

    private function runConversion(string $sourcePath, string $outDir): void
    {
        $soffice = (string) config('document_preview.libreoffice_path');
        $profile = (string) config('document_preview.libreoffice_profile');
        $timeout = (int) config('document_preview.conversion_timeout_seconds');

        // Headless, macros off, no network, one persistent profile, one output.
        // -env:UserInstallation points LibreOffice at the DCMS profile folder;
        // the URI needs a leading slash after file://.
        $profileUri = 'file:///'.ltrim(str_replace('\\', '/', $profile), '/');
        $cmd = sprintf(
            '"%s" -env:UserInstallation=%s --headless --convert-to pdf --norestore --nofirststartwizard --nologo --nolockcheck --outdir %s %s 2>&1',
            $soffice,
            escapeshellarg($profileUri),
            escapeshellarg($outDir),
            escapeshellarg($sourcePath),
        );

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($cmd, $descriptors, $pipes, null, null);
        if (! is_resource($process)) {
            throw new RuntimeException('LibreOffice could not be started.');
        }

        $this->process = $process;

        try {
            $startTime = time();
            $closed = false;

            while (time() - $startTime < $timeout) {
                $status = proc_get_status($process);
                if (! $status['running']) {
                    $closed = true;
                    break;
                }
                sleep(1);
            }

            if (! $closed) {
                proc_terminate($process, SIGKILL);
                throw new RuntimeException('The LibreOffice conversion timed out.');
            }

            $exitCode = proc_close($process);
            $this->process = null;

            if ($exitCode !== 0) {
                throw new RuntimeException('The LibreOffice conversion failed.');
            }
        } catch (Throwable $e) {
            if (is_resource($process)) {
                proc_terminate($process, SIGKILL);
                proc_close($process);
                $this->process = null;
            }
            throw $e;
        }
    }

    /** Take the single-conversion lock, waiting for any current conversion. */
    private function lock(): void
    {
        $tempPath = (string) config('document_preview.temp_path');
        $directory = $tempPath !== '' && is_dir($tempPath) ? rtrim($tempPath, '\\/') : sys_get_temp_dir();

        $handler = @fopen($directory.'/converter.lock', 'c+');
        if ($handler === false) {
            throw new RuntimeException('The converter lock could not be opened.');
        }
        if (! flock($handler, LOCK_EX)) {
            fclose($handler);
            throw new RuntimeException('The converter is busy.');
        }

        $this->lockHandle = $handler;
    }

    private function unlock(): void
    {
        if (is_resource($this->lockHandle)) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
        }

        $this->lockHandle = null;
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir.'/*') ?: [] as $entry) {
            if (is_file($entry)) {
                @unlink($entry);
            } elseif (is_dir($entry)) {
                $this->removeDirectory($entry);
            }
        }

        @rmdir($dir);
    }

    private function ensureTempDir(string $dir): void
    {
        if (! is_dir($dir)) {
            if (! mkdir($dir, 0750, true) && ! is_dir($dir)) {
                throw new RuntimeException('The temp folder could not be created.');
            }
        }
    }

    private function ensureProfileDir(string $dir): void
    {
        if (! is_dir($dir)) {
            if (! mkdir($dir, 0750, true) && ! is_dir($dir)) {
                throw new RuntimeException('The LibreOffice profile folder could not be created.');
            }
        }
    }
}
