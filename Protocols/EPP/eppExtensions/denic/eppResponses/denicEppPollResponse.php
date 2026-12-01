<?php
namespace Metaregistrar\EPP;

class denicEppPollResponse extends eppPollResponse
{
    use denicEppResponse {
        getResultCode as protected getDenicResultCodeBase;
    }

    private const MESSAGE_PATH = '/epp:registry-response/tr:transaction/tr:data/msg:message';

    public function getResultCode()
    {
        $code = $this->getDenicResultCodeBase();
        if ($code === self::RESULT_SUCCESS && !$this->getMessageId()) {
            return self::RESULT_NO_MESSAGES;
        }
        return $code;
    }

    public function getMessageId()
    {
        return $this->queryPath(self::MESSAGE_PATH . '/@msgid');
    }

    public function getMessageCount()
    {
        if (!$this->getMessageId()) {
            return 0;
        }
        $count = $this->queryPath(self::MESSAGE_PATH . '/@msgcnt');
        return $count !== null ? $count : 0;
    }

    public function getMessageDate()
    {
        return $this->queryPath(self::MESSAGE_PATH . '/@msgtime');
    }

    public function getMessage()
    {
        return 'poll message';
    }
}
