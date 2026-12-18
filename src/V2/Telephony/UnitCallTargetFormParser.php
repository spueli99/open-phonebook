<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use InvalidArgumentException;

/**
 * Parses the apartment editor without accepting arbitrary SIP profile parameters.
 */
final class UnitCallTargetFormParser
{
    /**
     * @param array<string,mixed> $input
     */
    public function parse(int $unitId, array $input): UnitCallTargets
    {
        $users = $input['sip_users'] ?? null;
        $hosts = $input['sip_hosts'] ?? null;
        $numbers = $input['phone_numbers'] ?? null;
        $accounts = $input['phone_accounts'] ?? null;

        if (
            !is_array($users) || !is_array($hosts)
            || !is_array($numbers) || !is_array($accounts)
            || count($users) !== 4 || count($hosts) !== 4
            || count($numbers) !== 2 || count($accounts) !== 2
        ) {
            throw new InvalidArgumentException('Malformed apartment call target form.');
        }

        $sip = [];
        for ($i = 0; $i < 4; $i++) {
            $user = $users[$i] ?? null;
            $host = $hosts[$i] ?? null;
            if (
                !is_string($user) || !is_string($host)
                || strlen($user) > 64 || strlen($host) > 259
            ) {
                throw new InvalidArgumentException('Invalid SIP endpoint field.');
            }
            $user = trim($user);
            $host = trim($host);

            if ($user === '' && $host === '') {
                continue;
            }

            if ($user === '' || $host === '') {
                throw new InvalidArgumentException('SIP ID and host must be provided together.');
            }
            $sip[] = new DirectSipDestination('sip:' . $user . '@' . $host);
        }

        $phones = [];
        for ($i = 0; $i < 2; $i++) {
            $number = $numbers[$i] ?? null;
            $account = $accounts[$i] ?? null;
            if (
                !is_string($number) || strlen($number) > 25
                || !is_string($account) || !in_array($account, ['2', '3', '4'], true)
            ) {
                throw new InvalidArgumentException('Invalid external phone target field.');
            }
            $number = trim($number);
            if ($number !== '') {
                $phones[] = new PhoneDestination($number, (int) $account);
            }
        }

        return new UnitCallTargets($unitId, $sip, $phones);
    }
}
