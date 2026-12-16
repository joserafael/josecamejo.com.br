<?php

namespace App\Libraries\Nfse;

interface SefinClientInterface
{
    /**
     * Sends a signed DPS XML to POST /nfse wrapped as {"dpsXmlGZipB64": ...}.
     *
     * @return array{http_status: int, body: array<string, mixed>|null, raw_body: string}
     *
     * @throws NfseTransportException On timeout, cURL failure, or HTTP 5xx.
     */
    public function enviarDps(string $signedDpsXml): array;

    /**
     * Registers a cancellation event (e101101) at POST /nfse/{chaveAcesso}/eventos.
     *
     * @return array{http_status: int, body: array<string, mixed>|null, raw_body: string}
     *
     * @throws NfseTransportException On timeout, cURL failure, or HTTP 5xx.
     */
    public function registrarEventoCancelamento(string $chaveAcesso, string $signedEventoXml): array;

    /**
     * Queries municipal tax parameters (Indaiatuba/SP IBGE 3520509) on ADN Parametrização.
     *
     * @return array{http_status: int, body: array<string, mixed>|null, raw_body: string, url: string}
     *
     * @throws NfseTransportException On timeout, cURL failure, or HTTP 5xx.
     */
    public function consultarParametrosMunicipais(
        string $cTribNac,
        ?string $competencia = null,
        string $codigoMunicipio = NfseConfig::MUNICIPIO_IBGE
    ): array;
}
