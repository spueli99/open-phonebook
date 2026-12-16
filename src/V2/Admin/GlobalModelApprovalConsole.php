<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use InvalidArgumentException;
use OpenPhonebook\Audit\AuditEventRepository;
use OpenPhonebook\Audit\AuditEventType;
use OpenPhonebook\Audit\AuditTargetType;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use PDO;

/**
 * One explicit model+firmware decision for the entire local WEG.
 *
 * The operator's hardware-test assertion and the grant are intentionally
 * independent; turning off a test status instantly makes the grant ineffective.
 */
final readonly class GlobalModelApprovalConsole
{
    public function __construct(private PDO $database)
    {
    }

    /**
     * @return list<array{
     *   id: string, manufacturer: string, model: string, firmware: string,
     *   transport: string, verified: bool, enabled: bool, effective: bool
     * }>
     */
    public function models(): array
    {
        $repositories = new LocalV2RepositoryFactory($this->database);
        $catalog = $repositories->catalog();
        $policies = $repositories->policies();
        $items = [];

        foreach ($catalog->allModels() as $model) {
            $capabilities = $catalog->capabilities($model->id);
            $http = $capabilities[DeviceCapability::HttpProvisioning->value] ?? null;
            $https = $capabilities[DeviceCapability::HttpsProvisioning->value] ?? null;
            $verified = $model->firmwareProfile !== ''
                && ($http === CapabilityVerification::DeviceTested
                    || $https === CapabilityVerification::DeviceTested);
            $enabled = $policies->allowsAutoApproval($model->id);
            $transport = $https === CapabilityVerification::DeviceTested
                ? 'HTTPS getestet'
                : ($http === CapabilityVerification::DeviceTested
                    ? 'HTTP getestet' : 'Nicht hardwaregeprüft');

            $items[] = [
                'id' => $model->id,
                'manufacturer' => $model->manufacturer,
                'model' => $model->model,
                'firmware' => $model->firmwareProfile,
                'transport' => $transport,
                'verified' => $verified,
                'enabled' => $enabled,
                'effective' => $verified && $enabled,
            ];
        }

        return $items;
    }

    public function setVerification(
        string $modelId,
        DeviceCapability $capability,
        CapabilityVerification $verification,
        int $actorId
    ): void {
        if (
            $actorId < 1
            || !in_array(
                $capability,
                [DeviceCapability::HttpProvisioning, DeviceCapability::HttpsProvisioning],
                true
            )
        ) {
            throw new InvalidArgumentException('Invalid provisioning verification request.');
        }

        $catalog = (new LocalV2RepositoryFactory($this->database))->catalog();
        $model = $catalog->findModel($modelId);

        if ($model === null || $model->firmwareProfile === '') {
            throw new InvalidArgumentException('Model needs an exact firmware profile.');
        }

        $catalog->setCapability($modelId, $capability, $verification);
        (new AuditEventRepository($this->database))->record(
            AuditEventType::DeviceCapabilityVerificationChanged,
            $actorId,
            AuditTargetType::System,
            1,
            [
                'model_id' => $modelId,
                'capability' => $capability->value,
                'verification' => $verification->value,
            ]
        );
    }

    public function setApproval(string $modelId, bool $enabled, int $actorId): void
    {
        if ($actorId < 1) {
            throw new InvalidArgumentException('Invalid administrator.');
        }

        $repositories = new LocalV2RepositoryFactory($this->database);
        $model = $repositories->catalog()->findModel($modelId);

        if ($model === null) {
            throw new InvalidArgumentException('Unknown model.');
        }

        if ($enabled) {
            $capabilities = $repositories->catalog()->capabilities($modelId);
            $verified = $model->firmwareProfile !== ''
                && (
                    ($capabilities[DeviceCapability::HttpProvisioning->value] ?? null)
                        === CapabilityVerification::DeviceTested
                    || ($capabilities[DeviceCapability::HttpsProvisioning->value] ?? null)
                        === CapabilityVerification::DeviceTested
                );

            if (!$verified) {
                throw new InvalidArgumentException('Hardware verification is required first.');
            }
        }

        $repositories->policies()->setAutoApproval($modelId, $enabled, $actorId);
    }
}
