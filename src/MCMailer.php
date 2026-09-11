<?php

namespace MCMailer;

class MCMailer
{
    /**
     * URL de la API
     */
    const BASE_URL = 'https://myback-execute-dot-my-back-401316.uc.r.appspot.com/18-tots-send-1753291063554/';
    /**
     *
     * @var string
     */
    protected $apiKey = '';
    /**
     *
     * @var string
     */
    protected $tenantId = '';
    /**
     *
     * @var string
     */
    protected $environmentId = '';
    /**
     * @var \GuzzleHttp\ClientInterface
     */
    protected $guzzle;

    public function __construct(string $apiKey, string $tenantId, string $environmentId)
    {
        $this->apiKey = $apiKey;
        $this->tenantId = $tenantId;
        $this->environmentId = $environmentId;
        $this->guzzle = new \GuzzleHttp\Client();
    }

    /**
     * Send an email
     * 
     * @param string $email
     * @param string $template
     * @param array $params
     * @param array $files Format: [['name' => 'filename.pdf', 'path' => '/path/to/file.pdf']] or [['name' => 'filename.pdf', 'content' => '...']] or [\SplFileInfo]
     * @return mixed
     */
    public function send($email, $template, $params = [], $files = [])
    {
        return $this->generateRequest('POST', 'emails', [
            'email' => $email,
            'template' => $template,
            'environment' => $this->environmentId,
            'vars' => $params
        ], $files);
    }

    /**
     * Send an email
     * 
     * @param string $email
     * @param string $subject
     * @param string $html
     * @param string $textPlain
     * @param array $files Format: [['name' => 'filename.pdf', 'path' => '/path/to/file.pdf']] or [['name' => 'filename.pdf', 'content' => '...']] or [\SplFileInfo]
     * @return mixed
     */
    public function sendRaw($email, $subject, $html, $textPlain = '', $files = [])
    {
        return $this->generateRequest('POST', 'v2/emails/raws', [
            'email' => $email,
            'subject' => $subject,
            'html' => $html,
            'text_plain' => $textPlain
        ], $files);
    }

    protected function generateRequest(string $method, string $path, array $params = [], array $files = [])
    {
        // Convert params to multipart
        $multipart = $this->paramsToMultipart($params);

        // Add Files
        if (is_array($files)) {
            foreach ($files as $file) {
                if ($file instanceof \SplFileInfo) {
                    $multipart[] = [
                        'name' => 'files[]',
                        'contents' => fopen($file->getRealPath(), 'r'),
                        'filename' => $file->getFilename()
                    ];
                } else if (is_array($file) && isset($file['path'], $file['name'])) {
                    $multipart[] = [
                        'name' => 'files[]',
                        'contents' => fopen($file['path'], 'r'),
                        'filename' => $file['name']
                    ];
                } else if (is_array($file) && isset($file['content'], $file['name'])) {
                    $multipart[] = [
                        'name' => 'files[]',
                        'contents' => $file['content'],
                        'filename' => $file['name']
                    ];
                }
            }
        }

        $response = $this->guzzle->request($method, self::BASE_URL . $path, [
            'headers' => [
                'X-Api-Key' => $this->apiKey,
                'X-Tenant-Id' => $this->tenantId
            ],
            'multipart' => $multipart
        ]);

        if ($response->getStatusCode() == 200) {
            return json_decode($response->getBody()->getContents());
        }

        return null;
    }

    /**
     * Convert params to multipart format
     */
    public function paramsToMultipart(array $params, string $prefix = '')
    {
        $multipart = [];

        foreach ($params as $key => $value) {
            $newKey = $prefix === '' ? $key : $prefix . '[' . $key . ']';

            if (is_array($value)) {
                $multipart = array_merge($multipart, $this->paramsToMultipart($value, $newKey));
            } else {
                $multipart[] = [
                    'name' => $newKey,
                    'contents' => $value
                ];
            }
        }

        return $multipart;
    }

    public function getClient()
    {
        return $this->guzzle;
    }

    public function setClient(\GuzzleHttp\ClientInterface $client)
    {
        $this->guzzle = $client;
    }
}
