<?php
namespace Metaregistrar\EPP;

class denicEppInfoDomainResponse extends eppInfoDomainResponse
{
    use denicEppResponse {
        xPath as denicXPath;
    }

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    public const CONTACT_NS = 'http://registry.denic.de/contact/5.0';

    public const DNSENTRY_NS = 'http://registry.denic.de/dnsentry/5.0';

    public const VERIFICATION_NS = 'http://registry.denic.de/verification/5.0';

    private const INFO_DATA = '/epp:registry-response/tr:transaction/tr:data/domain:infoData';

    private const ROLE_MAP = [
        'abuse'   => 'abusecontact',
        'general' => 'generalrequest',
    ];

    public function xPath()
    {
        $xpath = $this->denicXPath();
        $xpath->registerNamespace('domain', self::DOMAIN_NS);
        $xpath->registerNamespace('contact', self::CONTACT_NS);
        $xpath->registerNamespace('dnsentry', self::DNSENTRY_NS);
        $xpath->registerNamespace('verification', self::VERIFICATION_NS);

        return $xpath;
    }

    public function getDomainName()
    {
        $handle = $this->queryPath(self::INFO_DATA . '/domain:handle');
        if ($handle) {
            return $handle;
        }

        return $this->queryPath(self::INFO_DATA . '/domain:ace');
    }

    public function getDomainId()
    {
        return null;
    }

    public function getDomainRoid()
    {
        return null;
    }

    /**
     * @return eppStatus[]|null
     */
    public function getDomainStatuses()
    {
        $status = $this->queryPath(self::INFO_DATA . '/domain:status');
        if ($status === null || $status === '') {
            return null;
        }

        $statuses = [new eppStatus($status)];
        if ($status === 'connect') {
            $statuses[] = new eppStatus(eppStatus::STATUS_OK);
        } elseif ($status === 'failed') {
            $statuses[] = new eppStatus(eppStatus::STATUS_INACTIVE);
        }

        return $statuses;
    }

    public function getDomainRegistrant()
    {
        return $this->holderHandle();
    }

    /**
     * @return eppContactHandle[]|null
     */
    public function getDomainContacts()
    {
        $xpath = $this->xPath();
        $nodes = $xpath->query(self::INFO_DATA . '/domain:contact');
        if (!$nodes || $nodes->length === 0) {
            return null;
        }

        $contacts = [];
        foreach ($nodes as $contactNode) {
            if (!$contactNode instanceof \DOMElement) {
                continue;
            }
            $role = $contactNode->getAttribute('role');
            $handle = $this->contactHandleFromNode($contactNode);
            if ($handle === null || $handle === '') {
                continue;
            }

            if ($role === 'holder') {
                // Create sends the admin contact as holder, so info returns the holder as admin.
                $contacts[] = new eppContactHandle($handle, eppContactHandle::CONTACT_TYPE_ADMIN);
                continue;
            }

            $type = self::ROLE_MAP[$role] ?? $role;
            if (!$type) {
                continue;
            }
            // eppContactHandle constructor rejects DENIC-only roles; set type after create.
            $contact = new eppContactHandle($handle);
            $contact->setContactType($type);
            $contacts[] = $contact;
        }

        return $contacts ?: null;
    }

    public function getDomainHosts()
    {
        return null;
    }

    public function getDomainCreateDate()
    {
        return $this->queryPath(self::INFO_DATA . '/domain:registrationDate');
    }

    public function getDomainUpdateDate()
    {
        return $this->queryPath(self::INFO_DATA . '/domain:changed');
    }

    public function getDomainExpirationDate()
    {
        return $this->queryPath(self::INFO_DATA . '/domain:expire');
    }

    public function getDomainClientId()
    {
        return $this->regAccId();
    }

    public function getDomainCreateClientId()
    {
        return $this->regAccId();
    }

    public function getDomainUpdateClientId()
    {
        return $this->regAccId();
    }

