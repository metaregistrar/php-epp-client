<?php
namespace Metaregistrar\EPP;

class denicEppHelloResponse extends denicEppPollResponse
{
    public function getServerName()
    {
        return null;
    }

    public function getServerDate()
    {
        return null;
    }

    public function getLanguages()
    {
        return [];
    }

    public function getServices()
    {
        return [];
    }

    public function getExtensions()
    {
        return [];
    }

    public function getVersions()
    {
        return [];
    }
}
