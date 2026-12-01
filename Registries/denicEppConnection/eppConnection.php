<?php
namespace Metaregistrar\EPP;


class denicEppConnection extends eppConnection {

    public function __construct($logging=false, $settingsfile = null) {

        // Construct the EPP connection object en specify if you want logging on or off
        parent::__construct($logging, $settingsfile);
        parent::useExtension('denic');
        $this->timeout = 50;
        $this->checktransactionids = false;
    }

    public function login($usecdata = false) {
        if (!$this->connected) {
            if (!$this->connect()) {
                return false;
            }
        }
        $login = new denicEppLoginRequest(null,$usecdata);
        //var_dump($login);
        if ($response = $this->request($login)) {
            $this->writeLog("Logged in","LOGIN");
            $this->loggedin = true;
            return true;
        }
        return false;
    }

    public function logout() {
        if (!$this->loggedin) {
            return true;
        }
        $logout = new denicEppLogoutRequest();
        if ($response = $this->request($logout)) {
            $this->writeLog("Logged out", "LOGOUT");
            $this->loggedin = false;
            return true;
        }
        return false;
    }

    /**
     * This parses the first 4 bytes into an integer for use to compare content-length
     *
     * @param string $content
     * @return integer
     */
    protected function readInteger($content) {
        $int = unpack('N', substr($content, 0, 4));
        return $int[1] + 4;
    }

    /**
     * This adds the content-length to the content that is about to be written over the EPP Protocol
     *
     * @param string $content Your XML
     * @return string String to write
     */
    protected function addInteger($content) {
        $int = pack('N', intval(strlen($content)));
        return $int . $content;
    }
}
