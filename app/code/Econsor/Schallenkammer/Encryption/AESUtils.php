<?php
namespace Econsor\Schallenkammer\Encryption;
/**
 * Class AESUtils can be used to encrypt the rlogin token for PARTcommunity.
 * Supports the AES-256-GCM method.
 */
class AESUtils
{
    const CIPHER_METHOD = 'aes-256-gcm';

    const AUTHENTICATION_TAG_LENGTH = 16;
    const NONCE_LENGTH_HEADER_SIZE = 4;
    const MIN_MESSAGE_SIZE = self::AUTHENTICATION_TAG_LENGTH + self::NONCE_LENGTH_HEADER_SIZE;


    /**
     * Encrypts plaintext string using AES-GCM
     * @param $dataToEncrypt string plaintext
     * @param $key string 256 bit AES key
     * @return string base64 encoded encrypted data
     * @throws \Exception in case the encryption fails, but likely creating a secure initialization vector failed.
     */
    public function encrypt($dataToEncrypt, $key)
    {
        self::validateKey($key);
        $isIvSecure = false;
        //random initialisation vector
        $ivLength = openssl_cipher_iv_length(self::CIPHER_METHOD);
        if($ivLength == false) {
            throw new \Exception("Could not determine IV length");
        }
        $ivBytes = openssl_random_pseudo_bytes($ivLength, $isIvSecure);
        if (!$isIvSecure) {
            throw new \Exception("Could not create secure initialisation vector.");
        }

        $tag = null;
        $ciphertext = openssl_encrypt($dataToEncrypt, self::CIPHER_METHOD, $key, \OPENSSL_RAW_DATA,  $ivBytes, $tag, "", self::AUTHENTICATION_TAG_LENGTH);
        if($ciphertext == false) {
            throw new \Exception("Error encrypting data");
        }

        // encode IV / nonce as unsigned long (big endian)
        $ivLengthHeader = pack("N", $ivLength);
        // build cipher message with all required meta data for decryption & validation
        $cipherMessage = $ivLengthHeader . $ivBytes . $ciphertext . $tag;

        return base64_encode($cipherMessage);
    }

    /**
     * Decrypts a AES-GCM-256 encrypted cipher message. The message must contain metadata like Nonce / IV and authentication tag in the following message format:
     *     | 4 Bytes - Nonce Length in bytes (big endian) | Nonce | Cipher text | 16 Bytes - Authentication TAG |
     *
     * @param $dataToDecrypt string encrypted cipher message encoded with base64
     * @param $key string 256 AES key
     * @return string the decrypted plaintext string
     * @throws \Exception in case the decryption fails
     */
    public function decrypt($dataToDecrypt, $key)
    {
        self::validateKey($key);
        $dataToDecrypt = base64_decode($dataToDecrypt);

        // ensure the message can be parsed
        if(strlen($dataToDecrypt) < self::MIN_MESSAGE_SIZE) {
            throw new \Exception("Ciphertext too short");
        }

        // extract the nonce length header
        $nonceHeaderStr = substr($dataToDecrypt, 0, self::NONCE_LENGTH_HEADER_SIZE);
        $nonceLength = unpack("N", $nonceHeaderStr)[1];
        // check if length is in valid range & plausible for message size
        if($nonceLength < 12 || $nonceLength > 16) {
            throw new \Exception("Invalid Nonce / IV length. Must be between 12 and 16 bytes");
        }
        if(strlen($dataToDecrypt) < self::MIN_MESSAGE_SIZE + $nonceLength) {
            throw new \Exception("CipherText is not long enough to contain the given nonce / IV length of " . nonceLength);
        }

        $nonce = substr($dataToDecrypt, self::NONCE_LENGTH_HEADER_SIZE, $nonceLength);

        // extract the ciphertext from the message
        $cipherTextLength = strlen($dataToDecrypt) - self::MIN_MESSAGE_SIZE - $nonceLength;
        if($cipherTextLength < 1) {
            throw new \Exception("Message does not contain any encrypted text");
        }

        $ciphertextBegin = self::NONCE_LENGTH_HEADER_SIZE + $nonceLength;
        $ciphertext = substr($dataToDecrypt, $ciphertextBegin, $cipherTextLength);

        // get the authentication tag
        $tag = substr($dataToDecrypt, strlen($dataToDecrypt) - self::AUTHENTICATION_TAG_LENGTH, self::AUTHENTICATION_TAG_LENGTH);

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER_METHOD, $key, \OPENSSL_RAW_DATA, $nonce, $tag, null);
        if($plaintext == false) {
            $errorMessage = openssl_error_string();
            throw new \Exception("Decryption failed. OpenSSL error: " . $errorMessage);
        }
        return $plaintext;
    }

    private function validateKey($key)
    {
        if(strlen($key) != 32) {
            throw new \Exception("Invalid key length.");
        }
    }
}
?>