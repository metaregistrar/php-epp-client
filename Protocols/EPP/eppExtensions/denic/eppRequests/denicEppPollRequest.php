<?php
namespace Metaregistrar\EPP;

class denicEppPollRequest extends eppPollRequest
{
    use denicEppExtension;

    const MSG_NS = 'http://registry.denic.de/msg/5.0';

    public function setRequest($polltype, $messageid = null)
    {
        $this->getEpp()->setAttribute('xmlns:msg', self::MSG_NS);

        if ($polltype === self::POLL_REQ) {
            $this->getCommand()->appendChild(
                $this->createElementNS(self::MSG_NS, 'msg:queue-read')
            );
            return;
        }

        $delete = $this->createElementNS(self::MSG_NS, 'msg:delete');
        $delete->setAttribute('msgid', $messageid);
        $this->getCommand()->appendChild($delete);
    }

    /**
     * DENIC queue-read/delete must not include ctid.
     */
    public function addSessionId() {}
}
