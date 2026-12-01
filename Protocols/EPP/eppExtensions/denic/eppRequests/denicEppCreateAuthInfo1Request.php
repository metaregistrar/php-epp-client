<?php
namespace Metaregistrar\EPP;

/**
 * DENIC RRI domain:createAuthInfo1 (AUTHINFO1 with registrar-supplied hash).
 */
class denicEppCreateAuthInfo1Request extends eppRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    /**
     * @param eppDomain   $domain
     * @param string      $hash   SHA-256 hex of plaintext auth code
     * @param string|null $expire Optional expire date YYYYMMDD
     * @param bool        $namespacesinroot
     */
    public function __construct(eppDomain $domain, string $hash, ?string $expire = null, $namespacesinroot = true)
    {
        parent::__construct();
        $this->setNamespacesinroot($namespacesinroot);
        $this->setDomain($domain, $hash, $expire);
        $this->addSessionId();
    }

    /**
     * @param eppDomain   $domain
     * @param string      $hash
     * @param string|null $expire
     */
    public function setDomain(eppDomain $domain, string $hash, ?string $expire = null): void
    {
        $name = strtolower(trim($domain->getDomainname()));
        if ($name === '') {
            throw new eppException('denicEppCreateAuthInfo1Request domain object does not contain a valid domain name');
        }

        $ace = idn_to_ascii($name, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        if ($ace === false) {
            $ace = $name;
        }
        $ace = strtolower($ace);

        $handle = idn_to_utf8($ace, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        if ($handle === false) {
            $handle = $name;
        }

        $this->getEpp()->setAttribute('xmlns:domain', self::DOMAIN_NS);

        $cmd = $this->createElement('domain:createAuthInfo1');
        $cmd->setAttribute('hash', $hash);
        if ($expire !== null && $expire !== '') {
            $cmd->setAttribute('expire', $expire);
        }
        $cmd->appendChild($this->createElement('domain:handle', $handle));
        $cmd->appendChild($this->createElement('domain:ace', $ace));
        $this->getCommand()->appendChild($cmd);
    }
}
