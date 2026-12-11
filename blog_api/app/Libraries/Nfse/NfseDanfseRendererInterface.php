<?php

namespace App\Libraries\Nfse;

/**
 * Clean extension hook for future DANFSE PDF generation (e.g. dompdf / mpdf).
 */
interface NfseDanfseRendererInterface
{
    /**
     * Renders a binary DANFSE PDF document from a persisted NFS-e emission record.
     *
     * @param array<string, mixed> $emissao
     */
    public function renderPdf(array $emissao): string;

    /**
     * MIME type returned by the renderer (default: application/pdf).
     */
    public function getMimeType(): string;
}
