<?php
namespace Metaregistrar\EPP;

class denicEppCreateContactRequest extends eppCreateContactRequest
{
    use denicEppExtension;

    /** @var string|null */
    private $contactHandle;

    /**
     * @param eppContact|null $createinfo
     * @param bool            $namespacesinroot
     * @param bool            $usecdata
     */
    public function __construct($createinfo, $namespacesinroot = true, $usecdata = true)
    {
        eppRequest::__construct();
        $this->setNamespacesinroot($namespacesinroot);
        $this->setUseCdata($usecdata);

        if ($createinfo instanceof eppContact) {
            $this->setContact($createinfo);
        } elseif ($createinfo !== null) {
            throw new eppException('createinfo must be of type eppContact on denicEppCreateContactRequest');
        }

        $this->addSessionId();
    }

    /**
     * @param eppContact $contact
     * @throws eppException
     */
    public function setContact(eppContact $contact)
    {
        $handle = $contact->getId();
        if (!$handle) {
            throw new eppException('Contact handle is required for DENIC contact create');
        }

        $this->contactHandle = $handle;
        $this->getEpp()->setAttribute('xmlns:contact', self::CONTACT_NS);

        $create = $this->createElement('contact:create');
        $create->appendChild($this->createElement('contact:handle', $handle));
        $this->appendContactBody($create, $contact);
        $this->getCommand()->appendChild($create);
    }

    public function getContactHandle(): ?string
    {
        return $this->contactHandle;
    }
}
