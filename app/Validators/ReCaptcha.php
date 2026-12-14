<?php

namespace App\Validators;

use GuzzleHttp\Client;

class ReCaptcha
{
    public function validate($attribute, $value, $parameters, $validator)
    {
        try {
            $client = new Client(['timeout' => 5.0, 'connect_timeout' => 3.0]);
            $response = $client->post(
                'https://www.google.com/recaptcha/api/siteverify',
                [
                    'form_params' => [
                        'secret'   => config('services.recaptcha.secret_key'),
                        'response' => $value,
                    ],
                ]
            );
            $body = json_decode((string) $response->getBody());
            return isset($body->success) && $body->success === true;
        } catch (\Throwable $e) {
            report($e);
            // Fail closed: if Google API is unreachable, reject the submission
            return false;
        }
    }
    public function rules()
    {
        return [
            'name' => 'required|max:100',
            'email' => 'required|email',
            'message' => 'required|max:1000',
            'g-recaptcha-response' => 'required|recaptcha'
        ];
    }
    public function messages()
    {
        return [
            //...
            'g-recaptcha-response.required' => 'Your custom message',
            'g-recaptcha-response.recaptcha' => 'Please prove that you are not a robot'
        ];
    }
}
