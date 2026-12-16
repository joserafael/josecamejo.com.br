<?php

namespace App\Libraries\Nfse;

use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMElement;

class DpsBuilder
{
    public const XMLNS            = NfseConfig::XMLNS_NFSE;
    public const TIMEZONE_BRASIL  = 'America/Sao_Paulo';
    public const TIPO_INSCRICAO_CNPJ = 2;

    /**
     * Builds the 45-char DPS identifier:
     * "DPS" (3) + IBGE (7) + tipoInscricao (1: "2" for CNPJ) + CNPJ (14) + serie (5) + numeroDps (15) = 45 chars.
     */
    public static function buildDpsId(
        string $ibge,
        string $cnpj,
        string $serie,
        int|string $numeroDps,
        int $tipoInscricao = self::TIPO_INSCRICAO_CNPJ
    ): string {
        $ibgeDigits   = preg_replace('/\D+/', '', $ibge) ?? '';
        $cnpjDigits   = preg_replace('/\D+/', '', $cnpj) ?? '';
        $serieDigits  = preg_replace('/\D+/', '', $serie) ?? '';
        $numeroDigits = preg_replace('/\D+/', '', (string) $numeroDps) ?? '';

        if (strlen($ibgeDigits) !== 7) {
            throw new NfseException('Código IBGE do município emissor deve conter exatamente 7 dígitos.');
        }
        if (strlen($cnpjDigits) !== 14) {
            throw new NfseException('CNPJ do prestador deve conter exatamente 14 dígitos.');
        }
        if ($serieDigits === '' || strlen($serieDigits) > 5) {
            throw new NfseException('Série da DPS deve conter entre 1 e 5 dígitos numéricos.');
        }
        if ($numeroDigits === '' || strlen($numeroDigits) > 15 || (int) $numeroDigits <= 0) {
            throw new NfseException('Número da DPS deve ser um inteiro positivo de até 15 dígitos.');
        }

        $dpsId = 'DPS'
            . $ibgeDigits
            . (string) $tipoInscricao
            . $cnpjDigits
            . str_pad($serieDigits, 5, '0', STR_PAD_LEFT)
            . str_pad($numeroDigits, 15, '0', STR_PAD_LEFT);

        if (strlen($dpsId) !== 45) {
            throw new NfseException('Falha ao compor Id da DPS com exatamente 45 caracteres.');
        }

        return $dpsId;
    }