    /**
     * @return eppHost[]|null
     */
    public function getDomainNameservers()
    {
        $xpath = $this->xPath();
        $nodes = $xpath->query(self::INFO_DATA . '/dnsentry:dnsentry');
        if (!$nodes || $nodes->length === 0) {
            return null;
        }

        $ns = [];
        foreach ($nodes as $entry) {
            if (!$entry instanceof \DOMElement) {
                continue;
            }
            if (!$this->isNsDnsentry($entry)) {
                continue;
            }
            $host = $this->parseNsDnsentry($entry);
            if ($host) {
                $ns[] = $host;
            }
        }

        return $ns ?: null;
    }

    public function getDomainAuthInfo()
    {
        return null;
    }

    public function getKeydata()
    {
        $xpath = $this->xPath();
        $nodes = $xpath->query(self::INFO_DATA . '/dnsentry:dnsentry');
        if (!$nodes || $nodes->length === 0) {
            return null;
        }

        $keys = [];
        foreach ($nodes as $entry) {
            if (!$entry instanceof \DOMElement) {
                continue;
            }
            if (!$this->isDnskeyDnsentry($entry)) {
                continue;
            }
            $secdns = $this->parseDnskeyDnsentry($entry);
            if ($secdns) {
                $keys[] = $secdns;
            }
        }

        return $keys ?: null;
    }

    /**
     * Stored verificationInformation (DENIC-29) from domain INFO contacts.
     * Claims are unordered (treat as a set). Keys match Net::DRI parse_verification.
     *
     * @return list<array{
     *   claims: list<string>,
     *   result?: string,
     *   reference?: string,
     *   timestamp?: string,
     *   evidence?: string,
     *   method?: string,
     *   trust_framework?: string,
     *   role: string,
     *   handle: string|null
     * }>
     */
    public function getDomainVerifications(): array
    {
        $xpath = $this->xPath();
        $nodes = $xpath->query(self::INFO_DATA . '/domain:contact');
        if (!$nodes || $nodes->length === 0) {
            return [];
        }

        $verifications = [];
        foreach ($nodes as $contactNode) {
            if (!$contactNode instanceof \DOMElement) {
                continue;
            }
            $role = $contactNode->getAttribute('role');
            $handle = $this->contactHandleFromNode($contactNode);
            foreach ($this->verificationNodes($contactNode) as $vi) {
                $parsed = $this->parseVerification($vi);
                $parsed['role'] = $role;
                $parsed['handle'] = $handle;
                $verifications[] = $parsed;
            }
        }

        return $verifications;
    }

    /**
     * @return list<\DOMElement>
     */
    private function verificationNodes(\DOMElement $contactNode): array
    {
        $nodes = $contactNode->getElementsByTagNameNS(self::VERIFICATION_NS, 'verificationInformation');
        if ($nodes->length === 0) {
            $nodes = $contactNode->getElementsByTagName('verificationInformation');
        }
        $result = [];
        foreach ($nodes as $node) {
            if ($node instanceof \DOMElement) {
                $result[] = $node;
            }
        }

        return $result;
    }

    /**
     * @return array{
     *   claims: list<string>,
     *   result?: string,
     *   reference?: string,
     *   timestamp?: string,
     *   evidence?: string,
     *   method?: string,
     *   trust_framework?: string
     * }
     */
    private function parseVerification(\DOMElement $node): array
    {
        $v = ['claims' => []];
        foreach ($node->childNodes as $child) {
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $name = $child->localName ?: $child->nodeName;
            switch ($name) {
                case 'verifiedClaims':
                    foreach ($this->claimValues($child) as $claim) {
                        $v['claims'][] = $claim;
                    }
                    break;
                case 'verificationResult':
                    $v['result'] = trim($child->textContent);
                    break;
                case 'verificationReference':
                    $v['reference'] = trim($child->textContent);
                    break;
                case 'verificationTimestamp':
                    $v['timestamp'] = trim($child->textContent);
                    break;
                case 'verificationEvidence':
                    $v['evidence'] = trim($child->textContent);
                    break;
                case 'verificationMethod':
                    $v['method'] = trim($child->textContent);
                    break;
                case 'trustFramework':
                    $v['trust_framework'] = trim($child->textContent);
                    break;
            }
        }

        return $v;
    }

