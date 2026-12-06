<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        // Baris produk kosong dari form diabaikan.
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => is_array($i) && filled($i['product_id'] ?? null))
            ->values()->all();

        $this->merge(['items' => $items, 'is_paid' => $this->boolean('is_paid'), 'create_account' => $this->boolean('create_account')]);
    }

    public function rules(): array
    {
        $member = $this->input('customer_type') === 'member';
        $newAccount = ! $member && $this->boolean('create_account');
        $shipped = $this->input('shipping_type') !== 'pickup';

        return [
            'customer_type' => ['required', 'in:member,guest'],
            'user_id' => [Rule::requiredIf($member), 'nullable', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
            'customer_email' => [Rule::requiredIf($newAccount), 'nullable', 'email', 'max:255', $newAccount ? Rule::unique('users', 'email') : 'nullable'],
            'create_account' => ['boolean'],
            'shipping_name' => ['required', 'string', 'max:255'],
            'shipping_phone' => ['required', 'string', 'max:20'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],

            'shipping_type' => ['required', 'in:pickup,local,outside'],
            'shipping_address' => [Rule::requiredIf($shipped), 'nullable', 'string', 'max:500'],
            'shipping_city' => [Rule::requiredIf($shipped), 'nullable', 'string', 'max:100'],
            'shipping_province' => [Rule::requiredIf($shipped), 'nullable', 'string', 'max:100'],
            'shipping_postal_code' => [Rule::requiredIf($shipped), 'nullable', 'string', 'max:10'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],

            'payment_method' => ['required', 'in:transfer,cod,store'],
            'is_paid' => ['boolean'],

            'discount_type' => ['required', 'in:amount,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0', $this->input('discount_type') === 'percent' ? 'max:100' : 'max:100000000'],
            'discount_note' => ['nullable', 'string', 'max:255'],

            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ((float) $this->input('discount_value') > 0 && blank($this->input('discount_note'))) {
                $v->errors()->add('discount_note', 'Isi alasan diskon.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tambahkan minimal satu produk.',
            'items.*.product_id.distinct' => 'Produk yang sama dipilih lebih dari sekali; gabungkan jumlahnya.',
            'user_id.required' => 'Pilih pelanggan terdaftar.',
            'user_id.exists' => 'Pelanggan tidak ditemukan.',
            'discount_value.max' => 'Diskon persen maksimal 100.',
            'customer_email.required' => 'Isi email pembeli untuk membuatkan akun.',
            'customer_email.unique' => 'Email ini sudah punya akun; pilih "Pelanggan terdaftar".',
        ];
    }

    public function attributes(): array
    {
        return [
            'shipping_name' => 'nama pembeli',
            'shipping_phone' => 'nomor HP',
            'customer_email' => 'email',
            'shipping_address' => 'alamat',
            'shipping_city' => 'kota',
            'shipping_province' => 'provinsi',
            'shipping_postal_code' => 'kode pos',
            'shipping_cost' => 'ongkos kirim',
            'discount_value' => 'diskon',
            'items.*.quantity' => 'jumlah',
        ];
    }
}
