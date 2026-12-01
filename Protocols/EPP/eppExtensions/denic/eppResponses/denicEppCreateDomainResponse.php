<?php
namespace Metaregistrar\EPP;

class denicEppCreateDomainResponse extends eppCreateDomainResponse
{
    use denicEppResponse {
        xPath as denicXPath;
    }

    public const DOMAIN_NS = 'http://registry.denic.de/domain/5.0';

    private const CRE_DATA = '/epp:registry-response/tr:transaction/tr:data/domain:creData';

    public function xPath()
    {
        $xpath = $this->denicXPath();
        $xpath->registerNamespace('domain', self::DOMAIN_NS);

        return $xpath;
    }

    /**
     * @return string|null
     */
    public function getDomainName()
    {
        $name = $this->queryPath(self::CRE_DATA . '/domain:name');
        if ($name) {
            return $name;
        }

        $handle = $this->queryPath(self::CRE_DATA . '/domain:handle');
        if ($handle) {
            return $handle;
        }

        $ace = $this->queryPath(self::CRE_DATA . '/domain:ace');
        if ($ace) {
            return $ace;
        }

        if ($this->originalrequest instanceof denicEppCreateDomainRequest) {
            return $this->originalrequest->getDomainName();
        }

        if ($this->originalrequest instanceof eppRequest) {
            $xpath = new \DOMXPath($this->originalrequest);
            $xpath->registerNamespace('domain', self::DOMAIN_NS);
            $nodes = $xpath->query('//domain:handle');
            if ($nodes && $nodes->length > 0) {
                return trim($nodes->item(0)->nodeValue);
            }
        }

        return null;
    }

    /**
     * @return string|null
     */
    public function getDomainCreateDate()
    {
        return $this->queryPath(self::CRE_DATA . '/domain:crDate');
    }

    /**
     * @return string|null
     */
    public function getDomainExpirationDate()
    {
        return $this->queryPath(self::CRE_DATA . '/domain:exDate');
    }
}
