<?php
namespace Metaregistrar\EPP;

/**
 * DENIC RRI domain:chprov — transfer to the requesting registrar account, executed immediately on valid authInfo.
 * Holder + nameservers + authInfo, parity with legacy Net::DRI RRI transfer_request.
 * Approve/reject map to domain:chprovAck / domain:chprovNack, parity with Net::DRI RRI transfer_answer.
 */
class denicEppTransferRequest extends eppTransferRequest
{
    use denicEppExtension;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    public const DNSENTRY_NS = 'http://registry.denic.de/dnsentry/5.0';

    public const XSI_NS = 'http://www.w3.org/2001/XMLSchema-instance';

    private const ANSWER_COMMANDS = [
        self::OPERATION_APPROVE => 'domain:chprovAck',
        self::OPERATION_REJECT  => 'domain:chprovNack',
    ];

    /**
     * @param string    $operation OPERATION_REQUEST, OPERATION_APPROVE or OPERATION_REJECT
     * @param eppDomain $object
     * @param bool      $usecdata
     * @throws eppException
     */
    public function __construct($operation, $object, $usecdata = true)
    {
        eppRequest::__construct();
        $this->setUseCdata($usecdata);

        if ($operation !== self::OPERATION_REQUEST && !isset(self::ANSWER_COMMANDS[$operation])) {
            throw new eppException("DENIC RRI does not support transfer operation '{$operation}'");
        }
        if (!$object instanceof eppDomain) {
            throw new eppException('object must be of type eppDomain on denicEppTransferRequest');
        }

        if ($operation === self::OPERATION_REQUEST) {
            $this->setDomainRequest($object);
        } else {
            $this->setDomainAnswer($object, self::ANSWER_COMMANDS[$operation]);
        }
        $this->addSessionId();
    }

    /**
     * @param eppDomain $domain
     * @throws eppException
     */
    public function setDomainRequest(eppDomain $domain)
    {
        $name = strtolower(trim($domain->getDomainname()));
        if ($name === '') {
            throw new eppException('Domain object does not contain a valid domain name on denicEppTransferRequest');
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

        $epp = $this->getEpp();
        $epp->setAttribute('xmlns:domain', self::DOMAIN_NS);
        $epp->setAttribute('xmlns:dnsentry', self::DNSENTRY_NS);
        $epp->setAttribute('xmlns:xsi', self::XSI_NS);

        $chprov = $this->createElement('domain:chprov');
        $chprov->appendChild($this->createElement('domain:handle', $handle));
        $chprov->appendChild($this->createElement('domain:ace', $ace));

        // DENIC has no admin role here: the admin contact is sent as the domain holder.
        $holder = $domain->getContact(eppContactHandle::CONTACT_TYPE_ADMIN);
        if ($holder) {
            $contact = $this->createElement('domain:contact', $holder->getContactHandle());
            $contact->setAttribute('role', 'holder');
            $chprov->appendChild($contact);
        }

        $owner = $this->withTrailingDot($ace);
        foreach ($domain->getHosts() as $host) {
            /* @var eppHost $host */
            $chprov->appendChild($this->buildNsDnsentry($host, $owner));
        }

        $auth = $domain->getAuthorisationCode();
        if ($auth) {
            $chprov->appendChild($this->createElement('domain:authInfo', $auth));
        }

        $this->getCommand()->appendChild($chprov);
    }

    /**
     * @param eppDomain $domain
     * @param string    $command domain:chprovAck or domain:chprovNack
     * @throws eppException
     */
    public function setDomainAnswer(eppDomain $domain, string $command)
    {
        $name = strtolower(trim($domain->getDomainname()));
        if ($name === '') {
            throw new eppException('Domain object does not contain a valid domain name on denicEppTransferRequest');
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

        $answer = $this->createElement($command);
        $answer->appendChild($this->createElement('domain:handle', $handle));
        $answer->appendChild($this->createElement('domain:ace', $ace));

        $this->getCommand()->appendChild($answer);
    }
}
