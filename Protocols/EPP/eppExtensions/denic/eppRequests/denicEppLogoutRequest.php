<?php
namespace Metaregistrar\EPP;

class denicEppLogoutRequest extends eppLogoutRequest
{
    use denicEppExtension;

    public function __construct()
    {
        eppRequest::__construct();
        $this->getCommand()->appendChild($this->createElement('logout'));
        $this->addSessionId();
    }

    /**
     * DENIC logout must not include ctid.
     */
    public function addSessionId() {}
}
