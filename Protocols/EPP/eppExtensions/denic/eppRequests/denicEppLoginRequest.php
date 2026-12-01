<?php
namespace Metaregistrar\EPP;
/*
 * This object contains all the logic to create an EPP hello command
 */

class denicEppLoginRequest extends eppLoginRequest {

    use denicEppExtension;
    /**
     * @var \DOMElement
     */
    protected $options = null;


    public function addNewPassword($password) {
        if (!strlen($password)) {
            throw new eppException('No new password specified for password change');
        }
        if ($this->useCdata()) {
            $pw = $this->login->appendChild($this->createElement('newPW'));
            $pw->appendChild($this->createCDATASection($password));
        } else {
            $this->login->appendChild($this->createElement('newPW',$password));
        }
    }

    public function addUsername($username) {
        if (!strlen($username)) {
            throw new eppException('No userid specified for login attempt');
        }
        $this->login->appendChild($this->createElement('user', $username));
    }

    public function addPassword($password) {
        if (!strlen($password)) {
            throw new eppException('No password specified for login attempt');
        }
//        if ($this->useCdata()) {
//            $pw = $this->login->appendChild($this->createElement('password'));
//            $pw->appendChild($this->createCDATASection($password));
//        } else {
            $this->login->appendChild($this->createElement('password',$password));
//        }
    }

    public function addVersion($version) {}

    public function addLanguage($language) {}

    /**
     * Add the services and extensions to the login request
     * The services and extensions are retrieved from the epp Hello response and saved in the connection object
     * The connection procedures will call this function to set the login parameters
     *
     * @param array $services
     * @param array $extensions
     */
    public function addServices($services, $extensions) {}

    /**
     * DENIC login must not include ctid.
     */
    public function addSessionId() {}

}

