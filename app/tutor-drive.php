<?php
declare(strict_types=1);

namespace Campus\Tutor;

use Closure;
use DomainException;

require_once __DIR__.'/tutor-import.php';

// Las tres dependencias son servicios internos de confianza, nunca parámetros HTTP.
final class ReadOnlyDrive implements DriveCatalog
{
    public function __construct(
        private Closure $authorizedLookup,
        private Closure $readVersion,
        private Closure $offlineWorker
    ) {}

    public function candidates(int $course): array
    {
        return ($this->authorizedLookup)($course);
    }

    public function extract(array $record): array
    {
        // La lectura debe volver a verificar ACL y resolver por ID y versión, sin concatenar rutas.
        $stream = ($this->readVersion)($record);
        if (!is_resource($stream)) throw new DomainException('stream');
        try {
            $pdf = stream_get_contents($stream, 25165825);
        } finally {
            fclose($stream);
        }
        if (!is_string($pdf) || strlen($pdf)>25165824 || !str_starts_with($pdf, '%PDF-')
            || !hash_equals($record['sha256'], hash('sha256',$pdf))) throw new DomainException('bytes');
        $doc = ($this->offlineWorker)($pdf);
        if (!is_array($doc) || !hash_equals($record['sha256'], $doc['sha256'] ?? '')) {
            throw new DomainException('worker');
        }
        return $doc;
    }
}
