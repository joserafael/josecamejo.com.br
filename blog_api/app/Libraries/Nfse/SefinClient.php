<?php

namespace App\Libraries\Nfse;

class SefinClient implements SefinClientInterface
{
    public function __construct(private readonly NfseConfig $config)
    {
    }

    public function enviarDps(string $signedDpsXml): array
    {
        $this->config->validateForCertificate();

        $gz = gzencode($signedDpsXml, 9);
        if ($gz === false) {
            throw new NfseException('Falha ao compactar XML da DPS com GZip.');
        }

        $url     = rtrim($this->config->getSefinBaseUrl(), '/') . '/nfse';
        $payload = json_encode(['dpsXmlGZipB64' => base64_encode($gz)], JSON_UNESCAPED_SLASHES);

        return $this->request('POST', $url, $payload === false ? '{}' : $payload);
    }

    public function registrarEventoCancelamento(string $chaveAcesso, string $signedEventoXml): array
    {
        $this->config->validateForCertificate();

        $gz = gzencode($signedEventoXml, 9);
        if ($gz === false) {
            throw new NfseException('Falha ao compactar XML do evento de cancelamento com GZip.');
        }

        $url     = rtrim($this->config->getSefinBaseUrl(), '/') . '/nfse/' . rawurlencode($chaveAcesso) . '/eventos';
        $payload = json_encode(['pedidoRegistroEventoXmlGZipB64' => base64_encode($gz)], JSON_UNESCAPED_SLASHES);

        return $this->request('POST', $url, $payload === false ? '{}' : $payload);
    }

    public function consultarParametrosMunicipais(
        string $cTribNac,
        ?string $competencia = null,
        string $codigoMunicipio = NfseConfig::MUNICIPIO_IBGE
    ): array {
        $this->config->validateForCertificate();

        $comp = $competencia !== null && trim($competencia) !== ''
            ? trim($competencia)
            : (new \DateTimeImmutable('first day of this month', new \DateTimeZone(DpsBuilder::TIMEZONE_BRASIL)))->format('Y-m-d');

        $url = rtrim($this->config->getAdnParamBaseUrl(), '/')
            . '/' . rawurlencode($codigoMunicipio)
            . '/' . rawurlencode($cTribNac)
            . '/' . rawurlencode($comp)
            . '/aliquota';

        $res        = $this->request('GET', $url);
        $res['url'] = $url;

        return $res;
    }

    /**
     * Executes an mTLS HTTP request via cURL.
     *
     * @return array{http_status: int, body: array<string, mixed>|null, raw_body: string}
     *
     * @throws NfseTransportException On timeout, network/TLS failure, or HTTP 5xx.
     */
    protected function request(string $method, string $url, ?string $jsonBody = null): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new NfseTransportException('Falha ao inicializar cliente cURL.');
        }

        $headers = [
            'Accept: application/json',
            'User-Agent: ' . $this->config->verAplic,
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_TIMEOUT        => $this->config->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => min(15, $this->config->timeoutSeconds),
            CURLOPT_SSLCERT        => $this->config->certPemPath,
            CURLOPT_SSLKEY         => $this->config->keyPemPath,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING       => '',
        ];

        if ($jsonBody !== null) {
            $headers[]                  = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = $jsonBody;
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $rawBody  = curl_exec($ch);
        $errno    = curl_errno($ch);
        $error    = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawBody === false || $errno !== 0) {
            throw new NfseTransportException(
                "Erro de transporte ao comunicar com a Sefin/ADN (cURL #{$errno}): {$error}",
                504,
                ['curl_errno' => $errno, 'curl_error' => $error, 'url' => $url]
            );
        }

        $decoded = json_decode((string) $rawBody, true);
        $body    = is_array($decoded) ? $decoded : null;

        if ($httpCode >= 500 || $httpCode === 0) {
            throw new NfseTransportException(
                "Sefin/ADN retornou erro de servidor (HTTP {$httpCode}). Reenvio idempotente permitido.",
                502,
                ['http_status' => $httpCode, 'body' => $body, 'raw_body' => (string) $rawBody, 'url' => $url]
            );
        }

        return [
            'http_status' => $httpCode,
            'body'        => $body,
            'raw_body'    => (string) $rawBody,
        ];
    }
}
