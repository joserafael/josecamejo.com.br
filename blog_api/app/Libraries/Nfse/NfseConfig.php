<?php

namespace App\Libraries\Nfse;

use App\Models\NfseEmissaoModel;

class NfseConfig
{
    public const MUNICIPIO_IBGE = '3520509'; // Indaiatuba/SP
    public const XMLNS_NFSE     = 'http://www.sped.fazenda.gov.br/nfse';

    public const SEFIN_URL_HOMOLOGACAO = 'https://sefin.producaorestrita.nfse.gov.br/SefinNacional';
    public const SEFIN_URL_PRODUCAO    = 'https://sefin.nfse.gov.br/SefinNacional';

    public const ADN_PARAM_URL_HOMOLOGACAO = 'https://adn.producaorestrita.nfse.gov.br/parametrizacao';
    public const ADN_PARAM_URL_PRODUCAO    = 'https://adn.nfse.gov.br/parametrizacao';

    public string $ambiente;
    public string $certPemPath;
    public string $keyPemPath;
    public string $cnpj;
    public string $im;
    public string $serie;
    public string $opSimpNac;
    public string $regEspTrib;
    public string $schemaVersion;
    public string $verAplic;
    public int $timeoutSeconds;

    /**
     * @param array<string, mixed> $overrides
     */
    public function __construct(array $overrides = [])
    {
        $env = strtolower(trim((string) ($overrides['ambiente'] ?? self::readEnv('NFSE_ENV', NfseEmissaoModel::AMBIENTE_HOMOLOGACAO))));
        $this->ambiente       = in_array($env, [NfseEmissaoModel::AMBIENTE_HOMOLOGACAO, NfseEmissaoModel::AMBIENTE_PRODUCAO], true)
            ? $env
            : NfseEmissaoModel::AMBIENTE_HOMOLOGACAO;

        $this->certPemPath    = trim((string) ($overrides['certPemPath'] ?? self::readEnv('NFSE_CERT_PEM_PATH', '')));
        $this->keyPemPath     = trim((string) ($overrides['keyPemPath'] ?? self::readEnv('NFSE_KEY_PEM_PATH', '')));
        $this->cnpj           = preg_replace('/\D+/', '', (string) ($overrides['cnpj'] ?? self::readEnv('NFSE_CNPJ', ''))) ?? '';
        $this->im             = trim((string) ($overrides['im'] ?? self::readEnv('NFSE_IM', '')));
        $this->serie          = preg_replace('/\D+/', '', (string) ($overrides['serie'] ?? self::readEnv('NFSE_SERIE', '00001'))) ?? '00001';
        $this->opSimpNac      = trim((string) ($overrides['opSimpNac'] ?? self::readEnv('NFSE_OP_SIMP_NAC', '3')));
        $this->regEspTrib     = trim((string) ($overrides['regEspTrib'] ?? self::readEnv('NFSE_REG_ESP_TRIB', '0')));
        $this->schemaVersion  = trim((string) ($overrides['schemaVersion'] ?? self::readEnv('NFSE_SCHEMA_VERSION', '1.01')));
        $this->verAplic       = trim((string) ($overrides['verAplic'] ?? self::readEnv('NFSE_VER_APLIC', 'BlogNfse_1.0')));
        $this->timeoutSeconds = (int) ($overrides['timeoutSeconds'] ?? self::readEnv('NFSE_TIMEOUT_SECONDS', '30'));
    }

    public function getTpAmb(): string
    {
        return $this->ambiente === NfseEmissaoModel::AMBIENTE_PRODUCAO ? '1' : '2';
    }

    public function getSefinBaseUrl(): string
    {
        return $this->ambiente === NfseEmissaoModel::AMBIENTE_PRODUCAO
            ? self::SEFIN_URL_PRODUCAO
            : self::SEFIN_URL_HOMOLOGACAO;
    }

    public function getAdnParamBaseUrl(): string
    {
        return $this->ambiente === NfseEmissaoModel::AMBIENTE_PRODUCAO
            ? self::ADN_PARAM_URL_PRODUCAO
            : self::ADN_PARAM_URL_HOMOLOGACAO;
    }

