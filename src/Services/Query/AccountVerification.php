<?php

namespace Taqin\Jayapay\Services\Query;

use Taqin\Jayapay\Core\Client;
use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\ValidationException;

/**
 * Bank Account Verification Service
 *
 * Handles bank account verification to check account validity
 */
class AccountVerification
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Verify bank account
     *
     * @param array $params Verification parameters
     * @return array Verification response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function verifyAccount(array $params): array
    {
        $this->validateVerificationParams($params);

        // Add timestamp if not provided
        if (!isset($params['dateTime'])) {
            $params['dateTime'] = date('YmdHis');
        }

        $response = $this->client->post('gateway/verify', $params);

        return $response;
    }

    /**
     * Verify account by bank code and account number
     *
     * @param string $bankCode Bank code
     * @param string $accountNumber Account number
     * @return array Verification response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function verifyByBankCode(string $bankCode, string $accountNumber): array
    {
        return $this->verifyAccount([
            'bankCode' => $bankCode,
            'accountNumber' => $accountNumber
        ]);
    }

    /**
     * Validate verification parameters
     *
     * @param array $params
     * @throws ValidationException
     */
    private function validateVerificationParams(array $params): void
    {
        $required = [
            'bankCode',
            'accountNumber'
        ];

        $errors = [];
        foreach ($required as $field) {
            if (!isset($params[$field]) || empty($params[$field])) {
                $errors[] = "Field '{$field}' is required";
            }
        }

        // Validate bankCode is numeric
        if (isset($params['bankCode']) && !preg_match('/^[0-9]+$/', $params['bankCode'])) {
            $errors[] = 'bankCode must be numeric';
        }

        // Validate accountNumber is numeric
        if (isset($params['accountNumber']) && !preg_match('/^[0-9]+$/', $params['accountNumber'])) {
            $errors[] = 'accountNumber must be numeric';
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }
    }

    /**
     * Get supported bank codes for verification
     *
     * @return array List of supported bank codes with names
     */
    public function getSupportedBankCodes(): array
    {
        return [
            '014' => 'Bank Central Asia (BCA)',
            '008' => 'Bank Mandiri',
            '002' => 'Bank Rakyat Indonesia (BRI)',
            '009' => 'Bank Negara Indonesia (BNI)',
            '022' => 'Bank CIMB Niaga',
            '011' => 'Bank Danamon',
            '013' => 'Bank Permata',
            '016' => 'Bank Maybank',
            '019' => 'Bank Panin',
            '426' => 'Bank Mega',
            '200' => 'Bank Tabungan Negara (BTN)',
            '547' => 'Bank BTPN Syariah',
            '441' => 'Bank Bukopin',
            '536' => 'Bank BCA Syariah',
            '427' => 'Bank BNI Syariah',
            '422' => 'Bank BRI Syariah',
            '451' => 'Bank Syariah Mandiri',
            '495' => 'Bank BTPN',
            '023' => 'Bank UOB Indonesia',
            '028' => 'Bank OCBC NISP',
            '031' => 'Citibank',
            '046' => 'Bank DBS Indonesia',
            '050' => 'Standard Chartered Bank',
            '061' => 'Bank ANZ Indonesia',
            '037' => 'Bank Artha Graha Internasional',
            '054' => 'Bank Capital Indonesia',
            '069' => 'BANK OF CHINA LIMITED',
            '076' => 'Bank Bumi Arta',
            '095' => 'Bank JTrust Indonesia',
            '097' => 'Bank Mayapada',
            '110' => 'Bank Jawa Barat (BJB)',
            '111' => 'Bank DKI',
            '112' => 'Bank Jateng',
            '113' => 'Bank Jawa Barat (BJB)',
            '114' => 'Bank Jatim',
            '115' => 'Bank Jambi',
            '116' => 'Bank Aceh Syariah',
            '117' => 'Bank Sumut',
            '118' => 'Bank Sumatera Barat',
            '119' => 'Bank Riau Dan Kepri',
            '120' => 'Bank Sumsel Babel',
            '121' => 'Bank Lampung',
            '122' => 'Bank Kalimantan Selatan',
            '123' => 'Bank Kalimantan Barat',
            '124' => 'Bank Kalimantan Timur',
            '125' => 'Bank Kalimantan Tengah',
            '126' => 'Bank Sulselbar',
            '127' => 'Bank Sulawesi Utara',
            '128' => 'Bank Nusa Tenggara Barat',
            '129' => 'Bank Bali',
            '130' => 'Bank Nusa Tenggara Timur',
            '131' => 'Bank Maluku',
            '132' => 'Bank Papua',
            '133' => 'Bank Bengkulu',
            '134' => 'Bank Sulawesi',
            '135' => 'Bank Sulawesi Tenggara',
            '147' => 'Bank Muamalat Indonesia',
            '151' => 'Bank Mestika Dharma',
            '152' => 'Bank Shinhan Indonesia',
            '153' => 'Bank Sinarmas',
            '157' => 'Bank Maspion Indonesia',
            '158' => 'Bank Maspion Indonesia',
            '161' => 'Bank Ganesha',
            '164' => 'Bank ICBC Indonesia',
            '167' => 'QNB Indonesia',
            '212' => 'Bank Himpunan Saudara 1906',
            '213' => 'Bank BTPN',
            '405' => 'Bank Victoria Syariah',
            '459' => 'Bank Bisnis Internasional',
            '466' => 'Bank Andara',
            '484' => 'Bank KEB Hana Indonesia',
            '485' => 'Bank MNC Internasional',
            '490' => 'Bank Yudha Bhakti',
            '494' => 'Bank Agroniaga',
            '503' => 'Bank National Nobu',
            '513' => 'Bank Ina Perdana',
            '517' => 'Panin Dubai Syariah',
            '520' => 'Bank Prima Master',
            '521' => 'Bank Bukopin Syariah',
            '523' => 'Bank Sahabat Sampoerna',
            '526' => 'Bank Dinar Indonesia',
            '531' => 'Anglomas International Bank',
            '535' => 'Bank Kesejahteraan Ekonomi',
            '536' => 'Bank BCA Syariah',
            '537' => 'Bank BCA Syariah',
            '542' => 'Bank ARTOS/Bank Jago',
            '553' => 'Bank Mayora Indonesia',
            '555' => 'Bank Index Selindo',
            '558' => 'Bank Banten',
            '559' => 'Bank Centratama Nasional Bank',
            '562' => 'Bank Fama International',
            '564' => 'Bank MANTAP',
            '566' => 'Bank Victoria International',
            '567' => 'Bank Harda Internasional',
            '691' => 'Bank EKA',
            '945' => 'Bank IBK Indonesia',
            '946' => 'Bank CTBC Indonesia',
            '947' => 'Bank Maybank Syariah Indonesia',
            '949' => 'Bank Commonwealth',
            '950' => 'Bank CTBC Indonesia',
            '952' => 'Bank HSBC',
            '955' => 'Bank Victoria International',
            '959' => 'Bank Jago',
            '10001' => 'OVO',
            '10002' => 'DANA',
            '10003' => 'GOPAY',
            '10006' => 'Bank MULTICOR',
            '10008' => 'SHOPEEPAY',
            '10009' => 'LINKAJA'
        ];
    }

    /**
     * Check if verification is supported for a bank
     *
     * @param string $bankCode Bank code to check
     * @return bool True if verification is supported
     */
    public function isVerificationSupported(string $bankCode): bool
    {
        $supportedBanks = $this->getSupportedBankCodes();
        return isset($supportedBanks[$bankCode]);
    }
}