    /**
     * @return list<string>
     */
    private function claimValues(\DOMElement $verifiedClaims): array
    {
        $claims = $verifiedClaims->getElementsByTagNameNS(self::VERIFICATION_NS, 'claim');
        if ($claims->length === 0) {
            $claims = $verifiedClaims->getElementsByTagName('claim');
        }
        $values = [];
        foreach ($claims as $claim) {
            $value = trim($claim->textContent);
            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values;
    }

    private function holderHandle(): ?string
    {
        $xpath = $this->xPath();
        $nodes = $xpath->query(self::INFO_DATA . '/domain:contact[@role="holder"]');
        if (!$nodes || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);
        if (!$node instanceof \DOMElement) {
            return null;
        }

        return $this->contactHandleFromNode($node);
    }

    private function contactHandleFromNode(\DOMElement $contactNode): ?string
    {
        $handles = $contactNode->getElementsByTagNameNS(self::CONTACT_NS, 'handle');
        if ($handles->length === 0) {
            $handles = $contactNode->getElementsByTagName('handle');
        }
        if ($handles->length === 0) {
            return null;
        }

        return trim($handles->item(0)->nodeValue);
    }

    private function regAccId(): ?string
    {
        $id = $this->queryPath(self::INFO_DATA . '/domain:regAcc/domain:regAccId');
        if ($id) {
            return $id;
        }

        return $this->queryPath(self::INFO_DATA . '/domain:regAccId');
    }

    private function isNsDnsentry(\DOMElement $entry): bool
    {
        $type = $this->dnsentryType($entry);
        if ($type === '') {
            // Fallback: treat as NS when nameserver rdata is present.
            return $this->dnsentryLocalValue($entry, 'nameserver') !== null;
        }

        return str_ends_with($type, ':NS') || $type === 'NS';
    }

    private function isDnskeyDnsentry(\DOMElement $entry): bool
    {
        $type = $this->dnsentryType($entry);
        if ($type === '') {
            return $this->dnsentryLocalValue($entry, 'publicKey') !== null;
        }

        return str_ends_with($type, ':DNSKEY') || $type === 'DNSKEY';
    }

    private function dnsentryType(\DOMElement $entry): string
    {
        $type = $entry->getAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'type');
        if ($type === '') {
            $type = $entry->getAttribute('xsi:type') ?: $entry->getAttribute('type');
        }

        return $type;
    }

    private function parseNsDnsentry(\DOMElement $entry): ?eppHost
    {
        $hostname = $this->dnsentryLocalValue($entry, 'nameserver');
        if ($hostname === null || $hostname === '') {
            return null;
        }
        $hostname = rtrim(strtolower(trim($hostname)), '.');

        $ips = [];
        $addresses = $entry->getElementsByTagNameNS(self::DNSENTRY_NS, 'address');
        if ($addresses->length === 0) {
            $addresses = $entry->getElementsByTagName('address');
        }
        foreach ($addresses as $address) {
            $ip = trim($address->nodeValue);
            if ($ip !== '') {
                $ips[] = $ip;
            }
        }

        return new eppHost($hostname, $ips ?: null);
    }

    private function parseDnskeyDnsentry(\DOMElement $entry): ?eppSecdns
    {
        $pubkey = $this->dnsentryLocalValue($entry, 'publicKey');
        if ($pubkey === null || $pubkey === '') {
            return null;
        }

        $secdns = new eppSecdns();
        $secdns->setKey(
            $this->dnsentryLocalValue($entry, 'flags') ?? '',
            $this->dnsentryLocalValue($entry, 'algorithm') ?? '',
            $pubkey
        );
        $protocol = $this->dnsentryLocalValue($entry, 'protocol');
        if ($protocol !== null && $protocol !== '') {
            $secdns->setProtocol($protocol);
        }

        return $secdns;
    }

    private function dnsentryLocalValue(\DOMElement $entry, string $localName): ?string
    {
        $nodes = $entry->getElementsByTagNameNS(self::DNSENTRY_NS, $localName);
        if ($nodes->length === 0) {
            $nodes = $entry->getElementsByTagName($localName);
        }
        if ($nodes->length === 0) {
            return null;
        }

        return trim($nodes->item(0)->nodeValue);
    }
}
