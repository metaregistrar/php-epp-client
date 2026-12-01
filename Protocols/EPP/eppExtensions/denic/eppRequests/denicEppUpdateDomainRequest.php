<?php
namespace Metaregistrar\EPP;

/**
 * DENIC RRI domain:chholder.
 * Holder + current nameservers (dnsentry) — DENIC rejects chholder without NS in practice.
 */
class denicEppUpdateDomainRequest extends eppUpdateDomainRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    public const DNSENTRY_NS = 'http://registry.denic.de/dnsentry/5.0';

    public const XSI_NS = 'http://www.w3.org/2001/XMLSchema-instance';

    /**
     * @param string         $domainname
     * @param eppDomain|null $addInfo
     * @param eppDomain|null $removeInfo
     * @param eppDomain|null $updateInfo
     * @throws eppException
     */
    public function updateDomain($domainname, $addInfo, $removeInfo, $updateInfo)
    {
        if (!$updateInfo instanceof eppDomain) {
            throw new eppException('updateinfo must be eppDomain on denicEppUpdateDomainRequest');
        }

        // Drop IETF <update><domain:update/></update> from eppDomainRequest.
        $command = $this->getCommand();
        while ($command->firstChild) {
            $command->removeChild($command->firstChild);
        }

        $name = strtolower(trim($domainname));

        $holderId = $updateInfo->getContact(eppContactHandle::CONTACT_TYPE_ADMIN)?->getContactHandle()
            ?? $updateInfo->getRegistrant();

        $epp = $this->getEpp();
        $epp->setAttribute('xmlns:domain', self::DOMAIN_NS);
        $epp->setAttribute('xmlns:dnsentry', self::DNSENTRY_NS);
        $epp->setAttribute('xmlns:xsi', self::XSI_NS);

        $chholder = $this->createElement('domain:chholder');
        $chholder->appendChild($this->createElement('domain:handle', $name));
        $chholder->appendChild($this->createElement('domain:ace', $name));

        $contact = $this->createElement('domain:contact', $holderId);
        $contact->setAttribute('role', 'holder');
        $chholder->appendChild($contact);

        $owner = $this->withTrailingDot($name);
        foreach ($updateInfo->getHosts() ?? [] as $host) {
            /* @var eppHost $host */
            $chholder->appendChild($this->buildNsDnsentry($host, $owner));
        }

        for ($i = 0; $i < $updateInfo->getSecdnsLength(); $i++) {
            $secdns = $updateInfo->getSecdns($i);
            /* @var eppSecdns $secdns */
            if (!$secdns || !$secdns->getPubkey()) {
                continue;
            }
            $chholder->appendChild($this->buildDnskeyDnsentry($secdns, $owner));
        }

        $command->appendChild($chholder);
    }

    /**
     * @param eppSecdns $secdns
     * @param string    $owner FQDN with trailing dot
     * @return \DOMElement
     */
    private function buildDnskeyDnsentry(eppSecdns $secdns, string $owner): \DOMElement
    {
        $entry = $this->createElement('dnsentry:dnsentry');
        $entry->setAttribute('xsi:type', 'dnsentry:DNSKEY');
        $entry->appendChild($this->createElement('dnsentry:owner', $owner));

        $rdata = $this->createElement('dnsentry:rdata');
        $rdata->appendChild($this->createElement('dnsentry:flags', $secdns->getFlags()));
        $rdata->appendChild($this->createElement('dnsentry:protocol', $secdns->getProtocol() ?: '3'));
        $rdata->appendChild($this->createElement('dnsentry:algorithm', $secdns->getAlgorithm()));
        $rdata->appendChild($this->createElement('dnsentry:publicKey', $secdns->getPubkey()));
        $entry->appendChild($rdata);

        return $entry;
    }
}
