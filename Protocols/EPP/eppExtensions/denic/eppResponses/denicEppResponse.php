<?php
namespace Metaregistrar\EPP;

/**
 * @usage eppResponse
 */
trait denicEppResponse
{
    const TR_NS = 'http://registry.denic.de/transaction/5.0';
    const MSG_NS = 'http://registry.denic.de/msg/5.0';

    public function xPath()
    {
        $xpath = parent::xPath();
        $xpath->registerNamespace('tr', self::TR_NS);
        $xpath->registerNamespace('msg', self::MSG_NS);
        return $xpath;
    }

    public function getResultCode()
    {
        $result = $this->getDenicResult();
        if ($result === 'success') {
            return self::RESULT_SUCCESS;
        }
        if ($result === 'failed') {
            return self::RESULT_COMMAND_FAILED;
        }
        return self::RESULT_COMMAND_FAILED_CONNECTION_CLOSE;
    }

    public function getResultMessage()
    {
        return $this->getDenicResult();
    }

    public function getServerTransactionId()
    {
        return $this->queryPath('/epp:registry-response/tr:transaction/tr:stid');
    }

    public function getClientTransactionId()
    {
        return $this->queryPath('/epp:registry-response/tr:transaction/tr:ctid');
    }

    protected function getDenicResult()
    {
        return $this->queryPath('/epp:registry-response/tr:transaction/tr:result');
    }
}
