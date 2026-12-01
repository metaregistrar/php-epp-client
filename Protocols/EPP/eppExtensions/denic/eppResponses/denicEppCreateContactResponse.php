<?php
namespace Metaregistrar\EPP;

class denicEppCreateContactResponse extends eppCreateContactResponse
{
    use denicEppResponse;

    public const CONTACT_NS = 'http://registry.denic.de/contact/5.0';

    /**
     * DENIC create success has no creData; return the requested handle.
     *
     * @return string|null
     */
    public function getContactId()
    {
        if ($this->originalrequest instanceof denicEppCreateContactRequest) {
            $handle = $this->originalrequest->getContactHandle();
            if ($handle) {
                return $handle;
            }
        }

        if ($this->originalrequest instanceof eppRequest) {
            $xpath = new \DOMXPath($this->originalrequest);
            $xpath->registerNamespace('contact', self::CONTACT_NS);
            $nodes = $xpath->query('//contact:handle');
            if ($nodes && $nodes->length > 0) {
                return trim($nodes->item(0)->nodeValue);
            }
        }

        return null;
    }

    /**
     * @return string|null
     */
    public function getContactCreateDate()
    {
        return null;
    }

    /**
     * @return eppContactHandle|null
     */
    public function getContactHandle()
    {
        $id = $this->getContactId();
        if ($id) {
            return new eppContactHandle($id);
        }

        return null;
    }
}
