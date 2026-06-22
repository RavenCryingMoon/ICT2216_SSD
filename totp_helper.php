<?php
/**
 * Self-contained TOTP (RFC 6238) / HOTP (RFC 4226) implementation.
 *
 * Replaces the spomky-labs/otphp dependency so the project's two-factor
 * authentication is implemented in-house, per the requirement that security
 * mechanisms not be delegated to third-party libraries.
 *
 * Built only on PHP language primitives: random_bytes() for secret generation
 * and hash_hmac() for the HMAC-SHA1 core. Secrets are RFC 4648 base32, which is
 * what Google Authenticator / Authy and compatible apps expect.
 */
class TOTP
{
    private $secret;              // base32-encoded shared secret (no padding)
    private $label = '';         // account identifier shown in the authenticator
    private $issuer = '';        // service name shown in the authenticator
    private $digits = 6;         // code length
    private $period = 30;        // time step in seconds
    private $algorithm = 'sha1'; // RFC 6238 default

    private function __construct($secret)
    {
        $this->secret = $secret;
    }

    /**
     * Create an instance. Pass an existing base32 secret (to verify codes), or
     * null to generate a fresh 160-bit secret (for enrolment).
     */
    public static function create($secret = null)
    {
        if ($secret === null || $secret === '') {
            $secret = self::base32Encode(random_bytes(20)); // 160-bit, RFC 4226 recommended
        }
        return new self(strtoupper($secret));
    }

    public function setLabel($label)
    {
        $this->label = $label;
    }

    public function setIssuer($issuer)
    {
        $this->issuer = $issuer;
    }

    public function getSecret()
    {
        return $this->secret;
    }

    /**
     * Build the otpauth:// URI that an authenticator app consumes (typically via
     * a QR code). Format follows the Key Uri specification.
     */
    public function getProvisioningUri()
    {
        $labelPart = rawurlencode($this->issuer) . ':' . rawurlencode($this->label);
        $query = http_build_query([
            'secret'    => $this->secret,
            'issuer'    => $this->issuer,
            'algorithm' => strtoupper($this->algorithm),
            'digits'    => $this->digits,
            'period'    => $this->period,
        ]);
        return "otpauth://totp/{$labelPart}?{$query}";
    }

    /**
     * Verify a user-supplied code against the current time, tolerating a
     * +/- $window step (default +/-30s) of clock drift between server and device.
     * Uses a constant-time comparison to avoid timing leaks.
     */
    public function verify($code, $timestamp = null, $window = 1)
    {
        $code = preg_replace('/\D/', '', (string) $code);
        if (strlen($code) !== $this->digits) {
            return false;
        }
        if ($timestamp === null) {
            $timestamp = time();
        }
        $counter = intdiv($timestamp, $this->period);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->generateOtp($counter + $i), $code)) {
                return true;
            }
        }
        return false;
    }

    /**
     * HOTP core: derive the OTP for a specific counter value (RFC 4226).
     */
    private function generateOtp($counter)
    {
        // 8-byte big-endian counter. Split into two 32-bit words so this is
        // correct on any platform; the high word stays zero until the year 2106.
        $binCounter = pack('N', ($counter >> 32) & 0xffffffff)
            . pack('N', $counter & 0xffffffff);

        $key = self::base32Decode($this->secret);
        $hash = hash_hmac($this->algorithm, $binCounter, $key, true);

        // Dynamic truncation (RFC 4226 section 5.3).
        $offset = ord($hash[strlen($hash) - 1]) & 0x0f;
        $truncated = ((ord($hash[$offset]) & 0x7f) << 24)
            | ((ord($hash[$offset + 1]) & 0xff) << 16)
            | ((ord($hash[$offset + 2]) & 0xff) << 8)
            | (ord($hash[$offset + 3]) & 0xff);

        $otp = $truncated % (10 ** $this->digits);
        return str_pad((string) $otp, $this->digits, '0', STR_PAD_LEFT);
    }

    // ----- RFC 4648 base32 (no padding), Google Authenticator compatible -----

    private static function base32Encode($bytes)
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $out = '';
        $buffer = 0;
        $bitsLeft = 0;
        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $buffer = ($buffer << 8) | ord($bytes[$i]);
            $bitsLeft += 8;
            while ($bitsLeft >= 5) {
                $bitsLeft -= 5;
                $out .= $alphabet[($buffer >> $bitsLeft) & 0x1f];
            }
        }
        if ($bitsLeft > 0) {
            $out .= $alphabet[($buffer << (5 - $bitsLeft)) & 0x1f];
        }
        return $out;
    }

    private static function base32Decode($b32)
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $b32 = strtoupper($b32);
        $buffer = 0;
        $bitsLeft = 0;
        $out = '';
        for ($i = 0, $n = strlen($b32); $i < $n; $i++) {
            $val = strpos($alphabet, $b32[$i]);
            if ($val === false) {
                continue; // ignore padding '=' and any stray whitespace
            }
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $out .= chr(($buffer >> $bitsLeft) & 0xff);
            }
        }
        return $out;
    }
}
