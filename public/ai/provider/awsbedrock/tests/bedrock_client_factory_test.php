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

use Aws\Credentials\CredentialsInterface;

/**
 * Test the AWS Bedrock client factory.
 *
 * @package    aiprovider_awsbedrock
 * @copyright  2026 Yedidia Klein <yedidia@openapp.co.il>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(bedrock_client_factory::class)]
final class bedrock_client_factory_test extends \advanced_testcase {
    /** @var array Environment variables to restore after the test, name => old value (false if unset). */
    private array $oldenv = [];

    /**
     * An API key client uses the configured static key and secret.
     */
    public function test_create_client_apikey(): void {
        $factory = new bedrock_client_factory();
        $client = $factory->create_client(region: 'us-east-1', key: 'AKIDEXAMPLE', secret: 'secretexample');

        $credentials = $client->getCredentials()->wait();
        $this->assertInstanceOf(CredentialsInterface::class, $credentials);
        $this->assertEquals('AKIDEXAMPLE', $credentials->getAccessKeyId());
        $this->assertEquals('secretexample', $credentials->getSecretKey());
        $this->assertEquals('us-east-1', $client->getRegion());
    }

    /**
     * An IAM role client resolves credentials from the AWS default provider chain, not from the given key/secret.
     */
    public function test_create_client_iamrole(): void {
        // The environment provider is the first link of the default chain, so no network access is needed.
        $this->setup_env([
            'AWS_ACCESS_KEY_ID' => 'AKIDFROMENV',
            'AWS_SECRET_ACCESS_KEY' => 'secretfromenv',
        ]);

        $factory = new bedrock_client_factory();
        $client = $factory->create_client(
            region: 'eu-west-1',
            key: 'ignored',
            secret: 'ignored',
            authmethod: bedrock_client_factory::AUTH_IAMROLE,
        );

        $credentials = $client->getCredentials()->wait();
        $this->assertEquals('AKIDFROMENV', $credentials->getAccessKeyId());
        $this->assertEquals('secretfromenv', $credentials->getSecretKey());
        $this->assertEquals('eu-west-1', $client->getRegion());
    }

    /**
     * Set environment variables for this test; tearDown() restores them.
     *
     * @param array $vars Name => value.
     */
    private function setup_env(array $vars): void {
        $this->reset_default_provider();
        foreach ($vars as $name => $value) {
            $this->oldenv[$name] = getenv($name);
            putenv("{$name}={$value}");
        }
    }

    /**
     * Restore the environment and the memoized default credential provider.
     */
    protected function tearDown(): void {
        foreach ($this->oldenv as $name => $old) {
            putenv($old === false ? $name : "{$name}={$old}");
        }
        $this->oldenv = [];
        $this->reset_default_provider();
        parent::tearDown();
    }

    /**
     * Forget the default credential provider memoized by the factory for this request.
     */
    private function reset_default_provider(): void {
        $property = new \ReflectionProperty(bedrock_client_factory::class, 'defaultcredentialprovider');
        $property->setValue(null, null);
    }
}
