<?php
namespace Metaregistrar\EPP;

/**
 * @usage eppRequest
 */
trait denicEppExtension {

    public const CONTACT_NS = 'http://registry.denic.de/contact/5.0';

    public const VERIFICATION_NS = 'http://registry.denic.de/verification/5.0';

    public const XSI_NS = 'http://www.w3.org/2001/XMLSchema-instance';

    public const TYPE_PERSON = 'PERSON';

    /** @var list<string> */
    private const VERIFICATION_REQUIRED_KEYS = [
        'claims',
        'result',
        'reference',
        'timestamp',
        'evidence',
        'method',
        'trust_framework',
    ];

    /**
     * Get the epp element of the epp structure
     * @return \DomElement
     */
    public function getEpp() {
        $this->standalone = true;
        if (!$this->epp) {
            $this->epp = $this->createElement('registry-request');
            $this->epp->setAttribute('xmlns', 'http://registry.denic.de/global/5.0');
            $this->appendChild($this->epp);
        }
        return $this->epp;
    }

    protected function getCommand()
    {
        if (!$this->command) {
            $this->command = $this->getEpp();
        }
        return $this->command;
    }

    public function addSessionId()
    {
        $remove = $this->getElementsByTagName('ctid');
        foreach ($remove as $child) {
            $this->getCommand()->removeChild($child);
        }
        if ($this->sessionid) {
            $this->getCommand()->appendChild($this->createElement('ctid', $this->sessionid));
        }
    }

    /**
     * DENIC RRI must not inherit IETF EPP service/extension xmlns from eppConnection::writeRequest.
     */
    public function addNamespaces($namespaces) {}

    /**
     * Shared RRI contact body for create/update (type, postal, email, phone).
     *
     * @param \DOMElement $parent contact:create or contact:update element
     * @param eppContact  $contact
     */
    protected function appendContactBody(\DOMElement $parent, eppContact $contact): void
    {
        $parent->appendChild($this->createElement('contact:type', self::TYPE_PERSON));

        $postal = $contact->getPostalInfo(0);
        if ($postal) {
            $parent->appendChild($this->createElement('contact:name', $postal->getName()));
            $org = $postal->getOrganisationName();
            if ($org) {
                $parent->appendChild($this->createElement('contact:organisation', $org));
            }

            $postalEl = $this->createElement('contact:postal');
            $streetCount = $postal->getStreetCount();
            for ($i = 0; $i < $streetCount; $i++) {
                $street = $postal->getStreet($i);
                if ($street) {
                    $postalEl->appendChild($this->createElement('contact:address', $street));
                }
            }
            if ($postal->getZipcode()) {
                $postalEl->appendChild($this->createElement('contact:postalCode', $postal->getZipcode()));
            }
            if ($postal->getCity()) {
                $postalEl->appendChild($this->createElement('contact:city', $postal->getCity()));
            }
            if ($postal->getCountrycode()) {
                $postalEl->appendChild($this->createElement('contact:countryCode', $postal->getCountrycode()));
            }
            $parent->appendChild($postalEl);
        }

        if ($contact->getEmail()) {
            $parent->appendChild($this->createElement('contact:email', $contact->getEmail()));
        }
        if ($contact->getVoice()) {
            $parent->appendChild($this->createElement('contact:phone', $contact->getVoice()));
        }
    }

    /**
     * Shared dnsentry:NS for domain create/chholder/chprov (nameserver + optional glue addresses).
     *
     * @param eppHost $host
     * @param string  $owner FQDN with trailing dot
     * @return \DOMElement
     */
    protected function buildNsDnsentry(eppHost $host, string $owner): \DOMElement
    {
        $entry = $this->createElement('dnsentry:dnsentry');
        $entry->setAttribute('xsi:type', 'dnsentry:NS');
        $entry->appendChild($this->createElement('dnsentry:owner', $owner));

        $rdata = $this->createElement('dnsentry:rdata');
        $rdata->appendChild(
            $this->createElement('dnsentry:nameserver', $this->withTrailingDot($host->getHostname()))
        );

        foreach ($host->getIpAddresses() ?? [] as $address => $type) {
            if ($address) {
                $rdata->appendChild($this->createElement('dnsentry:address', $address));
            }
        }

        $entry->appendChild($rdata);

        return $entry;
    }

    protected function withTrailingDot(string $name): string
    {
        $name = rtrim(strtolower(trim($name)), '.');

        return $name . '.';
    }

    /**
     * DENIC-29 verificationInformation on contact create/update (parity with Net::DRI RRI).
     * Payload keys match DenicVerificationData::asContactData() / customData['verification'].
     *
     * @param array<string, mixed> $verification
     * @throws eppException
     */
    public function appendVerificationInformation(\DOMElement $parent, array $verification): void
    {
        $this->assertVerificationPayload($verification);

        $epp = $this->getEpp();
        $epp->setAttribute('xmlns:verification', self::VERIFICATION_NS);
        $epp->setAttribute('xmlns:xsi', self::XSI_NS);

        $info = $this->createElement('verification:verificationInformation');
        $info->setAttributeNS(self::XSI_NS, 'xsi:type', 'verification:verificationInformationType');

        $claimsEl = $this->createElement('verification:verifiedClaims');
        foreach ($verification['claims'] as $claim) {
            $claimsEl->appendChild($this->createElement('verification:claim', (string) $claim));
        }
        $info->appendChild($claimsEl);
        $info->appendChild($this->createElement('verification:verificationResult', (string) $verification['result']));
        $info->appendChild($this->createElement('verification:verificationReference', (string) $verification['reference']));
        $info->appendChild($this->createElement('verification:verificationTimestamp', (string) $verification['timestamp']));
        $info->appendChild($this->createElement('verification:verificationEvidence', (string) $verification['evidence']));
        $info->appendChild($this->createElement('verification:verificationMethod', (string) $verification['method']));
        $info->appendChild($this->createElement('verification:trustFramework', (string) $verification['trust_framework']));

        $parent->appendChild($info);
    }

    /**
     * @param array<string, mixed> $verification
     * @throws eppException
     */
    private function assertVerificationPayload(array $verification): void
    {
        foreach (self::VERIFICATION_REQUIRED_KEYS as $key) {
            if (!array_key_exists($key, $verification)) {
                throw new eppException("DENIC verification payload missing key '{$key}'");
            }
        }
        if (!is_array($verification['claims']) || $verification['claims'] === []) {
            throw new eppException('DENIC verification requires a non-empty claims list');
        }
        foreach (['result', 'reference', 'timestamp', 'evidence', 'method', 'trust_framework'] as $key) {
            if (!is_string($verification[$key]) || $verification[$key] === '') {
                throw new eppException("DENIC verification '{$key}' must be a non-empty string");
            }
        }
    }

}
