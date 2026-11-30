<?php

use Aws\Sns\SnsClient;

function sns_client(): SnsClient
{
    static $client = null;

    if ($client === null) {
        $client = new SnsClient([
            'version' => 'latest',
            'region' => config('AWS_REGION', 'eu-central-1'),
        ]);
    }

    return $client;
}

function publish_capsule_sealed(
    array $capsule,
    string $recipient,
    string $message
): void {
    $event = [
        'eventType' => 'capsule.sealed',
        'capsuleId' => (int) $capsule['id'],
        'userId' => (int) $capsule['user_id'],
        'email' => $recipient,
        'sealedAt' => gmdate('c'),
        'openAt' => $capsule['open_at'],
        'text' => $message,
    ];

    sns_client()->publish([
        'TopicArn' => config('SNS_TOPIC_ARN'),
        'Message' => json_encode(
            $event,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),
        'MessageAttributes' => [
            'eventType' => [
                'DataType' => 'String',
                'StringValue' => 'capsule.sealed',
            ],
        ],
    ]);
}
