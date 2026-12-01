<?php
namespace Metaregistrar\EPP;

class denicEppCheckDomainRequest extends eppCheckDomainRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    /**
     * @param eppDomain|string|array $checkrequest
     * @param bool                   $namespacesinroot
     */
    public function __construct($checkrequest, $namespacesinroot = true)
    {
        eppRequest::__construct();
        $this->setNamespacesinroot($namespacesinroot);

        if ($checkrequest instanceof eppDomain) {
            $this->setDomainNames([$checkrequest]);
        } elseif (is_array($checkrequest)) {
            $this->setDomainNames($checkrequest);
        } elseif (is_string($checkrequest)) {
            $this->setDomainNames([$checkrequest]);
        }
    }

    /**
     * DENIC RRI accepts exactly one domain per check request.
     *
     * @param array $domains
     */
    public function setDomainNames($domains)
    {
        if (!$domains) {
            return;
        }

        // Only the first domain is sent; check more domains with separate requests.
        if ($this->getCommand()->hasChildNodes()) {
            return;
        }

        $domain = $domains[0];
        $name = $domain instanceof eppDomain ? $domain->getDomainname() : (string) $domain;
        $name = strtolower(trim($name));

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

        $check = $this->createElement('domain:check');
        $check->appendChild($this->createElement('domain:handle', $handle));
        $check->appendChild($this->createElement('domain:ace', $ace));
        $this->getCommand()->appendChild($check);
    }
}

