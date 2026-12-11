<?php

namespace App\Libraries\Nfse;

use DOMDocument;
use DOMElement;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;

class XmlSigner
{
    /**
     * Signs <infDPS> (or <infPedReg>) with XMLDSig enveloped + EXC_C14N + RSA-SHA256.
     * Never reformats the XML after signing (preserveWhiteSpace = false, formatOutput = false).
     *
     * @param string $xml          Unsigned XML string
     * @param string $certPemOrPath Path to certificate PEM file or raw PEM string
     * @param string $keyPemOrPath  Path to private key PEM file or raw PEM string
     * @param string $targetTag     Element local name to sign ('infDPS' or 'infPedReg')
     */
    public function sign(
        string $xml,
        string $certPemOrPath,
        string $keyPemOrPath,
        string $targetTag = 'infDPS'
    ): string {
        $certPem = $this->resolvePem($certPemOrPath, 'certificado PEM');
        $keyPem  = $this->resolvePem($keyPemOrPath, 'chave privada PEM');

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput       = false;

        if (! $doc->loadXML($xml)) {
            throw new NfseException('XML inválido fornecido para assinatura digital.');
        }

        $root = $doc->documentElement;
        if (! $root instanceof DOMElement) {
            throw new NfseException('Elemento raiz ausente no XML.');
        }

        $nodes = $doc->getElementsByTagName($targetTag);
        $targetNode = $nodes->item(0);
        if (! $targetNode instanceof DOMElement) {
            throw new NfseException("Tag <{$targetTag}> não encontrada no XML para assinatura.");
        }

        $idAttr = $targetNode->getAttribute('Id');
        if ($idAttr === '') {
            throw new NfseException("Atributo Id ausente em <{$targetTag}>.");
        }

        // Empty prefix avoids redundant "ds:" prefix as required by Sefin Nacional
        $dsig = new XMLSecurityDSig('', ['stripWhitespace' => true]);
        $dsig->setCanonicalMethod(XMLSecurityDSig::EXC_C14N);
        $dsig->addReference(
            $targetNode,
            XMLSecurityDSig::SHA256,
            [XMLSecurityDSig::ENVELOPED, XMLSecurityDSig::EXC_C14N],
            ['id_name' => 'Id', 'overwrite' => false]
        );

        $key = new XMLSecurityKey(XMLSecurityKey::RSA_SHA256, ['type' => 'private']);
        $key->loadKey($keyPem, false);

        $dsig->sign($key, $root);
        $dsig->add509Cert($certPem, true, false, ['subjectName' => false]);

        $signedXml = $doc->saveXML();
        if ($signedXml === false) {
            throw new NfseException('Falha ao serializar XML assinado.');
        }

        return $signedXml;
    }

    /**
     * Verifies both the reference digest (SHA-256 + EXC_C14N + Enveloped) and RSA-SHA256 signature.
     */
    public function verify(string $signedXml, ?string $certPemOrPath = null): bool
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput       = false;

        if (! $doc->loadXML($signedXml)) {
            return false;
        }

        $dsig = new XMLSecurityDSig('', ['stripWhitespace' => true]);
        $dsig->idKeys = ['Id'];
        $sigNode = $dsig->locateSignature($doc);
        if (! $sigNode) {
            return false;
        }

        try {
            $dsig->canonicalizeSignedInfo();

            if (! $dsig->validateReference()) {
                return false;
            }

            $key = $dsig->locateKey();
            if (! $key) {
                return false;
            }

            if ($certPemOrPath !== null && trim($certPemOrPath) !== '') {
                $certPem = $this->resolvePem($certPemOrPath, 'certificado PEM');
                $key->loadKey($certPem, false, true);
            } else {
                $x509Nodes = $doc->getElementsByTagNameNS(XMLSecurityDSig::XMLDSIGNS, 'X509Certificate');
                $x509Node  = $x509Nodes->item(0);
                if (! $x509Node || trim($x509Node->textContent) === '') {
                    return false;
                }
                $certB64 = preg_replace('/\s+/', '', $x509Node->textContent) ?? '';
                $certPem = "-----BEGIN CERTIFICATE-----\n"
                    . chunk_split($certB64, 64, "\n")
                    . "-----END CERTIFICATE-----\n";
                $key->loadKey($certPem, false, true);
            }

            return $dsig->verify($key) === 1;
        } catch (\Throwable) {
            return false;
        }
    }

    private function resolvePem(string $pemOrPath, string $label): string
    {
        $trimmed = trim($pemOrPath);
        if ($trimmed === '') {
            throw new NfseConfigException("Arquivo ou conteúdo de {$label} não informado.");
        }

        if (str_contains($trimmed, '-----BEGIN ')) {
            return $trimmed;
        }

        if (! is_file($trimmed) || ! is_readable($trimmed)) {
            throw new NfseConfigException("Não foi possível ler o arquivo de {$label}: {$trimmed}");
        }

        $content = file_get_contents($trimmed);
        if ($content === false || trim($content) === '') {
            throw new NfseConfigException("Arquivo de {$label} está vazio ou ilegível.");
        }

        return $content;
    }
}
