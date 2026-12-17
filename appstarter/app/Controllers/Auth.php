<?php

namespace App\Controllers;

use App\Models\ReferenceModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session('user_id')) {
            return redirect()->to('/');
        }

        return view('auth/login', ['next' => $this->request->getGet('next')]);
    }

    public function attempt()
    {
        $user = (new UserModel())->findByUsername((string) $this->request->getPost('username'));
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Wrong username or password.');
        }
        $this->startSession($user);
        $next = (string) $this->request->getPost('next');

        // only follow local paths
        return redirect()->to(str_starts_with($next, '/') && ! str_starts_with($next, '//') ? $next : '/');
    }

    public function register()
    {
        if (! $this->registrationOpen()) {
            return redirect()->to('/login')->with('error', 'Sign-up is closed.');
        }

        return view('auth/register', ['languages' => (new ReferenceModel())->languages()]);
    }

    public function create()
    {
        if (! $this->registrationOpen()) {
            return redirect()->to('/login')->with('error', 'Sign-up is closed.');
        }
        $rules = [
            'username'     => 'required|min_length[3]|max_length[50]|alpha_dash|is_unique[user.username]',
            'display_name' => 'required|max_length[100]',
            'password'     => 'required|min_length[6]',
            'password2'    => 'required|matches[password]',
            'language'     => 'required|in_list[' . implode(',', array_keys((new ReferenceModel())->languages())) . ']',
        ];
        $messages = [
            'username'  => ['is_unique' => 'That username is taken.'],
            'password2' => ['matches' => 'The passwords do not match.'],
            'language'  => ['required' => 'Pick the language you want to study.', 'in_list' => 'Pick the language you want to study.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model = new UserModel();
        $id = $model->insert([
            'username'      => strtolower(trim((string) $this->request->getPost('username'))),
            'display_name'  => trim((string) $this->request->getPost('display_name')),
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);
        $lang = (string) $this->request->getPost('language');
        (new ReferenceModel())->setMyLanguages((int) $id, [$lang]);
        $this->startSession($model->find($id));
        session()->set('last_lang', $lang);

        return redirect()->to('/')->with('message', 'Welcome! Start by adding a word you learned today. You can add more languages on your profile.');
    }

    public function password()
    {
        return view('auth/password');
    }

    public function changePassword()
    {
        $rules = [
            'current_password' => 'required',
            'password'         => 'required|min_length[6]|differs[current_password]',
            'password2'        => 'required|matches[password]',
        ];
        $messages = [
            'current_password' => ['required' => 'Enter your current password.'],
            'password'         => [
                'required'   => 'Enter a new password.',
                'min_length' => 'The new password must be at least 6 characters.',
                'differs'    => 'The new password must be different from the current one.',
            ],
            'password2'        => ['required' => 'Enter the new password again.', 'matches' => 'The new passwords do not match.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $model = new UserModel();
        $user = $model->find($this->userId());
        if (! $user || ! password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
            return redirect()->back()->with('error', 'Your current password is wrong.');
        }
        $model->update($user['id'], [
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);
        session()->regenerate(true);

        return redirect()->to('/')->with('message', 'Your password was changed.');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }

    private function startSession(array $user): void
    {
        session()->regenerate(true);
        session()->set(['user_id' => (int) $user['id'], 'display_name' => $user['display_name'], 'avatar' => $user['avatar'] ?? null, 'username' => $user['username']]);
        (new UserModel())->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
    }

    private function registrationOpen(): bool
    {
        return filter_var(env('study.allowRegistration', true), FILTER_VALIDATE_BOOL);
    }
}
