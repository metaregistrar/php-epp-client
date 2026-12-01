<?php
namespace Metaregistrar\EPP;

class denicEppCheckDomainResponse extends eppCheckDomainResponse
{
    use denicEppResponse;

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    /**
     * @return array of checked domains with status true/false
     */
    public function getCheckedDomains()
    {
        $result = [];
        if ($this->getResultCode() != self::RESULT_SUCCESS) {
            return $result;
        }

        $xpath = $this->xPath();
        $xpath->registerNamespace('domain', self::DOMAIN_NS);
        $nodes = $xpath->query('/epp:registry-response/tr:transaction/tr:data/domain:checkData');
        foreach ($nodes as $checkData) {
            $handle = null;
            $ace = null;
            $status = null;
            foreach ($checkData->childNodes as $child) {
                if (!$child instanceof \DOMElement) {
                    continue;
                }
                if ($child->localName === 'handle') {
                    $handle = trim($child->nodeValue);
                }
                if ($child->localName === 'ace') {
                    $ace = trim($child->nodeValue);
                }
                if ($child->localName === 'status') {
                    $status = trim($child->nodeValue);
                }
            }

            $domainname = $handle ?: $ace;
            if ($domainname === null || $domainname === '') {
                continue;
            }

            $result[] = [
                'domainname' => $domainname,
                'available'  => $status === 'free',
                'reason'     => $status,
            ];
        }

        return $result;
    }
}
