<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VendorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email' => 'required|email|max:191|unique:suppliers,email',
            'phone' => 'required|string|max:30|unique:suppliers,phone',
            'shop_name' => 'required|string|max:191',
            'address' => 'required|string|max:1000',
            'password' => 'required|string|min:8|max:72|confirmed',
        ];
    }
}
