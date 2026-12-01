<?php
namespace Metaregistrar\EPP;

/**
 * DENIC RRI domain:deleteAuthInfo1.
 */
class denicEppDeleteAuthInfo1Request extends eppRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    /**
     * @param eppDomain $domain
     * @param bool      $namespacesinroot
     */
    public function __construct(eppDomain $domain, $namespacesinroot = true)
    {
        parent::__construct();
        $this->setNamespacesinroot($namespacesinroot);
        $this->setDomain($domain);
        $this->addSessionId();
    }

    /**
     * @param eppDomain $domain
     */
    public function setDomain(eppDomain $domain): void
    {
        $name = strtolower(trim($domain->getDomainname()));
        if ($name === '') {
            throw new eppException('denicEppDeleteAuthInfo1Request domain object does not contain a valid domain name');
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

        $cmd = $this->createElement('domain:deleteAuthInfo1');
        $cmd->appendChild($this->createElement('domain:handle', $handle));
        $cmd->appendChild($this->createElement('domain:ace', $ace));
        $this->getCommand()->appendChild($cmd);
    }
}