    public function getNormalizedSerie(): string
    {
        $digits = preg_replace('/\D+/', '', $this->serie) ?? '';
        if ($digits === '' || strlen($digits) > 5) {
            throw new NfseConfigException('NFSE_SERIE deve conter de 1 a 5 dígitos numéricos.', ['NFSE_SERIE']);
        }

        return str_pad($digits, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Validates all required emitter configuration before building/signing a DPS.
     */
    public function validateForEmission(bool $requireCertFiles = true): void
    {
        $missing = [];

        if ($this->cnpj === '' || strlen($this->cnpj) !== 14 || preg_match('/^0+$/', $this->cnpj) === 1) {
            $missing[] = 'NFSE_CNPJ';
        }
        if ($this->serie === '' || strlen($this->serie) > 5) {
            $missing[] = 'NFSE_SERIE';
        }
        if (! in_array($this->opSimpNac, ['1', '2', '3'], true)) {
            $missing[] = 'NFSE_OP_SIMP_NAC';
        }
        if (! in_array($this->regEspTrib, ['0', '1', '2', '3', '4', '5', '6'], true)) {
            $missing[] = 'NFSE_REG_ESP_TRIB';
        }
        if (! in_array($this->schemaVersion, ['1.00', '1.01', '1.02'], true)) {
            $missing[] = 'NFSE_SCHEMA_VERSION';
        }

        if ($requireCertFiles) {
            $certMissing = $this->findMissingCertificateVars();
            $missing     = array_merge($missing, $certMissing);
        }

        if ($missing !== []) {
            throw new NfseConfigException(
                'Configuração NFS-e incompleta ou inválida. Verifique as variáveis de ambiente: ' . implode(', ', $missing),
                $missing
            );
        }
    }

    /**
     * Validates mTLS certificate & private key paths exist and are readable.
     */
    public function validateForCertificate(): void
    {
        $missing = $this->findMissingCertificateVars();
        if ($missing !== []) {
            throw new NfseConfigException(
                'Certificado digital ICP-Brasil (PEM) não configurado ou inacessível: ' . implode(', ', $missing),
                $missing
            );
        }
    }

    /**
     * Safe status summary (never exposes key/cert contents or full sensitive paths).
     *
     * @return array<string, mixed>
     */
    public function toSafeSummary(): array
    {
        return [
            'ambiente'            => $this->ambiente,
            'municipio_ibge'      => self::MUNICIPIO_IBGE,
            'serie'               => $this->serie !== '' ? str_pad($this->serie, 5, '0', STR_PAD_LEFT) : '',
            'schema_version'      => $this->schemaVersion,
            'cnpj_configured'     => $this->cnpj !== '' && strlen($this->cnpj) === 14 && preg_match('/^0+$/', $this->cnpj) !== 1,
            'im_configured'       => $this->im !== '',
            'cert_configured'     => $this->certPemPath !== '' && is_readable($this->certPemPath),
            'key_configured'      => $this->keyPemPath !== '' && is_readable($this->keyPemPath),
            'sefin_base_url'      => $this->getSefinBaseUrl(),
            'adn_param_base_url'  => $this->getAdnParamBaseUrl(),
        ];
    }

    /**
     * @return list<string>
     */
    private function findMissingCertificateVars(): array
    {
        $missing = [];
        if ($this->certPemPath === '' || ! is_file($this->certPemPath) || ! is_readable($this->certPemPath)) {
            $missing[] = 'NFSE_CERT_PEM_PATH';
        }
        if ($this->keyPemPath === '' || ! is_file($this->keyPemPath) || ! is_readable($this->keyPemPath)) {
            $missing[] = 'NFSE_KEY_PEM_PATH';
        }

        return $missing;
    }

    private static function readEnv(string $key, string $default = ''): string
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($val === false || $val === null) {
            return $default;
        }

        return (string) $val;
    }
}
