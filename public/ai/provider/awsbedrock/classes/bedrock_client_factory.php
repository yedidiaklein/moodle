<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace aiprovider_awsbedrock;

use Aws\BedrockRuntime\BedrockRuntimeClient;
use Aws\Credentials\CredentialProvider;

/**
 * AWS Bedrock client factory.
 *
 * @package    aiprovider_awsbedrock
 * @copyright  2025 Matt Porritt <matt.porritt@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bedrock_client_factory {
    /** @var string Authenticate with a static AWS access key and secret. */
    public const AUTH_APIKEY = 'apikey';

    /** @var string Authenticate with the AWS default credential provider chain (e.g. an EC2 instance IAM role). */
    public const AUTH_IAMROLE = 'iamrole';

    /** @var callable|null The memoized default credential provider, shared by all clients in this request. */
    private static $defaultcredentialprovider = null;

    /**
     * Create an instance of BedrockRuntimeClient.
     *
     * @param string $region The AWS region.
     * @param string $key The AWS IAM API key. Ignored when $authmethod is AUTH_IAMROLE.
     * @param string $secret The AWS IAM API secret. Ignored when $authmethod is AUTH_IAMROLE.
     * @param string $version The API version.
     * @param string $authmethod How to authenticate: AUTH_APIKEY or AUTH_IAMROLE.
     * @return BedrockRuntimeClient.
     */
    public function create_client(
        string $region,
        string $key = '',
        string $secret = '',
        string $version = 'latest',
        string $authmethod = self::AUTH_APIKEY,
    ): BedrockRuntimeClient {
        if ($authmethod === self::AUTH_IAMROLE) {
            // Use the AWS default credential provider chain: environment variables, shared credentials file,
            // ECS/EKS task role and EC2 instance profile (IAM role). Credentials are memoized and refreshed
            // automatically before they expire.
            if (self::$defaultcredentialprovider === null) {
                self::$defaultcredentialprovider = CredentialProvider::defaultProvider();
            }
            $credentials = self::$defaultcredentialprovider;
        } else {
            $credentials = [
                'key' => $key,
                'secret' => $secret,
            ];
        }

        return new BedrockRuntimeClient([
            'region'      => $region,
            'version'     => $version,
            'credentials' => $credentials,
        ]);
    }
}
