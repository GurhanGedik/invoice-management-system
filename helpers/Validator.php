<?php
// Validator: gelen JSON verilerini basit kurallarla doğrular
class Validator
{
    /**
     * Veriyi kurallara göre doğrula
     * 
     * @param array $data   Doğrulanacak veri
     * @param array $rules  Alan → kural eşleşmesi
     * @return array        Hata mesajları (boş ise doğrulama başarılı)
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;

            foreach ($fieldRules as $rule) {
                // "min:6" gibi parametreli kuralları ayır
                $parts    = explode(':', $rule, 2);
                $ruleName = $parts[0];
                $param    = $parts[1] ?? null;

                $error = match ($ruleName) {
                    // Zorunlu alan kontrolü
                    'required' => (empty($value) && $value !== '0' && $value !== 0)
                        ? "'$field' alanı zorunludur."
                        : null,

                    // E-posta format kontrolü
                    'email' => (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL))
                        ? "'$field' geçerli bir e-posta adresi olmalıdır."
                        : null,

                    // Minimum uzunluk
                    'min' => (!empty($value) && strlen((string)$value) < (int)$param)
                        ? "'$field' en az $param karakter olmalıdır."
                        : null,

                    // Maksimum uzunluk
                    'max' => (!empty($value) && strlen((string)$value) > (int)$param)
                        ? "'$field' en fazla $param karakter olabilir."
                        : null,

                    // Dizi tipi kontrolü
                    'array' => (!empty($value) && !is_array($value))
                        ? "'$field' bir dizi olmalıdır."
                        : null,

                    // Tarih format kontrolü (Y-m-d)
                    'date' => (!empty($value) && !strtotime($value))
                        ? "'$field' geçerli bir tarih formatında olmalıdır (YYYY-MM-DD)."
                        : null,

                    // Sayısal değer kontrolü
                    'numeric' => (!empty($value) && !is_numeric($value))
                        ? "'$field' sayısal bir değer olmalıdır."
                        : null,

                    default => null
                };

                if ($error) {
                    $errors[$field][] = $error;
                    break; // Bir alanda birden fazla hata varsa ilkini göster
                }
            }
        }

        return $errors;
    }
}
