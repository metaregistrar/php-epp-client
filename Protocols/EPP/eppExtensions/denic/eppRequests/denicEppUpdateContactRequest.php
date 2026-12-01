<?php
namespace Metaregistrar\EPP;

class denicEppUpdateContactRequest extends eppUpdateContactRequest
{
    use denicEppExtension;

    /** @var string|null */
    private $contactHandle;

    /**
     * Keeps the eppUpdateContactRequest constructor signature.
     * Builds RRI contact:update (full-replace); does not call IETF updateContact().
     *
     * @param string|eppContactHandle $objectname
     * @param mixed                   $addinfo
     * @param mixed                   $removeinfo
     * @param eppContact|null         $updateinfo
     * @param bool                    $namespacesinroot
     * @param bool                    $usecdata
     * @throws eppException
     */
    public function __construct(
        $objectname,
        $addinfo = null,
        $removeinfo = null,
        $updateinfo = null,
        $namespacesinroot = true,
        $usecdata = true
    ) {
        eppRequest::__construct();
        $this->setNamespacesinroot($namespacesinroot);
        $this->setUseCdata($usecdata);

        if ($objectname instanceof eppContactHandle) {
            $handle = $objectname->getContactHandle();
        } elseif (is_string($objectname) && strlen($objectname)) {
            $handle = $objectname;
        } else {
            throw new eppException('Object name must be valid string on denicEppUpdateContactRequest');
        }

        if ($updateinfo instanceof eppContact) {
            $this->setContact($handle, $updateinfo);
        } else {
            throw new eppException('updateinfo must be of type eppContact on denicEppUpdateContactRequest');
        }

        $this->addSessionId();
    }

    /**
     * @param string     $handle
     * @param eppContact $contact
     */
    public function setContact(string $handle, eppContact $contact): void
    {
        $this->contactHandle = $handle;
        $this->getEpp()->setAttribute('xmlns:contact', self::CONTACT_NS);

        $update = $this->createElement('contact:update');
        $update->appendChild($this->createElement('contact:handle', $handle));
        $this->appendContactBody($update, $contact);
        $this->getCommand()->appendChild($update);
    }

    public function getContactHandle(): ?string
    {
        return $this->contactHandle;
    }
}
