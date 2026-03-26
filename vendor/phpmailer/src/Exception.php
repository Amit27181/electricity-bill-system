<?php
// vendor/phpmailer/src/Exception.php
// STUB — Replace by running: composer install

namespace PHPMailer\PHPMailer;

class Exception extends \Exception {
    public function errorMessage(): string {
        return $this->getMessage();
    }
}
