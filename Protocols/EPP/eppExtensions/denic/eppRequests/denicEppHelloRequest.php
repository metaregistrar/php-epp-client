<?php
namespace Metaregistrar\EPP;

class denicEppHelloRequest extends denicEppPollRequest
{
    public function __construct()
    {
        parent::__construct(self::POLL_REQ);
    }
}
