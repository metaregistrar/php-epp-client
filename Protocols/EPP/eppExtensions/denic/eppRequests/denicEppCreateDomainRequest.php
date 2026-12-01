<?php
namespace Metaregistrar\EPP;

class denicEppCreateDomainRequest extends eppCreateDomainRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    public const DNSENTRY_NS = 'http://registry.denic.de/dnsentry/5.0';

    public const XSI_NS = 'http://www.w3.org/2001/XMLSchema-instance';

    /** @var string|null */
    private $domainName;

    /**
     * @param eppDomain|null $createinfo
     * @param bool           $forcehostattr
     * @param bool           $namespacesinroot
     * @param bool           $usecdata
     */
    public function __construct($createinfo, $forcehostattr = false, $namespacesinroot = true, $usecdata = true)
    {
        eppRequest::__construct();
        $this->setNamespacesinroot($namespacesinroot);
        $this->setUseCdata($usecdata);
        $this->setForcehostattr($forcehostattr);

        if ($createinfo instanceof eppDomain) {
            $this->setDomain($createinfo);
        } elseif ($createinfo !== null) {
            throw new eppException('createinfo must be of type eppDomain on denicEppCreateDomainRequest');
        }

        $this->addSessionId();
    }

    /**
     * @param eppDomain $domain
     * @throws eppException
     */
    public function setDomain(eppDomain $domain)
    {
        $name = strtolower(trim($domain->getDomainname()));
        if ($name === '') {
            throw new eppException('No valid domain name in create domain request');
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

        $this->domainName = $handle;

        $epp = $this->getEpp();
        $epp->setAttribute('xmlns:domain', self::DOMAIN_NS);
        $epp->setAttribute('xmlns:dnsentry', self::DNSENTRY_NS);
        $epp->setAttribute('xmlns:xsi', self::XSI_NS);

        $create = $this->createElement('domain:create');
        $create->appendChild($this->createElement('domain:handle', $handle));
        $create->appendChild($this->createElement('domain:ace', $ace));

        // DENIC has no admin role here: the admin contact is sent as the domain holder.
        $admin = $domain->getContact(eppContactHandle::CONTACT_TYPE_ADMIN);
        if ($admin) {
            $contact = $this->createElement('domain:contact', $admin->getContactHandle());
            $contact->setAttribute('role', 'holder');
            $create->appendChild($contact);
        }

        $owner = $this->withTrailingDot($ace);
        foreach ($domain->getHosts() as $host) {
            /* @var eppHost $host */
            $create->appendChild($this->buildNsDnsentry($host, $owner));
        }

        $this->getCommand()->appendChild($create);
    }

    public function getDomainName(): ?string
    {
        return $this->domainName;
    }
}
