<?php
namespace Metaregistrar\EPP;

class denicEppInfoContactResponse extends eppInfoContactResponse
{
    use denicEppResponse {
        xPath as denicXPath;
    }

    public const CONTACT_NS = 'http://registry.denic.de/contact/5.0';

    private const INFO_DATA = '/epp:registry-response/tr:transaction/tr:data/contact:infoData';

    public function xPath()
    {
        $xpath = $this->denicXPath();
        $xpath->registerNamespace('contact', self::CONTACT_NS);

        return $xpath;
    }

    public function getContactId()
    {
        return $this->queryPath(self::INFO_DATA . '/contact:handle');
    }

    public function getContactRoid()
    {
        return null;
    }

    public function getContactClientId()
    {
        return $this->clientIdFromHandle($this->getContactId());
    }

    public function getContactCreateClientId()
    {
        return $this->getContactClientId();
    }

    public function getContactUpdateClientId()
    {
        return null;
    }

    public function getContactCreateDate()
    {
        return $this->queryPath(self::INFO_DATA . '/contact:changed');
    }

    public function getContactUpdateDate()
    {
        return $this->getContactCreateDate();
    }

    public function getContactStatus()
    {
        return [];
    }

    public function getContactVoice()
    {
        return $this->queryPath(self::INFO_DATA . '/contact:phone');
    }

    public function getContactFax()
    {
        return null;
    }

    public function getContactEmail()
    {
        return $this->queryPath(self::INFO_DATA . '/contact:email');
    }

    public function getContactAuthInfo()
    {
        return null;
    }

    public function getContactPostalInfo()
    {
        $xpath = $this->xPath();
        $infoNodes = $xpath->query(self::INFO_DATA);
        if (!$infoNodes || $infoNodes->length === 0) {
            return [];
        }

        /** @var \DOMElement $infoData */
        $infoData = $infoNodes->item(0);

        $name = $this->firstChildValue($infoData, 'name');
        $org = $this->firstChildValue($infoData, 'organisation');

        $streets = [];
        $city = null;
        $zipcode = null;
        $country = null;

        $postalNodes = $infoData->getElementsByTagNameNS(self::CONTACT_NS, 'postal');
        if ($postalNodes->length === 0) {
            $postalNodes = $infoData->getElementsByTagName('postal');
        }
        if ($postalNodes->length > 0) {
            $postal = $postalNodes->item(0);
            foreach ($postal->getElementsByTagNameNS(self::CONTACT_NS, 'address') as $address) {
                $streets[] = $address->nodeValue;
            }
            if (!$streets) {
                foreach ($postal->getElementsByTagName('address') as $address) {
                    $streets[] = $address->nodeValue;
                }
            }
            $zipcode = $this->firstChildValue($postal, 'postalCode');
            $city = $this->firstChildValue($postal, 'city');
            $country = $this->firstChildValue($postal, 'countryCode');
        }

        return [
            new eppContactPostalInfo(
                $name,
                $city,
                $country,
                $org,
                $streets ?: null,
                null,
                $zipcode,
                eppContact::TYPE_LOC
            ),
        ];
    }

    private function clientIdFromHandle(?string $handle): ?string
    {
        if (!$handle) {
            return null;
        }
        if (preg_match('/^(\w+)-(\d+)-/', $handle, $m)) {
            return $m[1] . '-' . $m[2] . '-RRI';
        }

        return null;
    }

    private function firstChildValue(\DOMElement $parent, string $localName): ?string
    {
        $nodes = $parent->getElementsByTagNameNS(self::CONTACT_NS, $localName);
        if ($nodes->length === 0) {
            $nodes = $parent->getElementsByTagName($localName);
        }
        if ($nodes->length === 0) {
            return null;
        }

        return trim($nodes->item(0)->nodeValue);
    }
}
