<?php
namespace Metaregistrar\EPP;

class denicEppInfoContactRequest extends eppInfoContactRequest
{
    use denicEppExtension;

    public const CONTACT_NS = 'http://registry.denic.de/contact/5.0';

    /**
     * @param eppContactHandle $inforequest
     * @param bool             $namespacesinroot
     * @param bool             $usecdata
     */
    public function __construct($inforequest, $namespacesinroot = true, $usecdata = true)
    {
        eppRequest::__construct();
        $this->setNamespacesinroot($namespacesinroot);
        $this->setUseCdata($usecdata);

        if ($inforequest instanceof eppContactHandle) {
            $this->setContactHandle($inforequest);
        } else {
            throw new eppException('parameter of denicEppInfoContactRequest needs to be eppContactHandle object');
        }
    }

    public function setContactHandle(eppContactHandle $contacthandle)
    {
        $handle = $contacthandle->getContactHandle();
        if (!$handle) {
            throw new eppException('Contact handle is required for DENIC contact info');
        }

        $this->getEpp()->setAttribute('xmlns:contact', self::CONTACT_NS);

        $info = $this->createElement('contact:info');
        $info->appendChild($this->createElement('contact:handle', $handle));
        $this->getCommand()->appendChild($info);
    }
}
