<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    public const STORE_NAME = 'store_name';
    public const STORE_ADDRESS = 'store_address';
    public const STORE_PHONE = 'store_phone';
    public const STORE_BANK_ACCOUNT_NUMBER = 'store_bank_account_number';
    public const STORE_NPWP_NUMBER = 'store_npwp_number';
    public const STORE_EMAIL = 'store_email';
    public const STORE_HOURS = 'store_hours';
    public const STORE_TIMEZONE = 'store_timezone';
    public const TRANSACTION_PREFIX = 'transaction_prefix';
    public const TRANSACTION_PADDING = 'transaction_padding';
    public const SERVICE_TRANSACTION_PREFIX = 'service_transaction_prefix';
    public const SERVICE_TRANSACTION_PADDING = 'service_transaction_padding';
    public const STORE_LOGO_PATH = 'store_logo_path';
    public const STORE_LATITUDE = 'store_latitude';
    public const STORE_LONGITUDE = 'store_longitude';
    public const GOOGLE_REVIEW_URL = 'google_review_url';
    public const POS_DEFAULT_PPN_RATE = 'pos_default_ppn_rate';
    public const POS_WARRANTY_TERMS = 'pos_warranty_terms';
    public const SERVICE_WARRANTY_TERMS = 'service_warranty_terms';
    public const SERVICE_RECEIPT_TERMS = 'service_receipt_terms';
    public const HRD_WORK_START = 'hrd_work_start';
    public const HRD_WORK_END = 'hrd_work_end';
    public const HRD_SHIFT_COUNT = 'hrd_shift_count';
    public const HRD_SHIFT_1_START = 'hrd_shift_1_start';
    public const HRD_SHIFT_1_END = 'hrd_shift_1_end';
    public const HRD_SHIFT_2_START = 'hrd_shift_2_start';
    public const HRD_SHIFT_2_END = 'hrd_shift_2_end';
    public const HRD_SHIFT_3_START = 'hrd_shift_3_start';
    public const HRD_SHIFT_3_END = 'hrd_shift_3_end';
    public const HRD_FACE_RECOGNITION_ENABLED = 'hrd_face_recognition_enabled';
    public const HRD_PAYROLL_BY_ATTENDANCE_ENABLED = 'hrd_payroll_by_attendance_enabled';
    public const HRD_PAYROLL_AUTO_DEDUCTION_ENABLED = 'hrd_payroll_auto_deduction_enabled';
    public const HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED = 'hrd_payroll_auto_cash_advance_deduction_enabled';
    public const HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED = 'hrd_payroll_auto_part_loan_deduction_enabled';
    public const HRD_MAX_LATE_CHECKIN_HOURS = 'hrd_max_late_checkin_hours';
    public const HRD_PAYROLL_DAILY_NOMINAL = 'hrd_payroll_daily_nominal';
    public const TENANT_DEFAULT_PLAN_ID = 'tenant_default_plan_id';
    public const TENANT_DEFAULT_STATUS = 'tenant_default_status';
    public const TENANT_DEFAULT_FEATURES = 'tenant_default_features';
    public const TENANT_PAYMENT_BANK_NAME = 'tenant_payment_bank_name';
    public const TENANT_PAYMENT_ACCOUNT_NAME = 'tenant_payment_account_name';
    public const TENANT_PAYMENT_ACCOUNT_NUMBER = 'tenant_payment_account_number';
    public const MIDTRANS_ENABLED = 'midtrans_enabled';
    public const MIDTRANS_IS_PRODUCTION = 'midtrans_is_production';
    public const MIDTRANS_MERCHANT_ID = 'midtrans_merchant_id';
    public const MIDTRANS_SERVER_KEY = 'midtrans_server_key';
    public const MIDTRANS_CLIENT_KEY = 'midtrans_client_key';
    public const MIDTRANS_FINISH_REDIRECT_URL = 'midtrans_finish_redirect_url';
    public const TENANT_REFERRAL_ENABLED = 'tenant_referral_enabled';
    public const TENANT_REFERRAL_DEFAULT_COMMISSION_PERCENTAGE = 'tenant_referral_default_commission_percentage';
    public const TENANT_REFERRAL_MINIMUM_WITHDRAWAL_AMOUNT = 'tenant_referral_minimum_withdrawal_amount';
    public const TENANT_REFERRAL_COMMISSION_HOLD_DAYS = 'tenant_referral_commission_hold_days';
    public const TENANT_REFERRAL_ALLOW_RECURRING_COMMISSION = 'tenant_referral_allow_recurring_commission';
    public const POS_INVOICE_TEMPLATE_HTML = 'pos_invoice_template_html';
    public const SERVICE_INVOICE_TEMPLATE_HTML = 'service_invoice_template_html';
    public const SERVICE_RECEIPT_TEMPLATE_HTML = 'service_receipt_template_html';

    public const JNT_ENABLED = 'jnt_enabled';
    public const JNT_LOGO_PATH = 'jnt_logo_path';
    public const JNT_ENV = 'jnt_env';
    public const JNT_ORDER_ENDPOINT = 'jnt_order_endpoint';
    public const JNT_TARIFF_ENDPOINT = 'jnt_tariff_endpoint';
    public const JNT_TRACK_ENDPOINT = 'jnt_track_endpoint';
    public const JNT_CANCEL_ENDPOINT = 'jnt_cancel_endpoint';
    public const JNT_USERNAME = 'jnt_username';
    public const JNT_API_KEY = 'jnt_api_key';
    public const JNT_ORDER_KEY = 'jnt_order_key';
    public const JNT_TARIFF_KEY = 'jnt_tariff_key';
    public const JNT_CANCEL_KEY = 'jnt_cancel_key';
    public const JNT_SIGNATURE_KEY = 'jnt_signature_key';
    public const JNT_CUS_NAME = 'jnt_cus_name';
    public const JNT_ECCOMPANY_ID = 'jnt_eccompany_id';
    public const JNT_TRACK_BASIC_USERNAME = 'jnt_track_basic_username';
    public const JNT_TRACK_BASIC_PASSWORD = 'jnt_track_basic_password';
    public const JNT_SHIPPER_NAME = 'jnt_shipper_name';
    public const JNT_SHIPPER_CONTACT = 'jnt_shipper_contact';
    public const JNT_SHIPPER_PHONE = 'jnt_shipper_phone';
    public const JNT_SHIPPER_ADDRESS = 'jnt_shipper_address';
    public const JNT_ORIGIN_CODE = 'jnt_origin_code';
    public const JNT_SEND_SITE_CODE = 'jnt_send_site_code';
    public const JNT_DEFAULT_SERVICE_TYPE = 'jnt_default_service_type';
    public const JNT_DEFAULT_EXPRESS_TYPE = 'jnt_default_express_type';
    public const JNT_DEFAULT_PRODUCT_TYPE = 'jnt_default_product_type';
    public const JNT_ENABLED_PRODUCT_TYPES = 'jnt_enabled_product_types';
    public const JNT_TENANT_ENABLED = 'jnt_tenant_enabled';
    public const JNT_FALLBACK_ENABLED = 'jnt_fallback_enabled';
    public const JNT_FALLBACK_COST = 'jnt_fallback_cost';
    public const JNT_FALLBACK_SERVICE_NAME = 'jnt_fallback_service_name';
    public const JNT_FALLBACK_ETD = 'jnt_fallback_etd';

    protected $fillable = [
        'key',
        'value',
    ];


    public static function defaultPosWarrantyTerms(): string
    {
        return implode("\n", [
            'Barang yang sudah dibeli tidak dapat dikembalikan atau ditukar, kecuali terdapat kesepakatan sebelumnya.',
            'Garansi produk mengikuti ketentuan dari pabrikan/distributor (jika ada).',
            'Dengan diterimanya invoice ini, pelanggan dianggap telah memeriksa barang dan menyetujui kondisi serta ketentuan yang berlaku.',
        ]);
    }

    public static function defaultServiceWarrantyTerms(): string
    {
        return implode("\n", [
            'Pembayaran yang telah dilakukan tidak dapat dikembalikan (non-refundable).',
            'Garansi tidak berlaku untuk kerusakan akibat jatuh, terkena air, kelistrikan, atau kesalahan penggunaan.',
            'Dengan diterimanya invoice ini, pelanggan dianggap menyetujui seluruh ketentuan yang berlaku.',
        ]);
    }

    public static function defaultServiceReceiptTerms(): string
    {
        return implode("\n", [
            'Nota wajib dibawa saat pengambilan barang.',
            'Kerusakan akibat pengecekan/cancel bukan tanggung jawab kami.',
            'Barang tidak diambil > 1 bulan diluar tanggung jawab kami.',
        ]);
    }

    public static function warrantyTermLines(string $key): array
    {
        $default = match ($key) {
            static::SERVICE_WARRANTY_TERMS => static::defaultServiceWarrantyTerms(),
            static::SERVICE_RECEIPT_TERMS => static::defaultServiceReceiptTerms(),
            default => static::defaultPosWarrantyTerms(),
        };

        $value = static::getValue($key, $default);

        return static::parseWarrantyTermLines($value);
    }

    public static function parseWarrantyTermLines(mixed $value): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $value) ?: [])
            ->map(fn ($line) => trim((string) preg_replace('/^\s*\d+[.)]\s*/', '', $line)))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();
    }

    public static function normalizeWarrantyTerms(mixed $value): string
    {
        return implode("\n", static::parseWarrantyTermLines($value));
    }

    public static function numberedWarrantyTerms(mixed $value): string
    {
        return collect(static::parseWarrantyTermLines($value))
            ->map(fn ($line, $index) => ($index + 1).'. '.$line)
            ->implode("\n");
    }

    public static function warrantyTermsHtml(string $key): string
    {
        return collect(static::warrantyTermLines($key))
            ->map(fn ($line, $index) => '<div>'.($index + 1).'. '.e($line).'</div>')
            ->implode("\n");
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, mixed $value): self
    {
        return static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }


    public static function getBankAccountNumbers(): array
    {
        return static::parseBankAccountNumbers(static::getValue(static::STORE_BANK_ACCOUNT_NUMBER, ''));
    }

    public static function parseBankAccountNumbers(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = $decoded;
            } else {
                $value = preg_split('/\r\n|\r|\n/', $value) ?: [];
            }
        }

        if (! is_array($value)) {
            $value = [$value];
        }

        return collect($value)
            ->flatten()
            ->map(fn ($account) => trim((string) $account))
            ->filter(fn ($account) => $account !== '')
            ->values()
            ->all();
    }

    public static function normalizeBankAccountNumbers(mixed $value): string
    {
        return implode("\n", static::parseBankAccountNumbers($value));
    }

    public static function getNumericValue(string $key): ?float
    {
        $value = static::getValue($key);

        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $normalized = str_replace(',', '.', trim($value));

            return is_numeric($normalized) ? (float) $normalized : null;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    public static function configuredShiftCount(): int
    {
        $count = (int) static::getValue(static::HRD_SHIFT_COUNT, 1);

        return min(max($count, 1), 3);
    }

    public static function getShiftSchedules(): array
    {
        $defaults = [
            1 => ['start' => '09:00', 'end' => '17:00'],
            2 => ['start' => '17:00', 'end' => '23:00'],
            3 => ['start' => '23:00', 'end' => '07:00'],
        ];

        $shifts = [];

        for ($shift = 1; $shift <= 3; $shift++) {
            $startKey = constant(static::class.'::HRD_SHIFT_'.$shift.'_START');
            $endKey = constant(static::class.'::HRD_SHIFT_'.$shift.'_END');

            $shifts[$shift] = [
                'start' => static::getValue($startKey, $defaults[$shift]['start']),
                'end' => static::getValue($endKey, $defaults[$shift]['end']),
            ];
        }

        return $shifts;
    }

    public static function faceRecognitionEnabled(): bool
    {
        return filter_var(
            static::getValue(static::HRD_FACE_RECOGNITION_ENABLED, '1'),
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE,
        ) ?? true;
    }

    public static function payrollByAttendanceEnabled(): bool
    {
        return filter_var(
            static::getValue(static::HRD_PAYROLL_BY_ATTENDANCE_ENABLED, '0'),
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE,
        ) ?? false;
    }

    public static function payrollAutoDeductionEnabled(): bool
    {
        return filter_var(
            static::getValue(static::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED, '1'),
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE,
        ) ?? true;
    }

    public static function payrollAutoCashAdvanceDeductionEnabled(): bool
    {
        return filter_var(
            static::getValue(static::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED, '1'),
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE,
        ) ?? true;
    }

    public static function payrollAutoPartLoanDeductionEnabled(): bool
    {
        return filter_var(
            static::getValue(static::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED, '1'),
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE,
        ) ?? true;
    }

    public static function payrollDailyNominal(): float
    {
        return max(0, static::getNumericValue(static::HRD_PAYROLL_DAILY_NOMINAL) ?? 0);
    }

    public static function maxLateCheckinHours(): int
    {
        $hours = (int) static::getValue(static::HRD_MAX_LATE_CHECKIN_HOURS, 2);

        return min(max($hours, 0), 12);
    }

    public static function maxLateCheckinMinutes(): int
    {
        return static::maxLateCheckinHours() * 60;
    }
}
