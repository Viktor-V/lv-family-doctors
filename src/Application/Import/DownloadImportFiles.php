<?php

declare(strict_types=1);

namespace App\Application\Import;

use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionRepository;
use App\Domain\Import\ImportVersionStatus;
use DateTimeImmutable;
use Throwable;

final readonly class DownloadImportFiles
{
    public function __construct(
        private ImportVersionRepository $versions,
        private ImportFileSource $source,
        private ImportFileStorage $storage,
    ) {
    }

    /**
     * @param list<ImportSource> $sources
     *
     * @return list<DownloadResult>
     */
    public function download(array $sources, bool $force = false): array
    {
        $results = [];

        foreach ($sources as $source) {
            $results[] = $this->downloadOne($source, $force);
        }

        return $results;
    }

    private function downloadOne(ImportSource $source, bool $force): DownloadResult
    {
        $downloaded = null;

        try {
            $downloaded = $this->source->fetch($source);
            $existing = $this->versions->findByRegionAndHash($source->region, $downloaded->fileHash);

            if ($existing instanceof ImportVersion) {
                return $force
                    ? $this->restage($source, $downloaded, $existing)
                    : $this->handleExisting($source, $downloaded, $existing);
            }

            return $this->storeNew($source, $downloaded);
        } catch (Throwable $exception) {
            if ($downloaded instanceof DownloadedImportFile) {
                $this->storage->deleteTemporary($downloaded->temporaryPath);
            }

            return new DownloadResult(
                $source->region,
                DownloadStatus::Failed,
                $downloaded?->fileHash,
                $exception->getMessage(),
            );
        }
    }

    private function restage(
        ImportSource $source,
        DownloadedImportFile $downloaded,
        ImportVersion $existing,
    ): DownloadResult {
        $this->storage->store($source->region, $downloaded->fileHash, $downloaded->temporaryPath);

        try {
            $this->versions->save($existing->reopen());
        } catch (Throwable $exception) {
            $this->storage->delete($source->region, $downloaded->fileHash);

            throw $exception;
        }

        return new DownloadResult(
            $source->region,
            DownloadStatus::Stored,
            $downloaded->fileHash,
            'Re-staged for a forced import.',
        );
    }

    private function handleExisting(
        ImportSource $source,
        DownloadedImportFile $downloaded,
        ImportVersion $existing,
    ): DownloadResult {
        if ($existing->status === ImportVersionStatus::Candidate
            && !$this->storage->exists($source->region, $downloaded->fileHash)) {
            $this->storage->store($source->region, $downloaded->fileHash, $downloaded->temporaryPath);

            return new DownloadResult(
                $source->region,
                DownloadStatus::Stored,
                $downloaded->fileHash,
                'Restored missing staged file.',
            );
        }

        $this->storage->deleteTemporary($downloaded->temporaryPath);

        return new DownloadResult(
            $source->region,
            DownloadStatus::Skipped,
            $downloaded->fileHash,
            'The file is already known.',
        );
    }

    private function storeNew(ImportSource $source, DownloadedImportFile $downloaded): DownloadResult
    {
        $this->storage->store($source->region, $downloaded->fileHash, $downloaded->temporaryPath);

        try {
            $this->versions->save(new ImportVersion(
                null,
                $source->region,
                $source->fileName,
                $downloaded->fileHash,
                new DateTimeImmutable(),
                $downloaded->sourceModifiedAt,
                ImportVersionStatus::Candidate,
                0,
            ));
        } catch (Throwable $exception) {
            $this->storage->delete($source->region, $downloaded->fileHash);

            throw $exception;
        }

        return new DownloadResult(
            $source->region,
            DownloadStatus::Stored,
            $downloaded->fileHash,
            'Staged for import.',
        );
    }
}
