<?php
namespace Metaregistrar\EPP;

class denicEppInfoDomainRequest extends eppInfoDomainRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    /**
     * @param eppDomain $infodomain
     * @param string|null $hosts Ignored for DENIC RRI (always recursive=false)
     * @param bool $namespacesinroot
     * @param bool $usecdata
     */
    public function __construct($infodomain, $hosts = null, $namespacesinroot = true, $usecdata = true)
    {
        eppRequest::__construct();
        $this->setNamespacesinroot($namespacesinroot);
        $this->setUseCdata($usecdata);

        if ($infodomain instanceof eppDomain) {
            $this->setDomain($infodomain, $hosts);
        } else {
            throw new eppException('parameter of denicEppInfoDomainRequest needs to be eppDomain object');
        }
    }

    /**
     * DENIC domain info must not include ctid (legacy RRI cltrid(undef)).
     */
    public function addSessionId()
    {
    }

    /**
     * @param eppDomain $domain
     * @param string|null $hosts Unused; RRI info uses recursive="false"
     */
    public function setDomain(eppDomain $domain, $hosts = null)
    {
        $name = strtolower(trim($domain->getDomainname()));
        if ($name === '') {
            throw new eppException('Domain object does not contain a valid domain name');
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

        $info = $this->createElement('domain:info');
        $info->setAttribute('recursive', 'false');
        $info->appendChild($this->createElement('domain:handle', $handle));
        $info->appendChild($this->createElement('domain:ace', $ace));
        $this->getCommand()->appendChild($info);
    }
}