    /**
     * Builds the unsigned <DPS> XML document with preserveWhiteSpace=false and formatOutput=false.
     *
     * @param array<string, mixed> $data
     *
     * @return array{dps_id: string, xml: string, dh_emi: string, d_compet: string}
     */
    public function build(array $data, NfseConfig $config): array
    {
        $tz = new DateTimeZone(self::TIMEZONE_BRASIL);

        $dhEmiInput = isset($data['dh_emi']) && is_string($data['dh_emi']) && trim($data['dh_emi']) !== ''
            ? new DateTimeImmutable($data['dh_emi'], $tz)
            : new DateTimeImmutable('now', $tz);
        $dhEmi = $dhEmiInput->setTimezone($tz)->format('Y-m-d\TH:i:sP');

        $dCompet = isset($data['d_compet']) && is_string($data['d_compet']) && trim($data['d_compet']) !== ''
            ? trim($data['d_compet'])
            : $dhEmiInput->setTimezone($tz)->format('Y-m-d');

        $serie      = (string) ($data['serie'] ?? $config->getNormalizedSerie());
        $numeroDps  = (int) ($data['numero_dps'] ?? 0);
        $cLocEmi    = NfseConfig::MUNICIPIO_IBGE;
        $cLocPrest  = preg_replace('/\D+/', '', (string) ($data['c_loc_prestacao'] ?? $cLocEmi)) ?: $cLocEmi;
        $dpsId      = isset($data['dps_id']) && is_string($data['dps_id']) && strlen($data['dps_id']) === 45
            ? $data['dps_id']
            : self::buildDpsId($cLocEmi, $config->cnpj, $serie, $numeroDps);

        $tomadorDoc  = preg_replace('/\D+/', '', (string) ($data['tomador_documento'] ?? '')) ?? '';
        $tomadorNome = trim((string) ($data['tomador_nome'] ?? ''));
        $tomadorMail = trim((string) ($data['tomador_email'] ?? ''));

        if (! in_array(strlen($tomadorDoc), [11, 14], true)) {
            throw new NfseException('Documento do tomador deve ser um CPF (11 dígitos) ou CNPJ (14 dígitos).');
        }
        if ($tomadorNome === '') {
            throw new NfseException('Nome/Razão Social do tomador é obrigatório.');
        }

        $cTribNac = preg_replace('/\D+/', '', (string) ($data['servico_codigo_trib_nac'] ?? '')) ?? '';
        if (strlen($cTribNac) !== 6) {
            throw new NfseException('Código de tributação nacional (cTribNac) deve conter 6 dígitos numéricos (ex: 010701).');
        }

        $xDescServ = trim((string) ($data['servico_descricao'] ?? ''));
        if ($xDescServ === '') {
            throw new NfseException('Descrição do serviço é obrigatória.');
        }

        $valorServico = (float) ($data['valor_servico'] ?? 0);
        if ($valorServico <= 0) {
            throw new NfseException('Valor do serviço deve ser maior que zero.');
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput       = false;

        $dps = $doc->createElementNS(self::XMLNS, 'DPS');
        $dps->setAttribute('versao', $config->schemaVersion);
        $doc->appendChild($dps);

        $infDps = $doc->createElementNS(self::XMLNS, 'infDPS');
        $infDps->setAttribute('Id', $dpsId);
        $dps->appendChild($infDps);

        // Identification block (strict XSD order)
        $this->appendText($doc, $infDps, 'tpAmb', $config->getTpAmb());
        $this->appendText($doc, $infDps, 'dhEmi', $dhEmi);
        $this->appendText($doc, $infDps, 'verAplic', $config->verAplic);
        $this->appendText($doc, $infDps, 'serie', ltrim($serie, '0') ?: '1');
        $this->appendText($doc, $infDps, 'nDPS', (string) $numeroDps);
        $this->appendText($doc, $infDps, 'dCompet', $dCompet);
        $this->appendText($doc, $infDps, 'tpEmit', '1'); // 1 = Prestador
        $this->appendText($doc, $infDps, 'cLocEmi', $cLocEmi);

        // <prest>
        $prest = $doc->createElementNS(self::XMLNS, 'prest');
        $infDps->appendChild($prest);
        $this->appendText($doc, $prest, 'CNPJ', $config->cnpj);
        if ($config->im !== '') {
            $this->appendText($doc, $prest, 'IM', $config->im);
        }
        $regTrib = $doc->createElementNS(self::XMLNS, 'regTrib');
        $prest->appendChild($regTrib);
        $this->appendText($doc, $regTrib, 'opSimpNac', $config->opSimpNac);
        $this->appendText($doc, $regTrib, 'regEspTrib', $config->regEspTrib);

        // <toma>
        $toma = $doc->createElementNS(self::XMLNS, 'toma');
        $infDps->appendChild($toma);
        $this->appendText($doc, $toma, strlen($tomadorDoc) === 11 ? 'CPF' : 'CNPJ', $tomadorDoc);
        $this->appendText($doc, $toma, 'xNome', $tomadorNome);
        if ($tomadorMail !== '') {
            $this->appendText($doc, $toma, 'email', $tomadorMail);
        }

        // <serv>
        $serv = $doc->createElementNS(self::XMLNS, 'serv');
        $infDps->appendChild($serv);

        $locPrest = $doc->createElementNS(self::XMLNS, 'locPrest');
        $serv->appendChild($locPrest);
        $this->appendText($doc, $locPrest, 'cLocPrestacao', $cLocPrest);

        $cServ = $doc->createElementNS(self::XMLNS, 'cServ');
        $serv->appendChild($cServ);
        $this->appendText($doc, $cServ, 'cTribNac', $cTribNac);
        if (! empty($data['servico_codigo_trib_mun'])) {
            $this->appendText($doc, $cServ, 'cTribMun', trim((string) $data['servico_codigo_trib_mun']));
        }
        $this->appendText($doc, $cServ, 'xDescServ', $xDescServ);
        if (! empty($data['servico_codigo_nbs'])) {
            $this->appendText($doc, $cServ, 'cNBS', trim((string) $data['servico_codigo_nbs']));
        }

        // <valores>
        $valores = $doc->createElementNS(self::XMLNS, 'valores');
        $infDps->appendChild($valores);

        $vServPrest = $doc->createElementNS(self::XMLNS, 'vServPrest');
        $valores->appendChild($vServPrest);
        $this->appendText($doc, $vServPrest, 'vServ', number_format($valorServico, 2, '.', ''));

        $trib = $doc->createElementNS(self::XMLNS, 'trib');
        $valores->appendChild($trib);

        $tribMun = $doc->createElementNS(self::XMLNS, 'tribMun');
        $trib->appendChild($tribMun);
        $this->appendText($doc, $tribMun, 'tribISSQN', (string) ($data['trib_issqn'] ?? '1'));
        $this->appendText($doc, $tribMun, 'tpRetISSQN', (string) ($data['tp_ret_issqn'] ?? '1'));
        if (isset($data['aliquota_issqn']) && $data['aliquota_issqn'] !== '' && $data['aliquota_issqn'] !== null) {
            $this->appendText($doc, $tribMun, 'pAliq', number_format((float) $data['aliquota_issqn'], 2, '.', ''));
        }

        $totTrib = $doc->createElementNS(self::XMLNS, 'totTrib');
        $trib->appendChild($totTrib);
        if (isset($data['p_tot_trib_sn']) && $data['p_tot_trib_sn'] !== '' && $data['p_tot_trib_sn'] !== null) {
            $this->appendText($doc, $totTrib, 'pTotTribSN', number_format((float) $data['p_tot_trib_sn'], 2, '.', ''));
        } else {
            $this->appendText($doc, $totTrib, 'indTotTrib', '0');
        }

        // Optional IBS/CBS group for schema v1.02 (Reforma Tributária - NT 009)
        if ($config->schemaVersion === '1.02' && ! empty($data['ibscbs']) && is_array($data['ibscbs'])) {
            $ibscbs = $doc->createElementNS(self::XMLNS, 'IBSCBS');
            $infDps->appendChild($ibscbs);
            if (! empty($data['ibscbs']['finNFSe'])) {
                $this->appendText($doc, $ibscbs, 'finNFSe', (string) $data['ibscbs']['finNFSe']);
            }
            if (! empty($data['ibscbs']['indFinal'])) {
                $this->appendText($doc, $ibscbs, 'indFinal', (string) $data['ibscbs']['indFinal']);
            }
            if (! empty($data['ibscbs']['cIndOp'])) {
                $this->appendText($doc, $ibscbs, 'cIndOp', (string) $data['ibscbs']['cIndOp']);
            }
        }

        $xml = $doc->saveXML();
        if ($xml === false) {
            throw new NfseException('Falha ao serializar XML da DPS.');
        }

        return [
            'dps_id'   => $dpsId,
            'xml'      => $xml,
            'dh_emi'   => $dhEmi,
            'd_compet' => $dCompet,
        ];
    }

    /**
     * Builds unsigned <pedRegEvento> XML for cancellation event e101101.
     *
     * @return array{evento_id: string, xml: string}
     */
    public function buildCancelamentoEvento(
        string $chaveAcesso,
        int $cMotivo,
        string $xMotivo,
        NfseConfig $config,
        int $nPedRegEvento = 1
    ): array {
        $chaveDigits = preg_replace('/[^0-9A-Za-z]/', '', trim($chaveAcesso)) ?? '';
        if ($chaveDigits === '') {
            throw new NfseException('Chave de acesso da NFS-e é obrigatória para cancelamento.');
        }

        $xMotivo = trim($xMotivo);
        if (mb_strlen($xMotivo) < 15 || mb_strlen($xMotivo) > 255) {
            throw new NfseException('Justificativa do cancelamento (xMotivo) deve conter entre 15 e 255 caracteres.');
        }

        $tz       = new DateTimeZone(self::TIMEZONE_BRASIL);
        $dhEvento = (new DateTimeImmutable('now', $tz))->format('Y-m-d\TH:i:sP');
        $seq      = str_pad((string) $nPedRegEvento, 3, '0', STR_PAD_LEFT);
        $eventoId = 'PRE' . $chaveDigits . '101101' . $seq;

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput       = false;

        $root = $doc->createElementNS(self::XMLNS, 'pedRegEvento');
        $root->setAttribute('versao', '1.00');
        $doc->appendChild($root);

        $infPedReg = $doc->createElementNS(self::XMLNS, 'infPedReg');
        $infPedReg->setAttribute('Id', $eventoId);
        $root->appendChild($infPedReg);

        $this->appendText($doc, $infPedReg, 'tpAmb', $config->getTpAmb());
        $this->appendText($doc, $infPedReg, 'verAplic', $config->verAplic);
        $this->appendText($doc, $infPedReg, 'dhEvento', $dhEvento);
        $this->appendText($doc, $infPedReg, 'CNPJAutor', $config->cnpj);
        $this->appendText($doc, $infPedReg, 'chNFSe', $chaveDigits);
        $this->appendText($doc, $infPedReg, 'nPedRegEvento', (string) $nPedRegEvento);

        $e101101 = $doc->createElementNS(self::XMLNS, 'e101101');
        $infPedReg->appendChild($e101101);
        $this->appendText($doc, $e101101, 'xDesc', 'Cancelamento de NFS-e');
        $this->appendText($doc, $e101101, 'cMotivo', (string) $cMotivo);
        $this->appendText($doc, $e101101, 'xMotivo', $xMotivo);

        $xml = $doc->saveXML();
        if ($xml === false) {
            throw new NfseException('Falha ao serializar XML do evento de cancelamento.');
        }

        return [
            'evento_id' => $eventoId,
            'xml'       => $xml,
        ];
    }

    private function appendText(DOMDocument $doc, DOMElement $parent, string $name, string $value): DOMElement
    {
        $el = $doc->createElementNS(self::XMLNS, $name);
        $el->appendChild($doc->createTextNode($value));
        $parent->appendChild($el);

        return $el;
    }
}
