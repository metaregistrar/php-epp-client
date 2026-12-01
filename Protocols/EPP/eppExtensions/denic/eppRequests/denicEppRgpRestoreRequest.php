<?php
namespace Metaregistrar\EPP;

class denicEppRgpRestoreRequest extends eppRgpRestoreRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    /**
     * @param eppDomain $objectname
     * @param bool      $namespacesinroot
     */
    public function __construct($objectname, $namespacesinroot = true)
    {
        eppRequest::__construct();
        $this->setNamespacesinroot($namespacesinroot);

        if ($objectname instanceof eppDomain) {
            $this->setDomain($objectname);
        } else {
            throw new eppException('parameter of denicEppRgpRestoreRequest must be eppDomain object');
        }

        $this->addSessionId();
    }

    /**
     * @param eppDomain $domain
     */
    public function setDomain(eppDomain $domain)
    {
        $name = strtolower(trim($domain->getDomainname()));
        if ($name === '') {
            throw new eppException('eppRgpRestoreRequest domain object does not contain a valid domain name');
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

        $restore = $this->createElement('domain:restore');
        $restore->appendChild($this->createElement('domain:handle', $handle));
        $restore->appendChild($this->createElement('domain:ace', $ace));
        $this->getCommand()->appendChild($restore);
    }
}
