<?php
class Midtrans {
    private $serverKey;
    private $clientKey;
    private $isProduction;

    public function __construct() {
        // Set your Merchant Server Key
        $this->serverKey = 'SB-Mid-server-XXXXXXXXXXXXXXXX'; // Replace with your Server Key
        // Set your Merchant Client Key
        $this->clientKey = 'SB-Mid-client-XXXXXXXXXXXXXXXX'; // Replace with your Client Key
        // Set to Development/Sandbox Environment (default). Set to true for Production Environment
        $this->isProduction = false;

        // Set configuration
        \Midtrans\Config::$serverKey = $this->serverKey;
        \Midtrans\Config::$clientKey = $this->clientKey;
        \Midtrans\Config::$isProduction = $this->isProduction;

        // Enable sanitization
        \Midtrans\Config::$isSanitized = true;
        // Enable 3D-Secure
        \Midtrans\Config::$is3ds = true;
    }

    public function getClientKey() {
        return $this->clientKey;
    }

    public function getServerKey() {
        return $this->serverKey;
    }
}